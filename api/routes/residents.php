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
        'polling_part_label' => isset($row['polling_part_label']) ? $row['polling_part_label'] : null,
        'section_name' => isset($row['section_name']) ? $row['section_name'] : null,
        'village_city' => isset($row['village_city']) ? $row['village_city'] : null,
        'taluka' => isset($row['taluka']) ? $row['taluka'] : null,
        'district' => isset($row['district']) ? $row['district'] : null,
        'state' => isset($row['state']) ? $row['state'] : null,
        'booth_pin' => isset($row['booth_pin']) ? $row['booth_pin'] : null,
        'preferred_locale' => $row['preferred_locale'],
        'status' => $row['status'],
        'owner_user_id' => $row['owner_user_id'],
        'gender_code' => $row['gender_code'],
        'relation_type' => isset($row['relation_type']) ? $row['relation_type'] : null,
        'relative_name' => isset($row['relative_name']) ? $row['relative_name'] : null,
        'gender_self' => $row['gender_self'],
        'date_of_birth' => $row['date_of_birth'],
        'age' => isset($row['age']) && $row['age'] !== null ? (int) $row['age'] : null,
        'anniversary_date' => $row['anniversary_date'],
        'age_band' => $row['age_band'],
        'blood_group' => $row['blood_group'],
        'accessibility_note' => $row['accessibility_note'],
        'address' => $row['address'],
        'house_number' => isset($row['house_number']) ? $row['house_number'] : null,
        'pin' => $row['pin'],
        'mobile' => $row['mobile'],
        'email' => $row['email'],
        'emergency_name' => $row['emergency_name'],
        'emergency_phone' => $row['emergency_phone'],
        'identity_status' => $row['identity_status'],
        'epic_number' => $row['epic_number'],
        'aadhaar_last4' => $row['aadhaar_last4'],
        'photo_file_id' => $row['photo_file_id'],
        'office_note' => $row['office_note'],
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
    $polling_part_id = isset($_GET['polling_part_id']) ? trim($_GET['polling_part_id']) : '';
    $status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
    $scope_hash = hash('sha256', 'residents|' . $auth['workspace_id'] . '|' . $ward_id . '|' . $polling_part_id . '|' . $status_filter . '|' . $q);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT r.*, CONCAT(p.part_code, ' · ', p.booth_name) AS polling_part_label,
                   p.village_city, p.taluka, p.district, p.state, p.pin AS booth_pin
            FROM residents r
            LEFT JOIN polling_parts p ON p.workspace_id = r.workspace_id AND p.id = r.polling_part_id
            WHERE r.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if (!$auth['has_workspace_scope']) {
        if (!empty($auth['ward_ids'])) {
            $ph = implode(',', array_fill(0, count($auth['ward_ids']), '?'));
            $sql .= " AND r.ward_id IN ($ph)";
            $params = array_merge($params, $auth['ward_ids']);
        } else {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
    }
    if ($status_filter !== '') {
        $sql .= " AND r.status = ?";
        $params[] = $status_filter;
    } else {
        $sql .= " AND r.status <> 'archived'";
    }
    if ($ward_id !== '' && is_valid_uuid($ward_id)) {
        $sql .= " AND r.ward_id = ?";
        $params[] = $ward_id;
    }
    if ($polling_part_id !== '' && is_valid_uuid($polling_part_id)) {
        $sql .= " AND r.polling_part_id = ?";
        $params[] = $polling_part_id;
    }
    if ($q !== '') {
        $sql .= " AND (r.display_name LIKE ? OR r.resident_ref LIKE ? OR r.mobile LIKE ?)";
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($cursor !== null) {
        $sql .= " AND (r.created_at < ? OR (r.created_at = ? AND r.id < ?))";
        $params[] = $cursor['created_at'];
        $params[] = $cursor['created_at'];
        $params[] = $cursor['id'];
    }
    $sql .= " ORDER BY r.created_at DESC, r.id DESC LIMIT " . ($limit + 1);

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
    $stmt = $pdo->prepare(
        "SELECT r.*, CONCAT(p.part_code, ' · ', p.booth_name) AS polling_part_label,
                p.village_city, p.taluka, p.district, p.state, p.pin AS booth_pin
         FROM residents r
         LEFT JOIN polling_parts p ON p.workspace_id = r.workspace_id AND p.id = r.polling_part_id
         WHERE r.workspace_id = ? AND r.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['owner_user_id'], $row['id'])) {
        json_error(404, 'not_found', 'Resident not found.');
    }

    $data = format_resident($row);
    $hstmt = $pdo->prepare(
        "SELECT hm.household_id, hm.relationship_code, h.household_ref, h.label
         FROM household_members hm
         INNER JOIN households h ON h.workspace_id = hm.workspace_id AND h.id = hm.household_id
         WHERE hm.workspace_id = ? AND hm.resident_id = ? AND hm.valid_to IS NULL
         LIMIT 1"
    );
    $hstmt->execute(array($auth['workspace_id'], $id));
    $hh = $hstmt->fetch();
    $data['active_household'] = $hh ? $hh : null;

    json_response(200, $data, $row['row_version']);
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
    $gender_self = opt_str($input, 'gender_self', 120, $errors);
    $section_name = opt_str($input, 'section_name', 160, $errors);
    $house_number = opt_str($input, 'house_number', 60, $errors);
    $relation_type = null;
    if (isset($input['relation_type']) && $input['relation_type'] !== null && $input['relation_type'] !== '') {
        $relation_type = req_enum($input, 'relation_type', array('father', 'husband', 'mother', 'other'), $errors);
    }
    $relative_name = opt_str($input, 'relative_name', 160, $errors);
    $age = (isset($input['age']) && $input['age'] !== null && $input['age'] !== '') ? max(0, min(150, (int) $input['age'])) : null;
    $dob = opt_str($input, 'date_of_birth', 10, $errors);
    $anniversary_date = opt_str($input, 'anniversary_date', 10, $errors);
    $age_band = null;
    if (isset($input['age_band']) && $input['age_band'] !== null && $input['age_band'] !== '') {
        $age_band = req_enum($input, 'age_band', array('0-17', '18-29', '30-44', '45-59', '60+'), $errors);
    }
    $accessibility_note = opt_str($input, 'accessibility_note', 1000, $errors);
    $emergency_name = opt_str($input, 'emergency_name', 160, $errors);
    $emergency_phone = opt_str($input, 'emergency_phone', 16, $errors);
    $epic_number = opt_str($input, 'epic_number', 20, $errors);
    $aadhaar_last4 = opt_str($input, 'aadhaar_last4', 4, $errors);
    if ($aadhaar_last4 !== null && !preg_match('/^[0-9]{4}$/', $aadhaar_last4)) {
        $errors['aadhaar_last4'] = 'Aadhaar last 4 digits must be exactly 4 digits.';
    }
    $identity_status = isset($input['identity_status']) && $input['identity_status'] !== ''
        ? req_enum($input, 'identity_status', array('unverified', 'pending', 'verified', 'rejected'), $errors)
        : 'unverified';
    $photo_file_id = opt_uuid($input, 'photo_file_id', $errors);
    $office_note = opt_str($input, 'office_note', 2000, $errors);
    $status = isset($input['status']) && $input['status'] !== ''
        ? req_enum($input, 'status', array('active', 'inactive', 'pending', 'archived'), $errors)
        : 'active';
    $owner_user_id = opt_uuid($input, 'owner_user_id', $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    if (!$auth['has_workspace_scope'] && !in_array($ward_id, $auth['ward_ids'], true)) {
        json_error(403, 'wrong_scope', 'You cannot create residents outside your assigned ward scope.');
    }

    $pdo = get_db();
    $ref = generate_ref('RES');

    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            "INSERT INTO residents
             (workspace_id, resident_ref, display_name, ward_id, polling_part_id, section_name, preferred_locale,
              status, owner_user_id, gender_code, relation_type, relative_name, gender_self, date_of_birth, age, anniversary_date, age_band,
              blood_group, accessibility_note, address, house_number, pin, mobile, email, emergency_name, emergency_phone,
              identity_status, epic_number, aadhaar_last4, photo_file_id, office_note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(
            $auth['workspace_id'], $ref, $display_name, $ward_id, $polling_part_id, $section_name, $preferred_locale,
            $status, $owner_user_id, $gender_code, $relation_type, $relative_name, $gender_self, $dob, $age, $anniversary_date, $age_band,
            $blood_group, $accessibility_note, $address, $house_number, $pin, $mobile, $email, $emergency_name, $emergency_phone,
            $identity_status, $epic_number, $aadhaar_last4, $photo_file_id, $office_note,
        ));
        $id = (int) $pdo->lastInsertId();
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
    $stmt = $pdo->prepare(
        "SELECT r.*, CONCAT(p.part_code, ' · ', p.booth_name) AS polling_part_label,
                p.village_city, p.taluka, p.district, p.state, p.pin AS booth_pin
         FROM residents r
         LEFT JOIN polling_parts p ON p.workspace_id = r.workspace_id AND p.id = r.polling_part_id
         WHERE r.workspace_id = ? AND r.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['owner_user_id'], $row['id'])) {
        json_error(404, 'not_found', 'Resident not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $display_name = array_key_exists('display_name', $input) ? req_str($input, 'display_name', 160, $errors) : $row['display_name'];
    $ward_id = array_key_exists('ward_id', $input) ? req_uuid($input, 'ward_id', $errors) : $row['ward_id'];
    $polling_part_id = array_key_exists('polling_part_id', $input) ? opt_uuid($input, 'polling_part_id', $errors) : $row['polling_part_id'];
    $preferred_locale = array_key_exists('preferred_locale', $input) ? $input['preferred_locale'] : $row['preferred_locale'];
    if (!in_array($preferred_locale, get_enabled_locales(), true)) {
        $errors['preferred_locale'] = 'Unsupported locale.';
    }
    $owner_user_id = array_key_exists('owner_user_id', $input) ? opt_uuid($input, 'owner_user_id', $errors) : $row['owner_user_id'];
    $gender_code = $row['gender_code'];
    if (array_key_exists('gender_code', $input)) {
        $gender_code = ($input['gender_code'] !== null && $input['gender_code'] !== '')
            ? req_enum($input, 'gender_code', array('female', 'male', 'nonbinary', 'self_described', 'undisclosed'), $errors)
            : null;
    }
    $gender_self = array_key_exists('gender_self', $input) ? opt_str($input, 'gender_self', 120, $errors) : $row['gender_self'];
    $section_name = array_key_exists('section_name', $input) ? opt_str($input, 'section_name', 160, $errors) : $row['section_name'];
    $house_number = array_key_exists('house_number', $input) ? opt_str($input, 'house_number', 60, $errors) : $row['house_number'];
    $relation_type = $row['relation_type'];
    if (array_key_exists('relation_type', $input)) {
        $relation_type = ($input['relation_type'] !== null && $input['relation_type'] !== '')
            ? req_enum($input, 'relation_type', array('father', 'husband', 'mother', 'other'), $errors)
            : null;
    }
    $relative_name = array_key_exists('relative_name', $input) ? opt_str($input, 'relative_name', 160, $errors) : $row['relative_name'];
    $age = $row['age'];
    if (array_key_exists('age', $input)) {
        $age = ($input['age'] !== null && $input['age'] !== '') ? max(0, min(150, (int) $input['age'])) : null;
    }
    $dob = array_key_exists('date_of_birth', $input) ? opt_str($input, 'date_of_birth', 10, $errors) : $row['date_of_birth'];
    $anniversary_date = array_key_exists('anniversary_date', $input) ? opt_str($input, 'anniversary_date', 10, $errors) : $row['anniversary_date'];
    $age_band = $row['age_band'];
    if (array_key_exists('age_band', $input)) {
        $age_band = ($input['age_band'] !== null && $input['age_band'] !== '')
            ? req_enum($input, 'age_band', array('0-17', '18-29', '30-44', '45-59', '60+'), $errors)
            : null;
    }
    $blood_group = array_key_exists('blood_group', $input) ? opt_str($input, 'blood_group', 8, $errors) : $row['blood_group'];
    $accessibility_note = array_key_exists('accessibility_note', $input) ? opt_str($input, 'accessibility_note', 1000, $errors) : $row['accessibility_note'];
    $mobile = array_key_exists('mobile', $input) ? opt_str($input, 'mobile', 16, $errors) : $row['mobile'];
    $email = array_key_exists('email', $input) ? opt_str($input, 'email', 254, $errors) : $row['email'];
    $address = array_key_exists('address', $input) ? opt_str($input, 'address', 500, $errors) : $row['address'];
    $pin = array_key_exists('pin', $input) ? opt_str($input, 'pin', 6, $errors) : $row['pin'];
    $emergency_name = array_key_exists('emergency_name', $input) ? opt_str($input, 'emergency_name', 160, $errors) : $row['emergency_name'];
    $emergency_phone = array_key_exists('emergency_phone', $input) ? opt_str($input, 'emergency_phone', 16, $errors) : $row['emergency_phone'];
    $epic_number = array_key_exists('epic_number', $input) ? opt_str($input, 'epic_number', 20, $errors) : $row['epic_number'];
    $aadhaar_last4 = array_key_exists('aadhaar_last4', $input) ? opt_str($input, 'aadhaar_last4', 4, $errors) : $row['aadhaar_last4'];
    if ($aadhaar_last4 !== null && !preg_match('/^[0-9]{4}$/', $aadhaar_last4)) {
        $errors['aadhaar_last4'] = 'Aadhaar last 4 digits must be exactly 4 digits.';
    }
    $identity_status = array_key_exists('identity_status', $input)
        ? req_enum($input, 'identity_status', array('unverified', 'pending', 'verified', 'rejected'), $errors)
        : $row['identity_status'];
    $photo_file_id = array_key_exists('photo_file_id', $input) ? opt_uuid($input, 'photo_file_id', $errors) : $row['photo_file_id'];
    $office_note = array_key_exists('office_note', $input) ? opt_str($input, 'office_note', 2000, $errors) : $row['office_note'];
    $status = array_key_exists('status', $input) ? req_enum($input, 'status', array('active', 'inactive', 'pending', 'archived'), $errors) : $row['status'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE residents
         SET display_name = ?, ward_id = ?, polling_part_id = ?, section_name = ?, preferred_locale = ?, owner_user_id = ?,
             gender_code = ?, relation_type = ?, relative_name = ?, gender_self = ?, date_of_birth = ?, age = ?, anniversary_date = ?, age_band = ?,
             blood_group = ?, accessibility_note = ?, mobile = ?, email = ?, address = ?, house_number = ?, pin = ?,
             emergency_name = ?, emergency_phone = ?, identity_status = ?, epic_number = ?, aadhaar_last4 = ?,
             photo_file_id = ?, office_note = ?, status = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array(
        $display_name, $ward_id, $polling_part_id, $section_name, $preferred_locale, $owner_user_id,
        $gender_code, $relation_type, $relative_name, $gender_self, $dob, $age, $anniversary_date, $age_band,
        $blood_group, $accessibility_note, $mobile, $email, $address, $house_number, $pin,
        $emergency_name, $emergency_phone, $identity_status, $epic_number, $aadhaar_last4,
        $photo_file_id, $office_note, $status, $auth['workspace_id'], $id
    ));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'resident.update', 'resident', $id, 'success');
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_resident($updated), $updated['row_version']);
}

function handle_list_resident_consents($resident_id)
{
    $auth = require_auth();
    require_permission($auth, 'resident.read');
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

    $stmt = $pdo->prepare(
        "SELECT * FROM consents WHERE workspace_id = ? AND resident_id = ? ORDER BY created_at DESC, id DESC LIMIT 100"
    );
    $stmt->execute(array($auth['workspace_id'], $resident_id));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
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

    $pdo->beginTransaction();
    $pdo->prepare(
        "INSERT INTO consents (workspace_id, resident_id, purpose, target_id, channel, decision, notice_version, source)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    )->execute(array($auth['workspace_id'], $resident_id, $purpose, $target_id, $channel, $decision, $notice_version, $source));
    $id = (int) $pdo->lastInsertId();
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'consent.' . $decision, 'resident', $resident_id, 'success', array(
        'purpose' => $purpose, 'channel' => $channel, 'notice_version' => $notice_version,
    ));
    $pdo->commit();

    $stmt = $pdo->prepare("SELECT * FROM consents WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    json_response(201, $stmt->fetch());
}
