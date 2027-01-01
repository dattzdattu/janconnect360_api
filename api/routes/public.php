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

function handle_public_resolve_epic()
{
    $input = get_json_input();
    $errors = array();
    $epic = strtoupper(req_str($input, 'epic_number', 20, $errors));
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Please enter your EPIC number.', $errors);
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT ws.slug, ws.name, ws.assembly_name, ws.representative_name
         FROM residents r
         INNER JOIN workspaces ws ON ws.id = r.workspace_id
         WHERE r.epic_number = ? AND r.status <> 'archived'
           AND ws.status = 'active' AND ws.public_enabled = 1
         LIMIT 1"
    );
    $stmt->execute(array($epic));
    $ws = $stmt->fetch();
    if (!$ws) {
        json_error(404, 'not_found', 'No active constituency record found for this EPIC number.');
    }

    // Public-safe constituency projection only (no personal citizen data)
    json_response(200, array(
        'slug' => $ws['slug'],
        'name' => $ws['name'],
        'assembly_name' => $ws['assembly_name'],
        'representative_name' => $ws['representative_name'],
    ));
}

function handle_public_home($slug)
{
    $pdo = get_db();
    if ($slug === 'all') {
        $wsCount = (int) $pdo->query("SELECT COUNT(*) FROM workspaces WHERE status = 'active' AND public_enabled = 1")->fetchColumn();
        $wardCount = (int) $pdo->query("SELECT COUNT(*) FROM wards w INNER JOIN workspaces ws ON ws.id = w.workspace_id WHERE ws.status = 'active' AND ws.public_enabled = 1")->fetchColumn();
        $total_cases = (int) $pdo->query("SELECT COUNT(*) FROM cases c INNER JOIN workspaces ws ON ws.id = c.workspace_id WHERE ws.status = 'active' AND ws.public_enabled = 1")->fetchColumn();
        $resolved_cases = (int) $pdo->query("SELECT COUNT(*) FROM cases c INNER JOIN workspaces ws ON ws.id = c.workspace_id WHERE ws.status = 'active' AND ws.public_enabled = 1 AND c.status IN ('resolved', 'closed')")->fetchColumn();
        $jobsCount = (int) $pdo->query("SELECT COUNT(*) FROM jobs j INNER JOIN workspaces ws ON ws.id = j.workspace_id WHERE ws.status = 'active' AND ws.public_enabled = 1 AND j.status = 'published'")->fetchColumn();
        $schemesCount = (int) $pdo->query("SELECT COUNT(*) FROM schemes s INNER JOIN workspaces ws ON ws.id = s.workspace_id WHERE ws.status = 'active' AND ws.public_enabled = 1 AND s.status = 'active'")->fetchColumn();

        json_response(200, array(
            'office' => array(
                'slug' => 'all',
                'name' => 'InfiJanConnect360 Public Portal',
                'assembly_name' => 'All Constituencies',
                'representative_name' => '',
                'default_locale' => 'en',
                'enabled_locales' => get_enabled_locales(),
                'timezone' => 'Asia/Kolkata',
                'contact' => null,
            ),
            'summary' => array(
                'constituencies' => $wsCount,
                'wards' => $wardCount,
                'requests_received' => $total_cases,
                'requests_resolved' => $resolved_cases,
                'open_jobs' => $jobsCount,
                'active_schemes' => $schemesCount,
            ),
        ), null, 'public, max-age=60');
    }

    $ws = find_public_workspace($slug);
    $wardCount = (int) $pdo->query("SELECT COUNT(*) FROM wards WHERE workspace_id = " . (int) $ws['id'])->fetchColumn();
    $worksCount = (int) $pdo->query("SELECT COUNT(*) FROM projects WHERE workspace_id = " . (int) $ws['id'] . " AND public_status = 'published'")->fetchColumn();
    $jobsCount = (int) $pdo->query("SELECT COUNT(*) FROM jobs WHERE workspace_id = " . (int) $ws['id'] . " AND status = 'published'")->fetchColumn();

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
            'wards' => $wardCount,
            'public_works' => $worksCount,
            'open_jobs' => $jobsCount,
            'requests_received' => $total_cases,
            'requests_resolved' => $resolved_cases,
        ),
    ), null, 'public, max-age=60');
}

function handle_public_case_options($slug)
{
    $pdo = get_db();
    $locale = get_request_locale();

    if ($slug === 'all') {
        $cat_stmt = $pdo->prepare(
            "SELECT MIN(m.id) AS id, m.code, COALESCE(MAX(ml.label), MAX(m.label)) AS label
             FROM master_values m
             INNER JOIN workspaces ws ON ws.id = m.workspace_id
             LEFT JOIN master_labels ml
               ON ml.workspace_id = m.workspace_id AND ml.master_value_id = m.id AND ml.locale = ?
             WHERE ws.status = 'active' AND ws.public_enabled = 1 AND m.kind = 'case_categories' AND m.active = 1
             GROUP BY m.code
             ORDER BY label ASC"
        );
        $cat_stmt->execute(array($locale));

        $ward_stmt = $pdo->query(
            "SELECT w.id, w.workspace_id, ws.name AS constituency_name, w.ward_code AS code,
                    CONCAT(ws.assembly_name, ' · ', w.ward_name) AS label
             FROM wards w
             INNER JOIN workspaces ws ON ws.id = w.workspace_id
             WHERE ws.status = 'active' AND ws.public_enabled = 1
             ORDER BY ws.assembly_name ASC, w.ward_code ASC"
        );

        json_response(200, array(
            'categories' => $cat_stmt->fetchAll(),
            'wards' => $ward_stmt->fetchAll(),
            'preferred_channels' => array('in_app', 'email', 'sms', 'whatsapp', 'phone'),
            'locale' => $locale,
        ), null, 'public, max-age=120');
    }

    $ws = find_public_workspace($slug);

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
    if ($slug === 'all') {
        $wstmt = $pdo->prepare(
            "SELECT ws.id, ws.slug, ws.name FROM wards w
             INNER JOIN workspaces ws ON ws.id = w.workspace_id
             WHERE w.id = ? AND ws.status = 'active' AND ws.public_enabled = 1 LIMIT 1"
        );
        $wstmt->execute(array($ward_id));
        $ws = $wstmt->fetch();
        if (!$ws) {
            json_error(422, 'invalid_field', 'Selected ward is invalid.');
        }
        // Map selected category_id (which may belong to another workspace) by code into $ws['id']
        $cstmt = $pdo->prepare("SELECT code FROM master_values WHERE id = ? LIMIT 1");
        $cstmt->execute(array($category_id));
        $catCode = $cstmt->fetchColumn();
        if ($catCode) {
            $mstmt = $pdo->prepare("SELECT id FROM master_values WHERE workspace_id = ? AND kind = 'case_categories' AND code = ? AND active = 1 LIMIT 1");
            $mstmt->execute(array($ws['id'], $catCode));
            $mappedCat = $mstmt->fetchColumn();
            if ($mappedCat) {
                $category_id = (int) $mappedCat;
            }
        }
    } else {
        $ws = find_public_workspace($slug);
    }
    $istmt = $pdo->prepare(
        "SELECT id FROM master_values WHERE workspace_id = ? AND kind = 'intake_channels' AND code = 'public_web' AND active = 1 LIMIT 1"
    );
    $istmt->execute(array($ws['id']));
    $intake = $istmt->fetch();
    if (!$intake) {
        json_error(500, 'configuration_error', 'Public intake channel is not configured for this workspace.');
    }

    $ref = generate_ref('PUB');
    // One-time high-entropy secret returned only once; stored hashed in case_claims
    $tracking_secret = bin2hex(random_bytes(16));
    $secret_digest = hash('sha256', $tracking_secret);
    $claim_expires = gmdate('Y-m-d H:i:s', time() + (365 * 86400));

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO cases
             (workspace_id, reference, title, category_id, ward_id, intake_id, landmark, preferred_channel, description, priority, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'normal', 'received')"
        )->execute(array(
            $ws['id'], $ref, $title, $category_id, $ward_id, $intake['id'],
            $landmark, $preferred_channel, $description,
        ));
        $case_id = (int) $pdo->lastInsertId();

        $pdo->prepare(
            "INSERT INTO case_claims (workspace_id, case_id, secret_digest, expires_at)
             VALUES (?, ?, ?, ?)"
        )->execute(array($ws['id'], $case_id, $secret_digest, $claim_expires));

        $pdo->prepare(
            "INSERT INTO case_updates (workspace_id, case_id, actor_user_id, event_type, from_status, to_status, visibility, note)
             VALUES (?, ?, NULL, 'received', NULL, 'received', 'requester', ?)"
        )->execute(array($ws['id'], $case_id, "Public request received with reference $ref."));

        write_outbox($pdo, $ws['id'], 'case.public_received', 'case', $case_id, 'case.public_received.' . $case_id, array('reference' => $ref));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'invalid_field', 'Invalid category_id or ward_id for this constituency.');
    }

    json_response(201, array(
        'reference' => $ref,
        'status' => 'received',
        'message' => 'Request submitted successfully. Use your reference number to track status.',
    ));
}

function handle_public_track_case($slug)
{
    $input = get_json_input();
    $errors = array();
    $reference = strtoupper(req_str($input, 'reference', 40, $errors));
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Request reference is required.', $errors);
    }

    $pdo = get_db();
    if ($slug === 'all') {
        $stmt = $pdo->prepare(
            "SELECT c.id, c.workspace_id, c.reference, c.status, c.created_at, c.updated_at,
                    CONCAT(ws.assembly_name, ' · ', w.ward_name) AS ward_name
             FROM cases c
             INNER JOIN workspaces ws ON ws.id = c.workspace_id
             LEFT JOIN wards w ON w.workspace_id = c.workspace_id AND w.id = c.ward_id
             WHERE ws.status = 'active' AND ws.public_enabled = 1 AND c.reference = ?
             LIMIT 1"
        );
        $stmt->execute(array($reference));
        $row = $stmt->fetch();
        $wsId = $row ? $row['workspace_id'] : 0;
    } else {
        $ws = find_public_workspace($slug);
        $wsId = $ws['id'];
        $stmt = $pdo->prepare(
            "SELECT c.id, c.workspace_id, c.reference, c.status, c.created_at, c.updated_at, w.ward_name
             FROM cases c
             LEFT JOIN wards w ON w.workspace_id = c.workspace_id AND w.id = c.ward_id
             WHERE c.workspace_id = ? AND c.reference = ?
             LIMIT 1"
        );
        $stmt->execute(array($wsId, $reference));
        $row = $stmt->fetch();
    }

    if (!$row) {
        json_error(404, 'not_found', 'No matching request found for the provided reference.');
    }

    $ustmt = $pdo->prepare(
        "SELECT event_type, to_status, note, created_at
         FROM case_updates
         WHERE workspace_id = ? AND case_id = ? AND visibility = 'requester'
         ORDER BY created_at ASC"
    );
    $ustmt->execute(array($wsId, $row['id']));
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
    $pdo = get_db();
    $all = ($slug === 'all');
    $ws = $all ? null : find_public_workspace($slug);

    if ($kind === 'projects') {
        $stmt = $pdo->prepare(
            "SELECT p.id, p.title, p.status, p.completion_pct, p.current_milestone, p.target_on, p.details,
                    w.ward_name, m.label AS department_label
             FROM projects p
             LEFT JOIN wards w ON w.workspace_id = p.workspace_id AND w.id = p.ward_id
             LEFT JOIN master_values m ON m.workspace_id = p.workspace_id AND m.id = p.department_id
             WHERE p.workspace_id = ? AND p.public_status = 'published'
             ORDER BY p.created_at DESC LIMIT 50"
        );
        $stmt->execute(array($ws['id']));
        json_response(200, array('kind' => $kind, 'items' => $stmt->fetchAll()), null, 'public, max-age=60');
    }
    if ($kind === 'schemes') {
        if ($all) {
            $stmt = $pdo->query(
                "SELECT s.id, ws.assembly_name AS constituency_name, s.title, s.service_category,
                        s.eligibility, s.required_documents, s.application_link, s.deadline_on, s.details
                 FROM schemes s
                 INNER JOIN workspaces ws ON ws.id = s.workspace_id
                 WHERE ws.status = 'active' AND ws.public_enabled = 1 AND s.status = 'active'
                 ORDER BY s.created_at DESC LIMIT 100"
            );
        } else {
            $stmt = $pdo->prepare(
                "SELECT id, title, service_category, eligibility, required_documents, application_link, deadline_on, details
                 FROM schemes WHERE workspace_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 50"
            );
            $stmt->execute(array($ws['id']));
        }
        json_response(200, array('kind' => $kind, 'items' => $stmt->fetchAll()), null, 'public, max-age=60');
    }
    if ($kind === 'jobs') {
        if ($all) {
            $stmt = $pdo->query(
                "SELECT j.id, ws.assembly_name AS constituency_name, j.title, j.employer, j.ward_id,
                        w.ward_name, j.employment_type_id, m.label AS employment_type_label,
                        j.deadline_on, j.openings, j.pay_information, j.status, j.description, j.requirements
                 FROM jobs j
                 INNER JOIN workspaces ws ON ws.id = j.workspace_id
                 LEFT JOIN wards w ON w.workspace_id = j.workspace_id AND w.id = j.ward_id
                 LEFT JOIN master_values m ON m.workspace_id = j.workspace_id AND m.id = j.employment_type_id
                 WHERE ws.status = 'active' AND ws.public_enabled = 1 AND j.status IN ('published', 'closed')
                 ORDER BY j.deadline_on ASC LIMIT 100"
            );
        } else {
            $stmt = $pdo->prepare(
                "SELECT j.id, j.title, j.employer, j.ward_id, w.ward_name, j.employment_type_id,
                        m.label AS employment_type_label, j.deadline_on, j.openings, j.pay_information,
                        j.status, j.description, j.requirements
                 FROM jobs j
                 LEFT JOIN wards w ON w.workspace_id = j.workspace_id AND w.id = j.ward_id
                 LEFT JOIN master_values m ON m.workspace_id = j.workspace_id AND m.id = j.employment_type_id
                 WHERE j.workspace_id = ? AND j.status IN ('published', 'closed')
                 ORDER BY j.deadline_on ASC LIMIT 50"
            );
            $stmt->execute(array($ws['id']));
        }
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

function handle_public_upload_file($slug)
{
    $ws = find_public_workspace($slug);
    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        json_error(422, 'invalid_field', 'Please select a file to upload.');
    }
    $f = $_FILES['file'];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        json_error(400, 'upload_failed', 'File upload failed with error code ' . (int) $f['error']);
    }
    if ($f['size'] <= 0 || $f['size'] > (5 * 1024 * 1024)) {
        json_error(422, 'invalid_file_size', 'Resume file size must be under 5 MB.');
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $f['tmp_name']);
    finfo_close($finfo);
    $allowed = array('application/pdf', 'image/jpeg', 'image/png', 'image/webp');
    if (!in_array($mime, $allowed, true)) {
        json_error(422, 'invalid_mime', 'Only PDF, JPEG, PNG, or WebP files are allowed.');
    }

    $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
    $safe_ext = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($ext));
    $object_key = bin2hex(random_bytes(16)) . ($safe_ext !== '' ? '.' . $safe_ext : '');
    $dest = get_upload_dir() . '/' . $object_key;
    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        json_error(500, 'storage_error', 'Could not save uploaded file.');
    }
    $digest = hash_file('sha256', $dest);

    $pdo = get_db();
    $pdo->prepare(
        "INSERT INTO files (workspace_id, uploaded_by_user_id, object_key, original_name, mime_type, byte_count, purpose, digest, status)
         VALUES (?, NULL, ?, ?, ?, ?, 'resume', ?, 'clean')"
    )->execute(array(
        $ws['id'], $object_key, substr(basename($f['name']), 0, 200), $mime, (int) $f['size'], $digest,
    ));
    $id = (int) $pdo->lastInsertId();

    json_response(201, array(
        'id' => $id,
        'original_name' => substr(basename($f['name']), 0, 200),
    ));
}

function handle_public_apply_job($slug, $job_id)
{
    $ws = find_public_workspace($slug);
    if (!is_valid_uuid($job_id)) {
        json_error(404, 'not_found', 'Job opportunity not found.');
    }

    $input = get_json_input();
    $errors = array();
    $epic = strtoupper(req_str($input, 'epic_number', 20, $errors));
    $relevant_skills = req_str($input, 'relevant_skills', 2000, $errors);
    $experience = req_str($input, 'experience', 2000, $errors);
    $resume_file_id = opt_uuid($input, 'resume_file_id', $errors);
    $note = opt_str($input, 'note', 2000, $errors);
    if (empty($input['consent_recorded'])) {
        $errors['consent_recorded'] = 'Consent is required to submit your application.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $rstmt = $pdo->prepare(
        "SELECT id FROM residents WHERE workspace_id = ? AND epic_number = ? AND status <> 'archived' LIMIT 1"
    );
    $rstmt->execute(array($ws['id'], $epic));
    $resident_id = $rstmt->fetchColumn();
    if (!$resident_id) {
        json_error(404, 'not_found', 'No registered citizen found for this EPIC number in this constituency.');
    }

    $jstmt = $pdo->prepare("SELECT id, status, deadline_on FROM jobs WHERE workspace_id = ? AND id = ? LIMIT 1");
    $jstmt->execute(array($ws['id'], $job_id));
    $job = $jstmt->fetch();
    if (!$job || $job['status'] !== 'published') {
        json_error(409, 'job_not_open', 'This job opportunity is not open for applications.');
    }
    if ($job['deadline_on'] < gmdate('Y-m-d')) {
        json_error(409, 'deadline_passed', 'The application deadline for this job has passed.');
    }

    $cstmt = $pdo->prepare(
        "SELECT id FROM consents
         WHERE workspace_id = ? AND resident_id = ? AND purpose = 'job_application' AND decision = 'granted'
         ORDER BY id DESC LIMIT 1"
    );
    $cstmt->execute(array($ws['id'], (int) $resident_id));
    $consent_id = $cstmt->fetchColumn();
    if (!$consent_id) {
        $pdo->prepare(
            "INSERT INTO consents (workspace_id, resident_id, purpose, channel, decision, notice_version, source)
             VALUES (?, ?, 'job_application', 'office', 'granted', 'v1', 'public_web')"
        )->execute(array($ws['id'], (int) $resident_id));
        $consent_id = (int) $pdo->lastInsertId();
    }

    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            "INSERT INTO job_applications
             (workspace_id, job_id, resident_id, relevant_skills, experience, resume_file_id, note, consent_id, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'submitted')"
        )->execute(array(
            $ws['id'], $job_id, (int) $resident_id,
            $relevant_skills, $experience, $resume_file_id, $note, (int) $consent_id,
        ));
        $id = (int) $pdo->lastInsertId();
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'You have already applied for this job opportunity.');
        }
        throw $e;
    }

    json_response(201, array(
        'id' => $id,
        'status' => 'submitted',
        'message' => 'Your application has been submitted successfully.',
    ));
}

function handle_public_get_project($slug, $id)
{
    $ws = find_public_workspace($slug);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Development work not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT p.id, p.title, p.status, p.completion_pct, p.current_milestone, p.target_on,
                p.details, p.updated_at, w.ward_name, m.label AS department_label
         FROM projects p
         LEFT JOIN wards w ON w.workspace_id = p.workspace_id AND w.id = p.ward_id
         LEFT JOIN master_values m ON m.workspace_id = p.workspace_id AND m.id = p.department_id
         WHERE p.workspace_id = ? AND p.id = ? AND p.public_status = 'published'
         LIMIT 1"
    );
    $stmt->execute(array($ws['id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Development work not found.');
    }

    $pstmt = $pdo->prepare(
        "SELECT inspection_on, completion_pct, status, milestone_reached, next_milestone, next_target_on, public_summary
         FROM project_progress
         WHERE workspace_id = ? AND project_id = ? AND publication_status = 'published'
         ORDER BY inspection_on DESC, created_at DESC LIMIT 50"
    );
    $pstmt->execute(array($ws['id'], $id));
    $row['updates'] = $pstmt->fetchAll();

    json_response(200, $row, null, 'public, max-age=60');
}
