<?php
// ============================================================================
// Routes: Correspondence, Team Units, Directory, Recaps, Population,
//         Resident Identity Review & Office Assistant (Procedural Core PHP)
// ============================================================================

// --- Correspondence ---
function handle_list_correspondence()
{
    $auth = require_auth();
    require_permission($auth, 'office.read');
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM correspondence WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_correspondence()
{
    $auth = require_auth();
    require_permission($auth, 'office.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $owner_user_id = isset($input['owner_user_id']) ? req_uuid($input, 'owner_user_id', $errors) : $auth['user_id'];
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $target_on = req_str($input, 'target_on', 10, $errors);
    $direction = isset($input['direction']) ? req_enum($input, 'direction', array('inbound', 'outbound', 'internal'), $errors) : 'inbound';
    $classification = isset($input['classification']) ? req_enum($input, 'classification', array('general', 'restricted', 'confidential'), $errors) : 'general';
    $dispatch_ref = opt_str($input, 'dispatch_reference', 100, $errors);
    $correspondent = opt_str($input, 'correspondent', 160, $errors);
    $details = req_str($input, 'details', 8000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO correspondence
         (id, workspace_id, title, owner_user_id, ward_id, status, target_on, direction, classification, dispatch_reference, correspondent, details)
         VALUES (?, ?, ?, ?, ?, 'draft', ?, ?, ?, ?, ?, ?)"
    )->execute(array($id, $auth['workspace_id'], $title, $owner_user_id, $ward_id, $target_on, $direction, $classification, $dispatch_ref, $correspondent, $details));

    $stmt = $pdo->prepare("SELECT * FROM correspondence WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

// --- Team Units (Civic vs Organisation partition) ---
function handle_list_team_units()
{
    $auth = require_auth();
    require_permission($auth, 'team.read');
    $pdo = get_db();
    $sql = "SELECT t.*, u.display_name AS responsible_name FROM team_units t
            LEFT JOIN users u ON u.workspace_id = t.workspace_id AND u.id = t.responsible_user_id
            WHERE t.workspace_id = ?";
    $params = array($auth['workspace_id']);
    if (isset($_GET['data_partition']) && in_array($_GET['data_partition'], array('civic', 'organisation'), true)) {
        $sql .= " AND t.data_partition = ?";
        $params[] = $_GET['data_partition'];
    }
    $sql .= " ORDER BY t.name ASC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_team_unit()
{
    $auth = require_auth();
    require_permission($auth, 'team.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $name = req_str($input, 'name', 160, $errors);
    $unit_type = req_str($input, 'unit_type', 64, $errors);
    $org_level = req_str($input, 'organisation_level', 64, $errors);
    $ward_id = opt_uuid($input, 'ward_id', $errors);
    $responsible_user_id = req_uuid($input, 'responsible_user_id', $errors);
    $handoff_notes = req_str($input, 'handoff_notes', 4000, $errors);
    $partition = isset($input['data_partition']) ? req_enum($input, 'data_partition', array('civic', 'organisation'), $errors) : 'civic';
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO team_units
         (id, workspace_id, name, unit_type, organisation_level, ward_id, responsible_user_id, status, handoff_notes, data_partition)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, ?)"
    )->execute(array($id, $auth['workspace_id'], $name, $unit_type, $org_level, $ward_id, $responsible_user_id, $handoff_notes, $partition));

    $stmt = $pdo->prepare("SELECT * FROM team_units WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

// --- Local Facilities & Institutions Directory ---
function handle_list_directory()
{
    $auth = require_auth();
    require_permission($auth, 'directory.read');
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT d.*, w.ward_name FROM directory_entries d
         LEFT JOIN wards w ON w.workspace_id = d.workspace_id AND w.id = d.ward_id
         WHERE d.workspace_id = ? ORDER BY d.title ASC LIMIT 100"
    );
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_directory()
{
    $auth = require_auth();
    require_permission($auth, 'directory.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $entry_type = req_str($input, 'entry_type', 64, $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $target_on = req_str($input, 'target_on', 10, $errors);
    $asset_ref = opt_str($input, 'asset_ref', 100, $errors);
    $landmark = opt_str($input, 'landmark', 200, $errors);
    $custodian = opt_str($input, 'custodian', 160, $errors);
    $details = req_str($input, 'details', 8000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO directory_entries (id, workspace_id, title, entry_type, ward_id, status, target_on, asset_ref, landmark, custodian, details)
         VALUES (?, ?, ?, ?, ?, 'active', ?, ?, ?, ?, ?)"
    )->execute(array($id, $auth['workspace_id'], $title, $entry_type, $ward_id, $target_on, $asset_ref, $landmark, $custodian, $details));

    $stmt = $pdo->prepare("SELECT * FROM directory_entries WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

// --- Programme Recaps ---
function handle_list_programme_recaps()
{
    $auth = require_auth();
    require_permission($auth, 'programme.read');
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM programme_recaps WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_programme_recap()
{
    $auth = require_auth();
    require_permission($auth, 'programme.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $programme_id = req_uuid($input, 'programme_id', $errors);
    $title = req_str($input, 'title', 160, $errors);
    $summary = req_str($input, 'summary', 8000, $errors);
    $youtube_url = opt_str($input, 'youtube_url', 2048, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO programme_recaps (id, workspace_id, programme_id, title, summary, youtube_url, status)
         VALUES (?, ?, ?, ?, ?, ?, 'draft')"
    )->execute(array($id, $auth['workspace_id'], $programme_id, $title, $summary, $youtube_url));

    $stmt = $pdo->prepare("SELECT * FROM programme_recaps WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

// --- Population Explorer (aggregate only) ---
function handle_get_population()
{
    $auth = require_auth();
    require_permission($auth, 'geo.read');
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT w.id, w.ward_code, w.ward_name, w.population_total, w.household_total,
                COUNT(pp.id) AS polling_parts_count,
                COALESCE(SUM(pp.eligible_total), 0) AS eligible_voters_total
         FROM wards w
         LEFT JOIN polling_parts pp ON pp.workspace_id = w.workspace_id AND pp.ward_id = w.id
         WHERE w.workspace_id = ?
         GROUP BY w.id, w.ward_code, w.ward_name, w.population_total, w.household_total
         ORDER BY w.ward_code ASC"
    );
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll()));
}

function handle_get_ward_population($id)
{
    $auth = require_auth();
    require_permission($auth, 'geo.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Ward not found.');
    }
    $pdo = get_db();
    $wstmt = $pdo->prepare("SELECT id, ward_code, ward_name, population_total, household_total, source_release FROM wards WHERE workspace_id = ? AND id = ? LIMIT 1");
    $wstmt->execute(array($auth['workspace_id'], $id));
    $ward = $wstmt->fetch();
    if (!$ward) {
        json_error(404, 'not_found', 'Ward not found.');
    }
    $pstmt = $pdo->prepare("SELECT id, part_code, booth_name, eligible_total FROM polling_parts WHERE workspace_id = ? AND ward_id = ? ORDER BY part_code ASC");
    $pstmt->execute(array($auth['workspace_id'], $id));
    $ward['polling_parts'] = $pstmt->fetchAll();
    json_response(200, $ward);
}

// --- Resident Identity Verification Outcome (no raw government IDs) ---
function handle_resident_identity_review($id)
{
    $auth = require_auth();
    require_permission($auth, 'resident.identity');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Resident not found.');
    }

    $input = get_json_input();
    $errors = array();
    $status = req_enum($input, 'identity_status', array('unverified', 'pending', 'verified', 'rejected'), $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT id, identity_status FROM residents WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Resident not found.');
    }

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE residents SET identity_status = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($status, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'resident.identity_review', 'resident', $id, 'success', array(
        'from' => $row['identity_status'], 'to' => $status,
    ));
    $pdo->commit();
    json_response(200, array('id' => $id, 'identity_status' => $status));
}

// --- Office Assistant (Template-based draft generator, human review required) ---
function handle_list_assistant_drafts()
{
    $auth = require_auth();
    require_permission($auth, 'assistant.use');
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM assistant_drafts WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_generate_assistant_draft()
{
    $auth = require_auth();
    require_permission($auth, 'assistant.use');

    $input = get_json_input();
    $errors = array();
    $draft_type = req_enum($input, 'draft_type', array('daily_service_summary', 'department_followup', 'programme_recap'), $errors);
    $locale = isset($input['locale']) ? req_enum($input, 'locale', get_enabled_locales(), $errors) : 'en';
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $ws = $pdo->quote($auth['workspace_id']);
    $open_cases = (int) $pdo->query("SELECT COUNT(*) AS c FROM cases WHERE workspace_id = $ws AND status NOT IN ('resolved','closed','rejected')")->fetch()['c'];
    $resolved_cases = (int) $pdo->query("SELECT COUNT(*) AS c FROM cases WHERE workspace_id = $ws AND status IN ('resolved','closed')")->fetch()['c'];

    $date = gmdate('Y-m-d');
    if ($draft_type === 'daily_service_summary') {
        $body = "[SAMPLE DRAFT — REQUIRES HUMAN REVIEW]\nDate: $date\nOpen service requests: $open_cases\nResolved/closed requests: $resolved_cases\nPlease verify ward-level details before sharing.";
    } elseif ($draft_type === 'department_followup') {
        $body = "[SAMPLE DRAFT — REQUIRES HUMAN REVIEW]\nSubject: Follow-up on pending constituency requests ($date)\nCurrently there are $open_cases open requests awaiting action. Kindly provide updated status and target dates.";
    } else {
        $body = "[SAMPLE DRAFT — REQUIRES HUMAN REVIEW]\nProgramme Recap ($date): Summary prepared from approved office records. Confirm venue, partner credit, and media consent before publishing.";
    }

    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO assistant_drafts (id, workspace_id, draft_type, locale, source_references, body, status)
         VALUES (?, ?, ?, ?, '[]', ?, 'generated')"
    )->execute(array($id, $auth['workspace_id'], $draft_type, $locale, $body));

    $stmt = $pdo->prepare("SELECT * FROM assistant_drafts WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_review_assistant_draft($id)
{
    $auth = require_auth();
    require_permission($auth, 'assistant.use');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Draft not found.');
    }

    $input = get_json_input();
    $errors = array();
    $status = req_enum($input, 'status', array('reviewed', 'discarded'), $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pdo->prepare("UPDATE assistant_drafts SET status = ?, reviewed_by_user_id = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($status, $auth['user_id'], $auth['workspace_id'], $id));

    $stmt = $pdo->prepare("SELECT * FROM assistant_drafts WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Draft not found.');
    }
    json_response(200, $row, $row['row_version']);
}
