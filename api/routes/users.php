<?php
// ============================================================================
// Routes: Users & Role Grants (Procedural Core PHP)
// ============================================================================

function format_user($row)
{
    return array(
        'id' => $row['id'],
        'workspace_id' => $row['workspace_id'],
        'display_name' => $row['display_name'],
        'email' => $row['email'],
        'mobile' => $row['mobile'],
        'locale' => $row['locale'],
        'status' => $row['status'],
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_users()
{
    $auth = require_auth();
    require_permission($auth, 'user.manage');

    $pdo = get_db();
    $limit = get_limit_param();
    $scope_hash = hash('sha256', 'users|' . $auth['workspace_id']);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT * FROM users WHERE workspace_id = ?";
    $params = array($auth['workspace_id']);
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
        $items[] = format_user($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => $next_cursor));
}

function handle_get_user($id)
{
    $auth = require_auth();
    require_permission($auth, 'user.manage');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'User not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'User not found.');
    }
    json_response(200, format_user($row), $row['row_version']);
}

function handle_create_user()
{
    $auth = require_auth();
    require_permission($auth, 'user.manage');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $display_name = req_str($input, 'display_name', 160, $errors);
    $email = strtolower(req_str($input, 'email', 254, $errors));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Must be a valid email address.';
    }
    $password = req_str($input, 'password', 200, $errors, 8);
    $mobile = opt_str($input, 'mobile', 16, $errors);
    $locale = isset($input['locale']) ? $input['locale'] : $auth['workspace_default_locale'];
    if (!in_array($locale, get_enabled_locales(), true)) {
        $errors['locale'] = 'Unsupported locale.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $user_id = generate_uuid();
    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "INSERT INTO users (id, workspace_id, identity_subject, display_name, email, mobile, password_hash, locale, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')"
        );
        $stmt->execute(array($user_id, $auth['workspace_id'], 'local:' . $email, $display_name, $email, $mobile, $hash, $locale));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'user.create', 'user', $user_id, 'success', array('email' => $email));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'A user with this email already exists in this workspace.');
        }
        throw $e;
    }

    $gstmt = $pdo->prepare("SELECT * FROM users WHERE workspace_id = ? AND id = ?");
    $gstmt->execute(array($auth['workspace_id'], $user_id));
    $row = $gstmt->fetch();
    json_response(201, format_user($row), $row['row_version']);
}

function handle_update_user_status($id)
{
    $auth = require_auth();
    require_permission($auth, 'user.manage');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'User not found.');
    }

    $expected_version = get_if_match_version(true);
    $input = get_json_input();
    $errors = array();
    $status = req_enum($input, 'status', array('invited', 'active', 'suspended', 'deactivated'), $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Invalid status.', $errors);
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'User not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE users SET status = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($status, $auth['workspace_id'], $id));
    if ($status === 'suspended' || $status === 'deactivated') {
        // Immediately revoke active sessions
        $pdo->prepare("UPDATE sessions SET revoked_at = UTC_TIMESTAMP() WHERE workspace_id = ? AND user_id = ? AND revoked_at IS NULL")
            ->execute(array($auth['workspace_id'], $id));
    }
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'user.status', 'user', $id, 'success', array(
        'from' => $row['status'], 'to' => $status,
    ));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_user($updated), $updated['row_version']);
}

function handle_list_role_grants()
{
    $auth = require_auth();
    require_permission($auth, 'grant.read');

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT rg.*, u.display_name AS user_name, w.ward_name
         FROM role_grants rg
         INNER JOIN users u ON u.workspace_id = rg.workspace_id AND u.id = rg.user_id
         LEFT JOIN wards w ON w.workspace_id = rg.workspace_id AND w.id = rg.ward_id
         WHERE rg.workspace_id = ?
         ORDER BY rg.created_at DESC LIMIT 100"
    );
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_role_grant()
{
    $auth = require_auth();
    require_permission($auth, 'grant.manage');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $user_id = req_uuid($input, 'user_id', $errors);
    $role_code = req_enum($input, 'role_code', array(
        'representative', 'councillor', 'office_supervisor', 'case_officer',
        'data_steward', 'field_coordinator', 'citizen', 'party_admin', 'platform_admin',
    ), $errors);
    $scope = req_enum($input, 'scope', array('workspace', 'ward', 'assigned', 'self', 'organisation', 'platform'), $errors);
    $ward_id = opt_uuid($input, 'ward_id', $errors);
    $notes = opt_str($input, 'notes', 2000, $errors);

    if ($scope === 'ward' && $ward_id === null) {
        $errors['ward_id'] = 'ward_id is required when scope is ward.';
    }
    if ($role_code === 'platform_admin' && !in_array('platform_admin', $auth['roles'], true)) {
        json_error(403, 'forbidden', 'Only a platform administrator can grant platform_admin.');
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO role_grants (id, workspace_id, user_id, role_code, ward_id, scope, approved_by_user_id, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?)"
        )->execute(array($id, $auth['workspace_id'], $user_id, $role_code, $ward_id, $scope, $auth['user_id'], $notes));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'grant.create', 'role_grant', $id, 'success', array(
            'user_id' => $user_id, 'role_code' => $role_code, 'scope' => $scope,
        ));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'User or ward does not belong to this workspace.');
    }

    $stmt = $pdo->prepare("SELECT * FROM role_grants WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_decide_role_grant($id)
{
    $auth = require_auth();
    require_permission($auth, 'grant.manage');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Role grant not found.');
    }

    $expected_version = get_if_match_version(true);
    $input = get_json_input();
    $errors = array();
    $status = req_enum($input, 'status', array('active', 'revoked', 'expired'), $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Invalid status.', $errors);
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM role_grants WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Role grant not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE role_grants SET status = ?, approved_by_user_id = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($status, $auth['user_id'], $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'grant.decision', 'role_grant', $id, 'success', array(
        'from' => $row['status'], 'to' => $status,
    ));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, $updated, $updated['row_version']);
}
