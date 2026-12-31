<?php
// ============================================================================
// Routes: Households, Membership Reviews & Family Connections (Procedural PHP)
// ============================================================================

function format_household($row)
{
    return array(
        'id' => $row['id'],
        'household_ref' => $row['household_ref'],
        'label' => $row['label'],
        'ward_id' => $row['ward_id'],
        'ward_name' => isset($row['ward_name']) ? $row['ward_name'] : null,
        'landmark' => $row['landmark'],
        'verification_status' => $row['verification_status'],
        'verified_members_count' => isset($row['verified_members_count']) ? (int) $row['verified_members_count'] : 0,
        'office_note' => $row['office_note'],
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_households()
{
    $auth = require_auth();
    require_permission($auth, 'household.read');

    $pdo = get_db();
    $limit = get_limit_param();
    $ward_id = isset($_GET['ward_id']) ? trim($_GET['ward_id']) : '';
    $status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
    $scope_hash = hash('sha256', 'households|' . $auth['workspace_id'] . '|' . $ward_id . '|' . $status_filter);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT h.*, w.ward_name,
                   (SELECT COUNT(*) FROM household_members hm
                    WHERE hm.workspace_id = h.workspace_id AND hm.household_id = h.id AND hm.valid_to IS NULL) AS verified_members_count
            FROM households h
            LEFT JOIN wards w ON w.workspace_id = h.workspace_id AND w.id = h.ward_id
            WHERE h.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if (!$auth['has_workspace_scope'] && !empty($auth['ward_ids'])) {
        $ph = implode(',', array_fill(0, count($auth['ward_ids']), '?'));
        $sql .= " AND h.ward_id IN ($ph)";
        $params = array_merge($params, $auth['ward_ids']);
    }
    if ($ward_id !== '' && is_valid_uuid($ward_id)) {
        $sql .= " AND h.ward_id = ?";
        $params[] = $ward_id;
    }
    if ($status_filter !== '') {
        $sql .= " AND h.verification_status = ?";
        $params[] = $status_filter;
    }
    if ($cursor !== null) {
        $sql .= " AND (h.created_at < ? OR (h.created_at = ? AND h.id < ?))";
        $params[] = $cursor['created_at'];
        $params[] = $cursor['created_at'];
        $params[] = $cursor['id'];
    }
    $sql .= " ORDER BY h.created_at DESC, h.id DESC LIMIT " . ($limit + 1);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $next_cursor = null;
    if (count($rows) > $limit) {
        $last = $rows[$limit - 1];
        $next_cursor = encode_cursor($last['created_at'], $last['id'], $scope_hash);
        $rows = array_slice($rows, 0, $limit);
    }

    $items = array();
    foreach ($rows as $r) {
        $items[] = format_household($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => $next_cursor));
}

function handle_get_household($id)
{
    $auth = require_auth();
    require_permission($auth, 'household.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Household not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT h.*, w.ward_name FROM households h
         LEFT JOIN wards w ON w.workspace_id = h.workspace_id AND w.id = h.ward_id
         WHERE h.workspace_id = ? AND h.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'])) {
        json_error(404, 'not_found', 'Household not found.');
    }

    $mstmt = $pdo->prepare(
        "SELECT hm.id, hm.resident_id, r.resident_ref, r.display_name, hm.relationship_code, hm.valid_from
         FROM household_members hm
         INNER JOIN residents r ON r.workspace_id = hm.workspace_id AND r.id = hm.resident_id
         WHERE hm.workspace_id = ? AND hm.household_id = ? AND hm.valid_to IS NULL
         ORDER BY hm.valid_from ASC"
    );
    $mstmt->execute(array($auth['workspace_id'], $id));

    $data = format_household($row);
    $data['active_members'] = $mstmt->fetchAll();
    json_response(200, $data, $row['row_version']);
}

function handle_create_household()
{
    $auth = require_auth();
    require_permission($auth, 'household.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $label = req_str($input, 'label', 160, $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $landmark = opt_str($input, 'landmark', 200, $errors);
    $office_note = opt_str($input, 'office_note', 2000, $errors);
    $verification_status = isset($input['verification_status']) && $input['verification_status'] !== ''
        ? req_enum($input, 'verification_status', array('unverified', 'verified', 'needs_review'), $errors)
        : 'unverified';
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $ref = generate_ref('HH');

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO households (workspace_id, household_ref, label, ward_id, landmark, verification_status, office_note)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        )->execute(array($auth['workspace_id'], $ref, $label, $ward_id, $landmark, $verification_status, $office_note));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'household.create', 'household', $id, 'success', array('ref' => $ref));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid ward_id for this workspace.');
    }

    $stmt = $pdo->prepare("SELECT * FROM households WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, format_household($row), $row['row_version']);
}

function handle_update_household($id)
{
    $auth = require_auth();
    require_permission($auth, 'household.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Household not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM households WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'])) {
        json_error(404, 'not_found', 'Household not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $label = array_key_exists('label', $input) ? req_str($input, 'label', 160, $errors) : $row['label'];
    $ward_id = array_key_exists('ward_id', $input) ? req_uuid($input, 'ward_id', $errors) : $row['ward_id'];
    $landmark = array_key_exists('landmark', $input) ? opt_str($input, 'landmark', 200, $errors) : $row['landmark'];
    $office_note = array_key_exists('office_note', $input) ? opt_str($input, 'office_note', 2000, $errors) : $row['office_note'];
    $verification_status = array_key_exists('verification_status', $input)
        ? req_enum($input, 'verification_status', array('unverified', 'verified', 'needs_review'), $errors)
        : $row['verification_status'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE households SET label = ?, ward_id = ?, landmark = ?, office_note = ?, verification_status = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($label, $ward_id, $landmark, $office_note, $verification_status, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'household.update', 'household', $id, 'success');
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_household($updated), $updated['row_version']);
}

function handle_create_membership_proposal($household_id)
{
    $auth = require_auth();
    require_permission($auth, 'household.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($household_id)) {
        json_error(404, 'not_found', 'Household not found.');
    }

    $input = get_json_input();
    $errors = array();
    $resident_id = req_uuid($input, 'resident_id', $errors);
    $action = req_enum($input, 'action', array('add', 'move', 'end', 'change_relationship'), $errors);
    $relationship_code = req_str($input, 'relationship_code', 32, $errors);
    $consent_id = req_uuid($input, 'consent_id', $errors);
    $verification_note = req_str($input, 'verification_note', 2000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    // Verify consent belongs to same resident and is granted for household_link
    $cstmt = $pdo->prepare(
        "SELECT id FROM consents
         WHERE workspace_id = ? AND id = ? AND resident_id = ? AND purpose = 'household_link' AND decision = 'granted'
         LIMIT 1"
    );
    $cstmt->execute(array($auth['workspace_id'], $consent_id, $resident_id));
    if (!$cstmt->fetch()) {
        json_error(422, 'consent_required', 'A granted household_link consent for this resident is required.');
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO household_reviews
             (workspace_id, household_id, resident_id, proposed_by_user_id, action, relationship_code, consent_id, verification_note, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
        )->execute(array(
            $auth['workspace_id'], $household_id, $resident_id, $auth['user_id'],
            $action, $relationship_code, $consent_id, $verification_note,
        ));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'household.propose', 'household_review', $id, 'success', array(
            'action' => $action, 'household_id' => $household_id, 'resident_id' => $resident_id,
        ));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid household_id or resident_id for this workspace.');
    }

    $stmt = $pdo->prepare("SELECT * FROM household_reviews WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_list_household_reviews()
{
    $auth = require_auth();
    require_permission($auth, 'household.review');

    $pdo = get_db();
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $sql = "SELECT hr.*, h.household_ref, r.resident_ref, r.display_name AS resident_name
            FROM household_reviews hr
            INNER JOIN households h ON h.workspace_id = hr.workspace_id AND h.id = hr.household_id
            INNER JOIN residents r ON r.workspace_id = hr.workspace_id AND r.id = hr.resident_id
            WHERE hr.workspace_id = ?";
    $params = array($auth['workspace_id']);
    if ($status !== '') {
        $sql .= " AND hr.status = ?";
        $params[] = $status;
    }
    $sql .= " ORDER BY hr.created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_decide_household_review($id)
{
    $auth = require_auth();
    require_permission($auth, 'household.review');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Household review not found.');
    }

    $expected_version = get_if_match_version(true);
    $input = get_json_input();
    $errors = array();
    $decision = req_enum($input, 'decision', array('approved', 'rejected'), $errors);
    $review_note = opt_str($input, 'review_note', 2000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM household_reviews WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $rev = $stmt->fetch();
    if (!$rev) {
        json_error(404, 'not_found', 'Household review not found.');
    }
    check_row_version($rev['row_version'], $expected_version);
    if ($rev['status'] !== 'pending') {
        json_error(422, 'invalid_transition', 'This proposal has already been reviewed.');
    }

    $pdo->beginTransaction();
    try {
        if ($decision === 'approved') {
            $now = now_utc();
            if ($rev['action'] === 'add' || $rev['action'] === 'move' || $rev['action'] === 'change_relationship') {
                // Close any active membership for this resident so only ONE current household exists
                $pdo->prepare(
                    "UPDATE household_members SET valid_to = ?, row_version = row_version + 1
                     WHERE workspace_id = ? AND resident_id = ? AND valid_to IS NULL"
                )->execute(array($now, $auth['workspace_id'], $rev['resident_id']));

                $pdo->prepare(
                    "INSERT INTO household_members (workspace_id, household_id, resident_id, relationship_code, valid_from)
                     VALUES (?, ?, ?, ?, ?)"
                )->execute(array(
                    $auth['workspace_id'], $rev['household_id'],
                    $rev['resident_id'], $rev['relationship_code'], $now,
                ));

                $pdo->prepare(
                    "UPDATE households SET verification_status = 'verified', row_version = row_version + 1
                     WHERE workspace_id = ? AND id = ?"
                )->execute(array($auth['workspace_id'], $rev['household_id']));
            } elseif ($rev['action'] === 'end') {
                $pdo->prepare(
                    "UPDATE household_members SET valid_to = ?, row_version = row_version + 1
                     WHERE workspace_id = ? AND household_id = ? AND resident_id = ? AND valid_to IS NULL"
                )->execute(array($now, $auth['workspace_id'], $rev['household_id'], $rev['resident_id']));
            }
        }

        $pdo->prepare(
            "UPDATE household_reviews
             SET status = ?, reviewer_user_id = ?, review_note = ?, reviewed_at = UTC_TIMESTAMP(), row_version = row_version + 1
             WHERE workspace_id = ? AND id = ?"
        )->execute(array($decision, $auth['user_id'], $review_note, $auth['workspace_id'], $id));

        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'household_review.' . $decision, 'household_review', $id, 'success', array(
            'action' => $rev['action'], 'resident_id' => $rev['resident_id'],
        ));
        $stmt->execute(array($auth['workspace_id'], $id));
        $updated = $stmt->fetch();
        $pdo->commit();
        json_response(200, $updated, $updated['row_version']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function handle_create_family_connection($household_id)
{
    $auth = require_auth();
    require_permission($auth, 'household.review');
    require_active_workspace($auth);
    if (!is_valid_uuid($household_id)) {
        json_error(404, 'not_found', 'Household not found.');
    }

    $input = get_json_input();
    $errors = array();
    $first = req_uuid($input, 'first_resident_id', $errors);
    $second = req_uuid($input, 'second_resident_id', $errors);
    $rel = req_str($input, 'relationship_code', 32, $errors);
    $consent_id = req_uuid($input, 'consent_id', $errors);
    $note = req_str($input, 'verification_note', 2000, $errors);
    if ($first !== '' && $first === $second) {
        $errors['second_resident_id'] = 'First and second residents must be distinct.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    try {
        $pdo->prepare(
            "INSERT INTO family_connections
             (workspace_id, household_id, first_resident_id, second_resident_id, relationship_code, consent_id, verification_note, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'verified')"
        )->execute(array($auth['workspace_id'], $household_id, $first, $second, $rel, $consent_id, $note));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'family_connection.create', 'family_connection', $id, 'success');
    } catch (PDOException $e) {
        json_error(422, 'wrong_scope', 'Invalid household_id or resident IDs for this workspace.');
    }

    $stmt = $pdo->prepare("SELECT * FROM family_connections WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_list_family_connections()
{
    $auth = require_auth();
    if (!has_permission($auth, 'household.read') && !has_permission($auth, 'household.self')) {
        json_error(403, 'forbidden', 'Missing required permission.');
    }

    $pdo = get_db();
    $is_citizen = !has_permission($auth, 'household.read') && has_permission($auth, 'household.self');
    $sql = "SELECT fc.id, fc.household_id, fc.first_resident_id, fc.second_resident_id,
                   fc.relationship_code, fc.status, r1.display_name AS first_name, r2.display_name AS second_name
            FROM family_connections fc
            INNER JOIN residents r1 ON r1.workspace_id = fc.workspace_id AND r1.id = fc.first_resident_id
            INNER JOIN residents r2 ON r2.workspace_id = fc.workspace_id AND r2.id = fc.second_resident_id
            WHERE fc.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if ($is_citizen) {
        if ($auth['resident_id'] === null) {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
        $sql .= " AND fc.status = 'verified' AND (fc.first_resident_id = ? OR fc.second_resident_id = ?)";
        $params[] = $auth['resident_id'];
        $params[] = $auth['resident_id'];
    }
    $sql .= " ORDER BY fc.created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}
