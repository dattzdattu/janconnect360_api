<?php
// ============================================================================
// Routes: Public Website Intake & Tracking (No Login Required)
// ============================================================================

function find_public_workspace($slug)
{
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT id, slug, name, assembly_name, representative_name, default_locale, timezone, public_contact
         FROM workspaces
         WHERE slug = ? AND status = 'active' AND public_enabled = 1
         LIMIT 1"
    );
    $stmt->execute(array($slug));
    $ws = $stmt->fetch();
    if (!$ws) {
        json_error(404, 'not_found', 'Public constituency portal not found.');
    }
    return $ws;
}

function handle_public_home($slug)
{
    $ws = find_public_workspace($slug);
    $pdo = get_db();

    $cstmt = $pdo->prepare("SELECT COUNT(*) AS total FROM cases WHERE workspace_id = ?");
    $cstmt->execute(array($ws['id']));
    $total_cases = (int) $cstmt->fetch()['total'];

    $rstmt = $pdo->prepare("SELECT COUNT(*) AS total FROM cases WHERE workspace_id = ? AND status IN ('resolved', 'closed')");
    $rstmt->execute(array($ws['id']));
    $resolved_cases = (int) $rstmt->fetch()['total'];

    json_response(200, array(
        'office' => array(
            'slug' => $ws['slug'],
            'name' => $ws['name'],
            'assembly_name' => $ws['assembly_name'],
            'representative_name' => $ws['representative_name'],
            'default_locale' => $ws['default_locale'],
            'enabled_locales' => get_enabled_locales(),
            'timezone' => $ws['timezone'],
            'contact' => $ws['public_contact'] ? json_decode($ws['public_contact'], true) : null,
        ),
        'summary' => array(
            'requests_received' => $total_cases,
            'requests_resolved' => $resolved_cases,
        ),
    ), null, 'public, max-age=60');
}

function handle_public_case_options($slug)
{
    $ws = find_public_workspace($slug);
    $pdo = get_db();
    $locale = get_request_locale();

    $cat_stmt = $pdo->prepare(
        "SELECT m.id, m.code, COALESCE(ml.label, m.label) AS label
         FROM master_values m
         LEFT JOIN master_labels ml
           ON ml.workspace_id = m.workspace_id AND ml.master_value_id = m.id AND ml.locale = ?
         WHERE m.workspace_id = ? AND m.kind = 'case_categories' AND m.active = 1
         ORDER BY label ASC"
    );
    $cat_stmt->execute(array($locale, $ws['id']));

    $ward_stmt = $pdo->prepare("SELECT id, ward_code AS code, ward_name AS label FROM wards WHERE workspace_id = ? ORDER BY ward_code ASC");
    $ward_stmt->execute(array($ws['id']));

    json_response(200, array(
        'categories' => $cat_stmt->fetchAll(),
        'wards' => $ward_stmt->fetchAll(),
        'preferred_channels' => array('in_app', 'email', 'sms', 'whatsapp', 'phone'),
        'locale' => $locale,
    ), null, 'public, max-age=120');
}

function handle_public_create_case($slug)
{
    $ws = find_public_workspace($slug);
    $input = get_json_input();
    $errors = array();

    $title = req_str($input, 'title', 160, $errors);
    $category_id = req_uuid($input, 'category_id', $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $landmark = opt_str($input, 'landmark', 200, $errors);
    $description = req_str($input, 'description', 8000, $errors);
    $preferred_channel = isset($input['preferred_channel'])
        ? req_enum($input, 'preferred_channel', array('in_app', 'email', 'sms', 'whatsapp', 'phone'), $errors)
        : 'in_app';
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $istmt = $pdo->prepare(
        "SELECT id FROM master_values WHERE workspace_id = ? AND kind = 'intake_channels' AND code = 'public_web' AND active = 1 LIMIT 1"
    );
    $istmt->execute(array($ws['id']));
    $intake = $istmt->fetch();
    if (!$intake) {
        json_error(500, 'configuration_error', 'Public intake channel is not configured for this workspace.');
    }

    $case_id = generate_uuid();
    $ref = generate_ref('PUB');
    // One-time high-entropy secret returned only once; stored hashed in case_claims
    $tracking_secret = bin2hex(random_bytes(16));
    $secret_digest = hash('sha256', $tracking_secret);
    $claim_expires = gmdate('Y-m-d H:i:s', time() + (365 * 86400));

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO cases
             (id, workspace_id, reference, title, category_id, ward_id, intake_id, landmark, preferred_channel, description, priority, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'normal', 'received')"
        )->execute(array(
            $case_id, $ws['id'], $ref, $title, $category_id, $ward_id, $intake['id'],
            $landmark, $preferred_channel, $description,
        ));

        $pdo->prepare(
            "INSERT INTO case_claims (id, workspace_id, case_id, secret_digest, expires_at)
             VALUES (?, ?, ?, ?, ?)"
        )->execute(array(generate_uuid(), $ws['id'], $case_id, $secret_digest, $claim_expires));

        $pdo->prepare(
            "INSERT INTO case_updates (id, workspace_id, case_id, actor_user_id, event_type, from_status, to_status, visibility, note)
             VALUES (?, ?, ?, NULL, 'received', NULL, 'received', 'requester', ?)"
        )->execute(array(generate_uuid(), $ws['id'], $case_id, "Public request received with reference $ref."));

        write_outbox($pdo, $ws['id'], 'case.public_received', 'case', $case_id, 'case.public_received.' . $case_id, array('reference' => $ref));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'invalid_field', 'Invalid category_id or ward_id for this constituency.');
    }

    json_response(201, array(
        'reference' => $ref,
        'tracking_secret' => $tracking_secret,
        'status' => 'received',
        'message' => 'Save your tracking_secret safely. It is shown only once and is required to check status.',
    ));
}

function handle_public_track_case($slug)
{
    $ws = find_public_workspace($slug);
    $input = get_json_input();
    $errors = array();
    $reference = strtoupper(req_str($input, 'reference', 40, $errors));
    $tracking_secret = req_str($input, 'tracking_secret', 128, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'reference and tracking_secret are required.', $errors);
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT c.id, c.reference, c.status, c.created_at, c.updated_at, w.ward_name,
                cc.secret_digest, cc.expires_at, cc.revoked_at
         FROM cases c
         INNER JOIN case_claims cc ON cc.workspace_id = c.workspace_id AND cc.case_id = c.id
         LEFT JOIN wards w ON w.workspace_id = c.workspace_id AND w.id = c.ward_id
         WHERE c.workspace_id = ? AND c.reference = ?
         LIMIT 1"
    );
    $stmt->execute(array($ws['id'], $reference));
    $row = $stmt->fetch();

    $given_digest = hash('sha256', $tracking_secret);
    if (
        !$row ||
        $row['revoked_at'] !== null ||
        strtotime($row['expires_at'] . ' UTC') <= time() ||
        !hash_equals($row['secret_digest'], $given_digest)
    ) {
        // Generic error to prevent reference enumeration
        json_error(404, 'not_found', 'No matching request found for the provided reference and secret.');
    }

    $ustmt = $pdo->prepare(
        "SELECT event_type, to_status, note, created_at
         FROM case_updates
         WHERE workspace_id = ? AND case_id = ? AND visibility = 'requester'
         ORDER BY created_at ASC"
    );
    $ustmt->execute(array($ws['id'], $row['id']));
    $updates = array();
    foreach ($ustmt->fetchAll() as $u) {
        $updates[] = array(
            'event_type' => $u['event_type'],
            'status' => $u['to_status'],
            'note' => $u['note'],
            'created_at' => to_iso_utc($u['created_at']),
        );
    }

    // Public-safe projection only: NO names, NO contacts, NO staff details, NO internal notes
    json_response(200, array(
        'reference' => $row['reference'],
        'ward_name' => $row['ward_name'],
        'status' => $row['status'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
        'updates' => $updates,
    ));
}

function handle_public_content_list($slug, $kind)
{
    $ws = find_public_workspace($slug);
    $pdo = get_db();

    if ($kind === 'projects') {
        $stmt = $pdo->prepare(
            "SELECT id, title, status, completion_pct, current_milestone, target_on, details
             FROM projects WHERE workspace_id = ? AND public_status = 'published' ORDER BY created_at DESC LIMIT 50"
        );
        $stmt->execute(array($ws['id']));
        json_response(200, array('kind' => $kind, 'items' => $stmt->fetchAll()), null, 'public, max-age=60');
    }
    if ($kind === 'programmes') {
        $stmt = $pdo->prepare(
            "SELECT id, title, programme_area, event_on, start_time, venue, status, youtube_url, details
             FROM programmes WHERE workspace_id = ? AND public_status = 'published' ORDER BY event_on DESC LIMIT 50"
        );
        $stmt->execute(array($ws['id']));
        json_response(200, array('kind' => $kind, 'items' => $stmt->fetchAll()), null, 'public, max-age=60');
    }
    if ($kind === 'schemes') {
        $stmt = $pdo->prepare(
            "SELECT id, title, service_category, eligibility, required_documents, application_link, deadline_on, details
             FROM schemes WHERE workspace_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 50"
        );
        $stmt->execute(array($ws['id']));
        json_response(200, array('kind' => $kind, 'items' => $stmt->fetchAll()), null, 'public, max-age=60');
    }
    if ($kind === 'jobs') {
        $stmt = $pdo->prepare(
            "SELECT id, title, employer, deadline_on, openings, pay_information, description, requirements
             FROM jobs WHERE workspace_id = ? AND status = 'published' ORDER BY deadline_on ASC LIMIT 50"
        );
        $stmt->execute(array($ws['id']));
        json_response(200, array('kind' => $kind, 'items' => $stmt->fetchAll()), null, 'public, max-age=60');
    }
    if ($kind === 'notices') {
        $stmt = $pdo->prepare(
            "SELECT id, title, category, publish_at, message, youtube_url
             FROM notices WHERE workspace_id = ? AND status = 'published' ORDER BY publish_at DESC LIMIT 50"
        );
        $stmt->execute(array($ws['id']));
        json_response(200, array('kind' => $kind, 'items' => $stmt->fetchAll()), null, 'public, max-age=60');
    }
    if ($kind === 'faqs') {
        $locale = get_request_locale();
        $stmt = $pdo->prepare(
            "SELECT f.id, f.category, f.locale, f.question, f.answer
             FROM faqs f
             INNER JOIN faq_surfaces fs ON fs.workspace_id = f.workspace_id AND fs.faq_id = f.id
             WHERE f.workspace_id = ? AND f.status = 'published' AND fs.surface = 'public' AND f.locale = ?
             ORDER BY f.category ASC LIMIT 50"
        );
        $stmt->execute(array($ws['id'], $locale));
        json_response(200, array('kind' => $kind, 'items' => $stmt->fetchAll()), null, 'public, max-age=60');
    }

    json_error(404, 'not_found', "Unknown public content kind: $kind");
}
