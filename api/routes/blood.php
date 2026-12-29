<?php
// ============================================================================
// Routes: Blood Donor Registry & Coordination Requests (Procedural Core PHP)
// ============================================================================

function get_valid_blood_groups()
{
    return array('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-');
}

function handle_put_my_donor_registration()
{
    $auth = require_auth();
    require_permission($auth, 'blood.self');
    require_active_workspace($auth);
    if ($auth['resident_id'] === null) {
        json_error(403, 'forbidden', 'No resident profile is linked to this account.');
    }

    $input = get_json_input();
    $errors = array();
    $blood_group = req_enum($input, 'blood_group', get_valid_blood_groups(), $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $availability = req_enum($input, 'availability', array('available', 'unavailable', 'paused'), $errors);
    $contact_channel_id = req_uuid($input, 'contact_channel_id', $errors);
    $consent_id = req_uuid($input, 'consent_id', $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    // Verify active donor_contact consent
    $cstmt = $pdo->prepare(
        "SELECT id FROM consents
         WHERE workspace_id = ? AND id = ? AND resident_id = ? AND purpose = 'donor_contact' AND decision = 'granted'
         LIMIT 1"
    );
    $cstmt->execute(array($auth['workspace_id'], $consent_id, $auth['resident_id']));
    if (!$cstmt->fetch()) {
        json_error(422, 'consent_required', 'Active donor_contact consent is required.');
    }

    $id = generate_uuid();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO donor_registrations
             (id, workspace_id, resident_id, ward_id, blood_group, availability, contact_channel_id, consent_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               ward_id = VALUES(ward_id),
               blood_group = VALUES(blood_group),
               availability = VALUES(availability),
               contact_channel_id = VALUES(contact_channel_id),
               consent_id = VALUES(consent_id),
               row_version = row_version + 1"
        )->execute(array(
            $id, $auth['workspace_id'], $auth['resident_id'], $ward_id,
            $blood_group, $availability, $contact_channel_id, $consent_id,
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'donor.upsert', 'donor_registration', $auth['resident_id'], 'success', array(
            'availability' => $availability, 'blood_group' => $blood_group,
        ));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid ward_id or contact_channel_id.');
    }

    $stmt = $pdo->prepare("SELECT * FROM donor_registrations WHERE workspace_id = ? AND resident_id = ?");
    $stmt->execute(array($auth['workspace_id'], $auth['resident_id']));
    $row = $stmt->fetch();
    json_response(200, $row, $row['row_version']);
}

function handle_list_donors()
{
    $auth = require_auth();
    require_permission($auth, 'donor.coordinate');

    $pdo = get_db();
    $sql = "SELECT d.id, d.resident_id, r.display_name, r.mobile, d.ward_id, w.ward_name,
                   d.blood_group, d.availability, d.contact_channel_id, m.label AS channel_label,
                   d.consent_id, d.updated_at
            FROM donor_registrations d
            INNER JOIN residents r ON r.workspace_id = d.workspace_id AND r.id = d.resident_id
            LEFT JOIN wards w ON w.workspace_id = d.workspace_id AND w.id = d.ward_id
            LEFT JOIN master_values m ON m.workspace_id = d.workspace_id AND m.id = d.contact_channel_id
            WHERE d.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if (isset($_GET['blood_group']) && $_GET['blood_group'] !== '') {
        $sql .= " AND d.blood_group = ?";
        $params[] = trim($_GET['blood_group']);
    }
    if (isset($_GET['ward_id']) && is_valid_uuid($_GET['ward_id'])) {
        $sql .= " AND d.ward_id = ?";
        $params[] = $_GET['ward_id'];
    }
    $availability = isset($_GET['availability']) ? trim($_GET['availability']) : 'available';
    if ($availability !== 'all') {
        $sql .= " AND d.availability = ?";
        $params[] = $availability;
    }
    $sql .= " ORDER BY d.updated_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    // Purpose-based access log for reading consented donor contacts
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'donor.coordinate_read', 'donor_registration', null, 'success', array(
        'count' => count($items),
        'blood_group' => isset($_GET['blood_group']) ? $_GET['blood_group'] : null,
    ));

    json_response(200, array('items' => $items, 'next_cursor' => null));
}

function handle_list_blood_requests()
{
    $auth = require_auth();
    require_permission($auth, 'blood.read');

    $pdo = get_db();
    $sql = "SELECT br.*, r.display_name AS resident_name, w.ward_name
            FROM blood_requests br
            INNER JOIN residents r ON r.workspace_id = br.workspace_id AND r.id = br.resident_id
            LEFT JOIN wards w ON w.workspace_id = br.workspace_id AND w.id = br.ward_id
            WHERE br.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $sql .= " AND br.status = ?";
        $params[] = trim($_GET['status']);
    }
    if (isset($_GET['requested_group']) && $_GET['requested_group'] !== '') {
        $sql .= " AND br.requested_group = ?";
        $params[] = trim($_GET['requested_group']);
    }
    $sql .= " ORDER BY br.created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_blood_request()
{
    $auth = require_auth();
    $is_citizen = !has_permission($auth, 'blood.write') && has_permission($auth, 'blood.self');
    if (!has_permission($auth, 'blood.write') && !$is_citizen) {
        json_error(403, 'forbidden', 'Missing required permission.');
    }
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $resident_id = $is_citizen ? (string) $auth['resident_id'] : req_uuid($input, 'resident_id', $errors);
    $facility_name = req_str($input, 'facility_name', 160, $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $requested_group = req_enum($input, 'requested_group', get_valid_blood_groups(), $errors);
    $needed_on = req_str($input, 'needed_on', 10, $errors);
    if ($needed_on !== '' && $needed_on < gmdate('Y-m-d')) {
        $errors['needed_on'] = 'needed_on must be today or a future date.';
    }
    $note = opt_str($input, 'note', 2000, $errors);
    $consent_id = req_uuid($input, 'consent_id', $errors);
    if ($resident_id === '') {
        $errors['resident_id'] = 'A valid resident profile is required.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $cstmt = $pdo->prepare(
        "SELECT id FROM consents
         WHERE workspace_id = ? AND id = ? AND resident_id = ? AND purpose = 'blood_followup' AND decision = 'granted'
         LIMIT 1"
    );
    $cstmt->execute(array($auth['workspace_id'], $consent_id, $resident_id));
    if (!$cstmt->fetch()) {
        json_error(422, 'consent_required', 'Active blood_followup consent is required.');
    }

    $id = generate_uuid();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO blood_requests
             (id, workspace_id, resident_id, facility_name, ward_id, requested_group, needed_on, status, note, consent_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'requested', ?, ?)"
        )->execute(array($id, $auth['workspace_id'], $resident_id, $facility_name, $ward_id, $requested_group, $needed_on, $note, $consent_id));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'blood_request.create', 'blood_request', $id, 'success', array(
            'requested_group' => $requested_group,
        ));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid resident_id or ward_id.');
    }

    $stmt = $pdo->prepare("SELECT * FROM blood_requests WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_transition_blood_request($id)
{
    $auth = require_auth();
    require_permission($auth, 'blood.coordinate');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Blood request not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM blood_requests WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Blood request not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $status = req_enum($input, 'status', array('coordinating', 'referred', 'fulfilled', 'closed', 'cancelled'), $errors);
    $owner_user_id = isset($input['owner_user_id']) ? req_uuid($input, 'owner_user_id', $errors) : $row['owner_user_id'];
    $note = array_key_exists('note', $input) ? opt_str($input, 'note', 2000, $errors) : $row['note'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE blood_requests SET status = ?, owner_user_id = ?, note = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($status, $owner_user_id, $note, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'blood_request.transition', 'blood_request', $id, 'success', array(
        'from' => $row['status'], 'to' => $status,
    ));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, $updated, $updated['row_version']);
}
