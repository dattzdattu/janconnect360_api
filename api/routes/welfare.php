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
        'department_name' => isset($row['department_name']) ? $row['department_name'] : null,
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
    $sql = "SELECT s.*, w.ward_name, d.label AS department_name FROM schemes s
            LEFT JOIN wards w ON w.workspace_id = s.workspace_id AND w.id = s.ward_id
            LEFT JOIN master_values d ON d.workspace_id = s.workspace_id AND d.id = s.department_id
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
        "SELECT s.*, w.ward_name, d.label AS department_name FROM schemes s
         LEFT JOIN wards w ON w.workspace_id = s.workspace_id AND w.id = s.ward_id
         LEFT JOIN master_values d ON d.workspace_id = s.workspace_id AND d.id = s.department_id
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
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO schemes
             (workspace_id, title, service_category, ward_id, status, target_on, eligibility,
              required_documents, department_id, application_link, deadline_on, youtube_url, details)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(
            $auth['workspace_id'], $title, $service_category, $ward_id, $status, $target_on,
            $eligibility, $required_documents, $department_id, $application_link, $deadline_on, $youtube_url, $details,
        ));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'scheme.create', 'scheme', $id, 'success', array('title' => $title));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid ward_id or department_id for this workspace.');
    }

    $stmt = $pdo->prepare(
        "SELECT s.*, w.ward_name, d.label AS department_name FROM schemes s
         LEFT JOIN wards w ON w.workspace_id = s.workspace_id AND w.id = s.ward_id
         LEFT JOIN master_values d ON d.workspace_id = s.workspace_id AND d.id = s.department_id
         WHERE s.workspace_id = ? AND s.id = ?"
    );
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
    $service_category = array_key_exists('service_category', $input) ? req_str($input, 'service_category', 80, $errors) : $row['service_category'];
    $status = array_key_exists('status', $input) ? req_enum($input, 'status', array('draft', 'active', 'expired', 'archived'), $errors) : $row['status'];
    $target_on = array_key_exists('target_on', $input) ? req_str($input, 'target_on', 10, $errors) : $row['target_on'];
    $deadline_on = array_key_exists('deadline_on', $input) ? opt_str($input, 'deadline_on', 10, $errors) : $row['deadline_on'];
    $department_id = array_key_exists('department_id', $input) ? opt_uuid($input, 'department_id', $errors) : $row['department_id'];
    $application_link = array_key_exists('application_link', $input) ? opt_str($input, 'application_link', 500, $errors) : $row['application_link'];
    if ($application_link !== null && stripos($application_link, 'https://') !== 0) {
        $errors['application_link'] = 'External application link must use HTTPS.';
    }
    $youtube_url = array_key_exists('youtube_url', $input) ? opt_str($input, 'youtube_url', 2048, $errors) : $row['youtube_url'];
    $eligibility = array_key_exists('eligibility', $input) ? opt_str($input, 'eligibility', 4000, $errors) : $row['eligibility'];
    $required_documents = array_key_exists('required_documents', $input) ? opt_str($input, 'required_documents', 4000, $errors) : $row['required_documents'];
    $details = array_key_exists('details', $input) ? req_str($input, 'details', 8000, $errors) : $row['details'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE schemes
         SET title = ?, service_category = ?, status = ?, target_on = ?, deadline_on = ?,
             department_id = ?, application_link = ?, youtube_url = ?, eligibility = ?,
             required_documents = ?, details = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array(
        $title, $service_category, $status, $target_on, $deadline_on,
        $department_id, $application_link, $youtube_url, $eligibility,
        $required_documents, $details, $auth['workspace_id'], $id
    ));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'scheme.update', 'scheme', $id, 'success', array('status' => $status));
    $stmt = $pdo->prepare(
        "SELECT s.*, w.ward_name, d.label AS department_name FROM schemes s
         LEFT JOIN wards w ON w.workspace_id = s.workspace_id AND w.id = s.ward_id
         LEFT JOIN master_values d ON d.workspace_id = s.workspace_id AND d.id = s.department_id
         WHERE s.workspace_id = ? AND s.id = ? LIMIT 1"
    );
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
        'resident_ref' => isset($row['resident_ref']) ? $row['resident_ref'] : null,
        'resident_name' => isset($row['resident_name']) ? $row['resident_name'] : null,
        'scheme_id' => $row['scheme_id'],
        'scheme_title' => isset($row['scheme_title']) ? $row['scheme_title'] : null,
        'scheme_eligibility' => isset($row['scheme_eligibility']) ? $row['scheme_eligibility'] : null,
        'scheme_required_documents' => isset($row['scheme_required_documents']) ? $row['scheme_required_documents'] : null,
        'status' => $row['status'],
        'intake_id' => $row['intake_id'],
        'intake_label' => isset($row['intake_label']) ? $row['intake_label'] : null,
        'owner_user_id' => $row['owner_user_id'],
        'owner_name' => isset($row['owner_name']) ? $row['owner_name'] : null,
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
    $sql = "SELECT sc.*, r.resident_ref, r.display_name AS resident_name,
                   s.title AS scheme_title, s.eligibility AS scheme_eligibility, s.required_documents AS scheme_required_documents,
                   u.display_name AS owner_name, ic.label AS intake_label
            FROM scheme_cases sc
            INNER JOIN residents r ON r.workspace_id = sc.workspace_id AND r.id = sc.resident_id
            INNER JOIN schemes s ON s.workspace_id = sc.workspace_id AND s.id = sc.scheme_id
            LEFT JOIN users u ON u.id = sc.owner_user_id
            LEFT JOIN master_values ic ON ic.workspace_id = sc.workspace_id AND ic.id = sc.intake_id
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
    if (isset($_GET['q']) && trim($_GET['q']) !== '') {
        $like = '%' . trim($_GET['q']) . '%';
        $sql .= " AND (r.display_name LIKE ? OR r.resident_ref LIKE ? OR s.title LIKE ? OR sc.department_reference LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= " ORDER BY sc.created_at DESC LIMIT 200";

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
        "SELECT sc.*, r.resident_ref, r.display_name AS resident_name, r.age AS resident_age, w.ward_name AS resident_ward,
                s.title AS scheme_title, s.service_category AS scheme_category,
                s.eligibility AS scheme_eligibility, s.required_documents AS scheme_required_documents,
                u.display_name AS owner_name, ic.label AS intake_label
         FROM scheme_cases sc
         INNER JOIN residents r ON r.workspace_id = sc.workspace_id AND r.id = sc.resident_id
         LEFT JOIN wards w ON w.workspace_id = r.workspace_id AND w.id = r.ward_id
         INNER JOIN schemes s ON s.workspace_id = sc.workspace_id AND s.id = sc.scheme_id
         LEFT JOIN users u ON u.id = sc.owner_user_id
         LEFT JOIN master_values ic ON ic.workspace_id = sc.workspace_id AND ic.id = sc.intake_id
         WHERE sc.workspace_id = ? AND sc.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Assistance record not found.');
    }

    $out = format_assistance($row);
    $out['resident_age'] = $row['resident_age'] !== null ? (int) $row['resident_age'] : null;
    $out['resident_ward'] = $row['resident_ward'];
    $out['scheme_category'] = $row['scheme_category'];

    $tstmt = $pdo->prepare(
        "SELECT ae.action, ae.detail, ae.created_at, u.display_name AS actor_name
         FROM audit_events ae
         LEFT JOIN users u ON u.id = ae.actor_user_id
         WHERE ae.workspace_id = ? AND ae.resource_type = 'scheme_case' AND ae.resource_id = ?
         ORDER BY ae.created_at DESC, ae.id DESC LIMIT 50"
    );
    $tstmt->execute(array($auth['workspace_id'], $id));
    $timeline = array();
    foreach ($tstmt->fetchAll() as $ev) {
        $det = json_decode($ev['detail'], true);
        $timeline[] = array(
            'action' => $ev['action'],
            'detail' => is_array($det) ? $det : array(),
            'actor_name' => $ev['actor_name'] ?: 'System',
            'created_at' => to_iso_utc($ev['created_at']),
        );
    }
    $out['timeline'] = $timeline;

    json_response(200, $out, $row['row_version']);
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
    $owner_user_id = isset($input['owner_user_id']) && $input['owner_user_id'] !== '' ? req_uuid($input, 'owner_user_id', $errors) : $auth['user_id'];
    $priority = isset($input['priority'])
        ? req_enum($input, 'priority', array('low', 'normal', 'high', 'urgent'), $errors)
        : 'normal';
    $consent_id = opt_uuid($input, 'consent_id', $errors);
    $consent_recorded = !empty($input['consent_recorded']);
    $documents_checked = isset($input['documents_checked']) ? (int) (bool) $input['documents_checked'] : 0;
    $follow_up_on = opt_str($input, 'follow_up_on', 10, $errors);
    $dept_ref = opt_str($input, 'department_reference', 100, $errors);
    $notes = req_str($input, 'notes', 8000, $errors);
    if (!$consent_id && !$consent_recorded) {
        $errors['consent_id'] = 'Citizen consent must be recorded.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pdo->beginTransaction();
    try {
        if ($consent_id) {
            $cstmt = $pdo->prepare(
                "SELECT id FROM consents WHERE workspace_id = ? AND id = ? AND resident_id = ? AND decision = 'granted' LIMIT 1"
            );
            $cstmt->execute(array($auth['workspace_id'], $consent_id, $resident_id));
            if (!$cstmt->fetch()) {
                $pdo->rollBack();
                json_error(422, 'consent_required', 'A valid granted consent record for this resident is required.');
            }
        } else {
            $cstmt = $pdo->prepare(
                "SELECT id FROM consents WHERE workspace_id = ? AND resident_id = ? AND decision = 'granted' ORDER BY id DESC LIMIT 1"
            );
            $cstmt->execute(array($auth['workspace_id'], $resident_id));
            $consent_id = $cstmt->fetchColumn();
            if (!$consent_id) {
                $pdo->prepare(
                    "INSERT INTO consents (workspace_id, resident_id, purpose, channel, decision, notice_version, source)
                     VALUES (?, ?, 'service_contact', 'office', 'granted', 'v1', 'scheme_assistance')"
                )->execute(array($auth['workspace_id'], $resident_id));
                $consent_id = (int) $pdo->lastInsertId();
            }
        }

        $pdo->prepare(
            "INSERT INTO scheme_cases
             (workspace_id, resident_id, scheme_id, status, intake_id, owner_user_id, priority,
              department_reference, follow_up_on, consent_id, documents_checked, notes)
             VALUES (?, ?, ?, 'screening', ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(
            $auth['workspace_id'], $resident_id, $scheme_id, $intake_id,
            $owner_user_id, $priority, $dept_ref, $follow_up_on, $consent_id, $documents_checked, $notes,
        ));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'assistance.create', 'scheme_case', $id, 'success');
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid resident, scheme, intake channel, or owner.');
    }

    $stmt = $pdo->prepare(
        "SELECT sc.*, r.resident_ref, r.display_name AS resident_name,
                s.title AS scheme_title, s.eligibility AS scheme_eligibility, s.required_documents AS scheme_required_documents,
                u.display_name AS owner_name, ic.label AS intake_label
         FROM scheme_cases sc
         INNER JOIN residents r ON r.workspace_id = sc.workspace_id AND r.id = sc.resident_id
         INNER JOIN schemes s ON s.workspace_id = sc.workspace_id AND s.id = sc.scheme_id
         LEFT JOIN users u ON u.id = sc.owner_user_id
         LEFT JOIN master_values ic ON ic.workspace_id = sc.workspace_id AND ic.id = sc.intake_id
         WHERE sc.workspace_id = ? AND sc.id = ?"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, format_assistance($row), $row['row_version']);
}

function handle_update_assistance($id)
{
    $auth = require_auth();
    require_permission($auth, 'assistance.write');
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
    $intake_id = array_key_exists('intake_id', $input) ? req_uuid($input, 'intake_id', $errors) : $row['intake_id'];
    $owner_user_id = array_key_exists('owner_user_id', $input) && $input['owner_user_id'] !== '' ? req_uuid($input, 'owner_user_id', $errors) : $row['owner_user_id'];
    $priority = array_key_exists('priority', $input) ? req_enum($input, 'priority', array('low', 'normal', 'high', 'urgent'), $errors) : $row['priority'];
    $dept_ref = array_key_exists('department_reference', $input) ? opt_str($input, 'department_reference', 100, $errors) : $row['department_reference'];
    $follow_up_on = array_key_exists('follow_up_on', $input) ? opt_str($input, 'follow_up_on', 10, $errors) : $row['follow_up_on'];
    $docs_checked = array_key_exists('documents_checked', $input) ? (int) (bool) $input['documents_checked'] : (int) $row['documents_checked'];
    $notes = array_key_exists('notes', $input) ? req_str($input, 'notes', 8000, $errors) : $row['notes'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->prepare(
        "UPDATE scheme_cases
         SET intake_id = ?, owner_user_id = ?, priority = ?, department_reference = ?,
             follow_up_on = ?, documents_checked = ?, notes = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($intake_id, $owner_user_id, $priority, $dept_ref, $follow_up_on, $docs_checked, $notes, $auth['workspace_id'], $id));

    $gstmt = $pdo->prepare(
        "SELECT sc.*, r.resident_ref, r.display_name AS resident_name,
                s.title AS scheme_title, s.eligibility AS scheme_eligibility, s.required_documents AS scheme_required_documents,
                u.display_name AS owner_name, ic.label AS intake_label
         FROM scheme_cases sc
         INNER JOIN residents r ON r.workspace_id = sc.workspace_id AND r.id = sc.resident_id
         INNER JOIN schemes s ON s.workspace_id = sc.workspace_id AND s.id = sc.scheme_id
         LEFT JOIN users u ON u.id = sc.owner_user_id
         LEFT JOIN master_values ic ON ic.workspace_id = sc.workspace_id AND ic.id = sc.intake_id
         WHERE sc.workspace_id = ? AND sc.id = ? LIMIT 1"
    );
    $gstmt->execute(array($auth['workspace_id'], $id));
    $updated = $gstmt->fetch();
    json_response(200, format_assistance($updated), $updated['row_version']);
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
