<?php
// ============================================================================
// Routes: Welfare Schemes & Individual Assistance (Procedural Core PHP)
// ============================================================================

function format_scheme($row)
{
    return array(
        'id' => $row['id'],
        'title' => $row['title'],
        'service_category' => $row['service_category'],
        'ward_id' => $row['ward_id'],
        'ward_name' => isset($row['ward_name']) ? $row['ward_name'] : null,
        'status' => $row['status'],
        'target_on' => $row['target_on'],
        'eligibility' => $row['eligibility'],
        'required_documents' => $row['required_documents'],
        'department_id' => $row['department_id'],
        'application_link' => $row['application_link'],
        'deadline_on' => $row['deadline_on'],
        'youtube_url' => $row['youtube_url'],
        'details' => $row['details'],
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_schemes()
{
    $auth = require_auth();
    require_permission($auth, 'scheme.read');

    $pdo = get_db();
    $is_citizen = !has_permission($auth, 'scheme.write') && has_permission($auth, 'case.self');
    $sql = "SELECT s.*, w.ward_name FROM schemes s
            LEFT JOIN wards w ON w.workspace_id = s.workspace_id AND w.id = s.ward_id
            WHERE s.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if ($is_citizen) {
        $sql .= " AND s.status = 'active'";
    } elseif (isset($_GET['status']) && $_GET['status'] !== '') {
        $sql .= " AND s.status = ?";
        $params[] = trim($_GET['status']);
    }
    $sql .= " ORDER BY s.created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = array();
    foreach ($stmt->fetchAll() as $r) {
        $items[] = format_scheme($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => null));
}

function handle_get_scheme($id)
{
    $auth = require_auth();
    require_permission($auth, 'scheme.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Scheme not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT s.*, w.ward_name FROM schemes s
         LEFT JOIN wards w ON w.workspace_id = s.workspace_id AND w.id = s.ward_id
         WHERE s.workspace_id = ? AND s.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Scheme not found.');
    }
    json_response(200, format_scheme($row), $row['row_version']);
}

function handle_create_scheme()
{
    $auth = require_auth();
    require_permission($auth, 'scheme.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $service_category = req_str($input, 'service_category', 80, $errors);
    $ward_id = opt_uuid($input, 'ward_id', $errors);
    $status = isset($input['status'])
        ? req_enum($input, 'status', array('draft', 'active', 'expired', 'archived'), $errors)
        : 'draft';
    $target_on = req_str($input, 'target_on', 10, $errors);
    $eligibility = opt_str($input, 'eligibility', 4000, $errors);
    $required_documents = opt_str($input, 'required_documents', 4000, $errors);
    $department_id = opt_uuid($input, 'department_id', $errors);
    $application_link = opt_str($input, 'application_link', 500, $errors);
    if ($application_link !== null && stripos($application_link, 'https://') !== 0) {
        $errors['application_link'] = 'External application link must use HTTPS.';
    }
    $deadline_on = opt_str($input, 'deadline_on', 10, $errors);
    $youtube_url = opt_str($input, 'youtube_url', 2048, $errors);
    $details = req_str($input, 'details', 8000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO schemes
             (id, workspace_id, title, service_category, ward_id, status, target_on, eligibility,
              required_documents, department_id, application_link, deadline_on, youtube_url, details)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(
            $id, $auth['workspace_id'], $title, $service_category, $ward_id, $status, $target_on,
            $eligibility, $required_documents, $department_id, $application_link, $deadline_on, $youtube_url, $details,
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'scheme.create', 'scheme', $id, 'success', array('title' => $title));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid ward_id or department_id for this workspace.');
    }

    $stmt = $pdo->prepare("SELECT * FROM schemes WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, format_scheme($row), $row['row_version']);
}

function handle_update_scheme($id)
{
    $auth = require_auth();
    require_permission($auth, 'scheme.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Scheme not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM schemes WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Scheme not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $title = array_key_exists('title', $input) ? req_str($input, 'title', 160, $errors) : $row['title'];
    $status = array_key_exists('status', $input) ? req_enum($input, 'status', array('draft', 'active', 'expired', 'archived'), $errors) : $row['status'];
    $eligibility = array_key_exists('eligibility', $input) ? opt_str($input, 'eligibility', 4000, $errors) : $row['eligibility'];
    $required_documents = array_key_exists('required_documents', $input) ? opt_str($input, 'required_documents', 4000, $errors) : $row['required_documents'];
    $details = array_key_exists('details', $input) ? req_str($input, 'details', 8000, $errors) : $row['details'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE schemes SET title = ?, status = ?, eligibility = ?, required_documents = ?, details = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($title, $status, $eligibility, $required_documents, $details, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'scheme.update', 'scheme', $id, 'success', array('status' => $status));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_scheme($updated), $updated['row_version']);
}

// ----------------------------------------------------------------------------
// Individual Welfare Assistance Screening (/v1/assistance)
// ----------------------------------------------------------------------------

function format_assistance($row)
{
    return array(
        'id' => $row['id'],
        'resident_id' => $row['resident_id'],
        'resident_name' => isset($row['resident_name']) ? $row['resident_name'] : null,
        'scheme_id' => $row['scheme_id'],
        'scheme_title' => isset($row['scheme_title']) ? $row['scheme_title'] : null,
        'status' => $row['status'],
        'intake_id' => $row['intake_id'],
        'owner_user_id' => $row['owner_user_id'],
        'priority' => $row['priority'],
        'department_reference' => $row['department_reference'],
        'follow_up_on' => $row['follow_up_on'],
        'benefit_on' => $row['benefit_on'],
        'benefit_amount' => $row['benefit_amount'] !== null ? number_format((float) $row['benefit_amount'], 2, '.', '') : null,
        'consent_id' => $row['consent_id'],
        'documents_checked' => (bool) $row['documents_checked'],
        'notes' => $row['notes'],
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_assistance()
{
    $auth = require_auth();
    require_permission($auth, 'assistance.read');

    $pdo = get_db();
    $sql = "SELECT sc.*, r.display_name AS resident_name, s.title AS scheme_title
            FROM scheme_cases sc
            INNER JOIN residents r ON r.workspace_id = sc.workspace_id AND r.id = sc.resident_id
            INNER JOIN schemes s ON s.workspace_id = sc.workspace_id AND s.id = sc.scheme_id
            WHERE sc.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $sql .= " AND sc.status = ?";
        $params[] = trim($_GET['status']);
    }
    if (isset($_GET['scheme_id']) && is_valid_uuid($_GET['scheme_id'])) {
        $sql .= " AND sc.scheme_id = ?";
        $params[] = $_GET['scheme_id'];
    }
    $sql .= " ORDER BY sc.created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = array();
    foreach ($stmt->fetchAll() as $r) {
        $items[] = format_assistance($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => null));
}

function handle_get_assistance($id)
{
    $auth = require_auth();
    require_permission($auth, 'assistance.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Assistance record not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT sc.*, r.display_name AS resident_name, s.title AS scheme_title
         FROM scheme_cases sc
         INNER JOIN residents r ON r.workspace_id = sc.workspace_id AND r.id = sc.resident_id
         INNER JOIN schemes s ON s.workspace_id = sc.workspace_id AND s.id = sc.scheme_id
         WHERE sc.workspace_id = ? AND sc.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Assistance record not found.');
    }
    json_response(200, format_assistance($row), $row['row_version']);
}

function handle_create_assistance()
{
    $auth = require_auth();
    require_permission($auth, 'assistance.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $resident_id = req_uuid($input, 'resident_id', $errors);
    $scheme_id = req_uuid($input, 'scheme_id', $errors);
    $intake_id = req_uuid($input, 'intake_id', $errors);
    $owner_user_id = isset($input['owner_user_id']) ? req_uuid($input, 'owner_user_id', $errors) : $auth['user_id'];
    $priority = isset($input['priority'])
        ? req_enum($input, 'priority', array('low', 'normal', 'high', 'urgent'), $errors)
        : 'normal';
    $consent_id = req_uuid($input, 'consent_id', $errors);
    $documents_checked = isset($input['documents_checked']) ? (int) (bool) $input['documents_checked'] : 0;
    $follow_up_on = opt_str($input, 'follow_up_on', 10, $errors);
    $notes = req_str($input, 'notes', 8000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    // Verify consent exists for this resident and is granted
    $cstmt = $pdo->prepare(
        "SELECT id FROM consents WHERE workspace_id = ? AND id = ? AND resident_id = ? AND decision = 'granted' LIMIT 1"
    );
    $cstmt->execute(array($auth['workspace_id'], $consent_id, $resident_id));
    if (!$cstmt->fetch()) {
        json_error(422, 'consent_required', 'A valid granted consent record for this resident is required.');
    }

    $id = generate_uuid();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO scheme_cases
             (id, workspace_id, resident_id, scheme_id, status, intake_id, owner_user_id, priority,
              follow_up_on, consent_id, documents_checked, notes)
             VALUES (?, ?, ?, ?, 'screening', ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(
            $id, $auth['workspace_id'], $resident_id, $scheme_id, $intake_id,
            $owner_user_id, $priority, $follow_up_on, $consent_id, $documents_checked, $notes,
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'assistance.create', 'scheme_case', $id, 'success');
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid resident_id, scheme_id, intake_id, or owner_user_id.');
    }

    $stmt = $pdo->prepare("SELECT * FROM scheme_cases WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, format_assistance($row), $row['row_version']);
}

function handle_transition_assistance($id)
{
    $auth = require_auth();
    require_permission($auth, 'assistance.review');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Assistance record not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM scheme_cases WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Assistance record not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $to = req_enum($input, 'status', array(
        'documents_pending', 'eligible', 'ineligible', 'submitted', 'approved', 'rejected', 'benefit_received', 'closed',
    ), $errors);
    $dept_ref = array_key_exists('department_reference', $input) ? opt_str($input, 'department_reference', 100, $errors) : $row['department_reference'];
    $docs_checked = array_key_exists('documents_checked', $input) ? (int) (bool) $input['documents_checked'] : (int) $row['documents_checked'];
    $benefit_on = $row['benefit_on'];
    $benefit_amount = $row['benefit_amount'];
    $notes = array_key_exists('notes', $input) ? req_str($input, 'notes', 8000, $errors) : $row['notes'];

    if ($to === 'submitted' && !$docs_checked) {
        $errors['documents_checked'] = 'Eligibility and documents must be checked before submission.';
    }
    if ($to === 'benefit_received') {
        $benefit_on = req_str($input, 'benefit_on', 10, $errors);
        if ($benefit_on !== '' && $benefit_on > gmdate('Y-m-d')) {
            $errors['benefit_on'] = 'benefit_on cannot be in the future.';
        }
        if (!isset($input['benefit_amount']) || !is_numeric($input['benefit_amount']) || (float) $input['benefit_amount'] < 0) {
            $errors['benefit_amount'] = 'A valid nonnegative INR benefit_amount is required.';
        } else {
            $benefit_amount = number_format((float) $input['benefit_amount'], 2, '.', '');
        }
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE scheme_cases
         SET status = ?, department_reference = ?, documents_checked = ?, benefit_on = ?, benefit_amount = ?, notes = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($to, $dept_ref, $docs_checked, $benefit_on, $benefit_amount, $notes, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'assistance.transition', 'scheme_case', $id, 'success', array(
        'from' => $row['status'], 'to' => $to,
    ));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_assistance($updated), $updated['row_version']);
}
