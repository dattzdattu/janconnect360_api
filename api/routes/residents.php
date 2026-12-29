<?php
// ============================================================================
// Routes: Residents & Consents (Procedural Core PHP)
// Note: Raw EPIC / Aadhaar fields are intentionally excluded from baseline.
// ============================================================================

function format_resident($row)
{
    return array(
        'id' => $row['id'],
        'resident_ref' => $row['resident_ref'],
        'account_user_id' => $row['account_user_id'],
        'display_name' => $row['display_name'],
        'ward_id' => $row['ward_id'],
        'polling_part_id' => $row['polling_part_id'],
        'preferred_locale' => $row['preferred_locale'],
        'status' => $row['status'],
        'owner_user_id' => $row['owner_user_id'],
        'gender_code' => $row['gender_code'],
        'date_of_birth' => $row['date_of_birth'],
        'age_band' => $row['age_band'],
        'blood_group' => $row['blood_group'],
        'address' => $row['address'],
        'pin' => $row['pin'],
        'mobile' => $row['mobile'],
        'email' => $row['email'],
        'identity_status' => $row['identity_status'],
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_residents()
{
    $auth = require_auth();
    require_permission($auth, 'resident.read');

    $pdo = get_db();
    $limit = get_limit_param();
    $ward_id = isset($_GET['ward_id']) ? trim($_GET['ward_id']) : '';
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $scope_hash = hash('sha256', 'residents|' . $auth['workspace_id'] . '|' . $ward_id . '|' . $q);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT * FROM residents WHERE workspace_id = ?";
    $params = array($auth['workspace_id']);

    if (!$auth['has_workspace_scope']) {
        if (!empty($auth['ward_ids'])) {
            $ph = implode(',', array_fill(0, count($auth['ward_ids']), '?'));
            $sql .= " AND ward_id IN ($ph)";
            $params = array_merge($params, $auth['ward_ids']);
        } else {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
    }
    if ($ward_id !== '' && is_valid_uuid($ward_id)) {
        $sql .= " AND ward_id = ?";
        $params[] = $ward_id;
    }
    if ($q !== '') {
        $sql .= " AND (display_name LIKE ? OR resident_ref LIKE ? OR mobile LIKE ?)";
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($cursor !== null) {
        $sql .= " AND (created_at < ? OR (created_at = ? AND id < ?))";
        $params[] = $cursor['created_at'];
        $params[] = $cursor['created_at'];
        $params[] = $cursor['id'];
    }
    $sql .= " ORDER BY created_at DESC, id DESC LIMIT " . ($limit + 1);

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
        $items[] = format_resident($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => $next_cursor));
}

function handle_get_resident($id)
{
    $auth = require_auth();
    require_permission($auth, 'resident.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Resident not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM residents WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['owner_user_id'], $row['id'])) {
        json_error(404, 'not_found', 'Resident not found.');
    }
    json_response(200, format_resident($row), $row['row_version']);
}

function handle_create_resident()
{
    $auth = require_auth();
    require_permission($auth, 'resident.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $display_name = req_str($input, 'display_name', 160, $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $polling_part_id = opt_uuid($input, 'polling_part_id', $errors);
    $preferred_locale = isset($input['preferred_locale']) ? $input['preferred_locale'] : $auth['workspace_default_locale'];
    if (!in_array($preferred_locale, get_enabled_locales(), true)) {
        $errors['preferred_locale'] = 'Unsupported locale.';
    }
    $mobile = opt_str($input, 'mobile', 16, $errors);
    $email = opt_str($input, 'email', 254, $errors);
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Must be a valid email address.';
    }
    $address = opt_str($input, 'address', 500, $errors);
    $pin = opt_str($input, 'pin', 6, $errors);
    if ($pin !== null && !preg_match('/^[1-9][0-9]{5}$/', $pin)) {
        $errors['pin'] = 'PIN must be 6 digits and cannot start with 0.';
    }
    $blood_group = opt_str($input, 'blood_group', 8, $errors);
    $gender_code = null;
    if (isset($input['gender_code']) && $input['gender_code'] !== null && $input['gender_code'] !== '') {
        $gender_code = req_enum($input, 'gender_code', array('female', 'male', 'nonbinary', 'self_described', 'undisclosed'), $errors);
    }
    $dob = opt_str($input, 'date_of_birth', 10, $errors);
    $owner_user_id = opt_uuid($input, 'owner_user_id', $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    if (!$auth['has_workspace_scope'] && !in_array($ward_id, $auth['ward_ids'], true)) {
        json_error(403, 'wrong_scope', 'You cannot create residents outside your assigned ward scope.');
    }

    $pdo = get_db();
    $id = generate_uuid();
    $ref = generate_ref('RES');

    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            "INSERT INTO residents
             (id, workspace_id, resident_ref, display_name, ward_id, polling_part_id, preferred_locale,
              status, owner_user_id, gender_code, date_of_birth, blood_group, address, pin, mobile, email, identity_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?, ?, ?, ?, ?, ?, 'unverified')"
        )->execute(array(
            $id, $auth['workspace_id'], $ref, $display_name, $ward_id, $polling_part_id, $preferred_locale,
            $owner_user_id, $gender_code, $dob, $blood_group, $address, $pin, $mobile, $email,
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'resident.create', 'resident', $id, 'success', array(
            'resident_ref' => $ref, 'ward_id' => $ward_id,
        ));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid ward, polling part (must belong to selected ward), or owner reference.');
    }

    $stmt = $pdo->prepare("SELECT * FROM residents WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, format_resident($row), $row['row_version']);
}

function handle_update_resident($id)
{
    $auth = require_auth();
    require_permission($auth, 'resident.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Resident not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM residents WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['owner_user_id'], $row['id'])) {
        json_error(404, 'not_found', 'Resident not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $display_name = array_key_exists('display_name', $input) ? req_str($input, 'display_name', 160, $errors) : $row['display_name'];
    $mobile = array_key_exists('mobile', $input) ? opt_str($input, 'mobile', 16, $errors) : $row['mobile'];
    $email = array_key_exists('email', $input) ? opt_str($input, 'email', 254, $errors) : $row['email'];
    $address = array_key_exists('address', $input) ? opt_str($input, 'address', 500, $errors) : $row['address'];
    $pin = array_key_exists('pin', $input) ? opt_str($input, 'pin', 6, $errors) : $row['pin'];
    $status = array_key_exists('status', $input) ? req_enum($input, 'status', array('active', 'inactive', 'pending', 'archived'), $errors) : $row['status'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE residents
         SET display_name = ?, mobile = ?, email = ?, address = ?, pin = ?, status = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($display_name, $mobile, $email, $address, $pin, $status, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'resident.update', 'resident', $id, 'success');
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_resident($updated), $updated['row_version']);
}

function handle_create_resident_consent($resident_id)
{
    $auth = require_auth();
    require_permission($auth, 'consent.assist');
    require_active_workspace($auth);
    if (!is_valid_uuid($resident_id)) {
        json_error(404, 'not_found', 'Resident not found.');
    }

    $pdo = get_db();
    $rstmt = $pdo->prepare("SELECT id, ward_id, owner_user_id FROM residents WHERE workspace_id = ? AND id = ? LIMIT 1");
    $rstmt->execute(array($auth['workspace_id'], $resident_id));
    $res = $rstmt->fetch();
    if (!$res || !can_access_record_scope($auth, $res['ward_id'], $res['owner_user_id'], $res['id'])) {
        json_error(404, 'not_found', 'Resident not found.');
    }

    $input = get_json_input();
    $errors = array();
    $purpose = req_enum($input, 'purpose', array(
        'service_contact', 'donor_contact', 'blood_followup', 'work_profile',
        'job_application', 'household_link', 'outreach', 'publication',
    ), $errors);
    $decision = req_enum($input, 'decision', array('granted', 'revoked'), $errors);
    $channel = null;
    if (isset($input['channel']) && $input['channel'] !== null && $input['channel'] !== '') {
        $channel = req_enum($input, 'channel', array('in_app', 'sms', 'whatsapp', 'email', 'phone', 'office'), $errors);
    }
    $notice_version = req_str($input, 'notice_version', 40, $errors);
    $source = isset($input['source']) ? req_str($input, 'source', 40, $errors) : 'office_assisted';
    $target_id = opt_uuid($input, 'target_id', $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $id = generate_uuid();
    $pdo->beginTransaction();
    $pdo->prepare(
        "INSERT INTO consents (id, workspace_id, resident_id, purpose, target_id, channel, decision, notice_version, source)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    )->execute(array($id, $auth['workspace_id'], $resident_id, $purpose, $target_id, $channel, $decision, $notice_version, $source));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'consent.' . $decision, 'resident', $resident_id, 'success', array(
        'purpose' => $purpose, 'channel' => $channel, 'notice_version' => $notice_version,
    ));
    $pdo->commit();

    $stmt = $pdo->prepare("SELECT * FROM consents WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    json_response(201, $stmt->fetch());
}
