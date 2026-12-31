<?php
// ============================================================================
// Routes: Auth, Session & Options (Procedural Core PHP)
// ============================================================================

function handle_auth_workspaces()
{
    $pdo = get_db();
    $stmt = $pdo->query("SELECT id, slug, name FROM workspaces WHERE status = 'active' ORDER BY name ASC");
    json_response(200, array('items' => $stmt->fetchAll()));
}

function handle_auth_login()
{
    $input = get_json_input();
    $errors = array();
    $workspace_slug = isset($input['workspace_slug']) ? trim((string) $input['workspace_slug']) : '';
    $email = strtolower(req_str($input, 'email', 254, $errors));
    $password = req_str($input, 'password', 200, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Please provide email and password.', $errors);
    }

    $pdo = get_db();
    if ($workspace_slug !== '') {
        $wstmt = $pdo->prepare("SELECT id, slug, name, status, default_locale, timezone FROM workspaces WHERE slug = ? LIMIT 1");
        $wstmt->execute(array($workspace_slug));
        $ws = $wstmt->fetch();
        if (!$ws || $ws['status'] === 'archived') {
            json_error(401, 'invalid_credentials', 'Invalid email or password.');
        }

        $ustmt = $pdo->prepare(
            "SELECT id, display_name, email, password_hash, locale, status
             FROM users
             WHERE workspace_id = ? AND email = ?
             LIMIT 1"
        );
        $ustmt->execute(array($ws['id'], $email));
        $user = $ustmt->fetch();
    } else {
        $stmt = $pdo->prepare(
            "SELECT u.id, u.workspace_id, u.display_name, u.email, u.password_hash, u.locale, u.status,
                    w.slug AS ws_slug, w.name AS ws_name, w.status AS ws_status,
                    w.default_locale AS ws_default_locale, w.timezone AS ws_timezone
             FROM users u
             LEFT JOIN workspaces w ON w.id = u.workspace_id
             WHERE u.email = ? AND (w.id IS NULL OR w.status <> 'archived')
             LIMIT 1"
        );
        $stmt->execute(array($email));
        $row = $stmt->fetch();
        if (!$row) {
            json_error(401, 'invalid_credentials', 'Invalid email or password.');
        }
        $ws = array(
            'id' => $row['workspace_id'] !== null ? (int) $row['workspace_id'] : null,
            'slug' => $row['ws_slug'] ?: 'platform',
            'name' => $row['ws_name'] ?: 'Platform Administration',
            'status' => $row['ws_status'] ?: 'active',
            'default_locale' => $row['ws_default_locale'] ?: 'en',
            'timezone' => $row['ws_timezone'] ?: 'Asia/Kolkata',
        );
        $user = $row;
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        if ($ws['id']) {
            write_audit($pdo, $ws['id'], $user ? $user['id'] : null, 'auth.login', 'session', null, 'denied', array('reason' => 'bad_credentials'));
        }
        json_error(401, 'invalid_credentials', 'Invalid email or password.');
    }

    if ($user['status'] !== 'active') {
        if ($ws['id']) {
            write_audit($pdo, $ws['id'], $user['id'], 'auth.login', 'session', null, 'denied', array('reason' => 'user_inactive'));
        }
        json_error(403, 'user_inactive', 'Your account is not active.');
    }

    $ttl = (int) env_val('JWT_TTL_SECONDS', '28800');
    $now = time();
    $exp = $now + $ttl;
    $jti = bin2hex(random_bytes(16));

    $sstmt = $pdo->prepare(
        "INSERT INTO sessions (workspace_id, user_id, token_jti, ip_address, user_agent, expires_at)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $sstmt->execute(array(
        $ws['id'],
        $user['id'],
        $jti,
        isset($_SERVER['REMOTE_ADDR']) ? substr($_SERVER['REMOTE_ADDR'], 0, 45) : null,
        isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : null,
        gmdate('Y-m-d H:i:s', $exp),
    ));
    $session_id = (int) $pdo->lastInsertId();

    $token = jwt_create(array(
        'sub' => $user['id'],
        'wid' => $ws['id'],
        'jti' => $jti,
        'iat' => $now,
        'exp' => $exp,
    ));

    if ($ws['id']) {
        write_audit($pdo, $ws['id'], $user['id'], 'auth.login', 'session', $session_id, 'success', array());
    }

    if ($ws['id'] === null) {
        $gstmt = $pdo->prepare(
            "SELECT role_code, scope, ward_id FROM role_grants
             WHERE workspace_id IS NULL AND user_id = ? AND status = 'active'
               AND effective_at <= UTC_TIMESTAMP()
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())"
        );
        $gstmt->execute(array($user['id']));
    } else {
        $gstmt = $pdo->prepare(
            "SELECT role_code, scope, ward_id FROM role_grants
             WHERE workspace_id = ? AND user_id = ? AND status = 'active'
               AND effective_at <= UTC_TIMESTAMP()
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())"
        );
        $gstmt->execute(array($ws['id'], $user['id']));
    }
    $grants = $gstmt->fetchAll();

    json_response(200, array(
        'access_token' => $token,
        'token_type' => 'Bearer',
        'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $exp),
        'workspace' => array(
            'id' => $ws['id'],
            'slug' => $ws['slug'],
            'name' => $ws['name'],
            'default_locale' => $ws['default_locale'],
            'timezone' => $ws['timezone'],
        ),
        'user' => array(
            'id' => $user['id'],
            'display_name' => $user['display_name'],
            'email' => $user['email'],
            'locale' => $user['locale'],
        ),
        'grants' => $grants,
    ));
}

function handle_get_session()
{
    $auth = require_auth();
    json_response(200, array(
        'user' => array(
            'id' => $auth['user_id'],
            'display_name' => $auth['display_name'],
            'email' => $auth['email'],
            'locale' => $auth['locale'],
            'resident_id' => $auth['resident_id'],
        ),
        'workspace' => array(
            'id' => $auth['workspace_id'],
            'slug' => $auth['workspace_slug'],
            'name' => $auth['workspace_name'],
            'status' => $auth['workspace_status'],
            'timezone' => $auth['workspace_timezone'],
            'default_locale' => $auth['workspace_default_locale'],
        ),
        'roles' => $auth['roles'],
        'permissions' => $auth['permissions'],
        'grants' => $auth['grants'],
    ));
}

function handle_switch_workspace()
{
    $auth = require_auth();
    $input = get_json_input();
    $errors = array();
    $slug = req_str($input, 'workspace_slug', 80, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'workspace_slug is required.', $errors);
    }

    // For security, user must exist as an active member in target workspace with same email
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT w.id, w.slug, w.name, w.status, w.default_locale, w.timezone,
                u.id AS user_id, u.display_name, u.locale
         FROM workspaces w
         INNER JOIN users u ON u.workspace_id = w.id
         WHERE w.slug = ? AND u.email = ? AND u.status = 'active' AND w.status = 'active'
         LIMIT 1"
    );
    $stmt->execute(array($slug, $auth['email']));
    $target = $stmt->fetch();
    if (!$target) {
        json_error(404, 'not_found', 'Target workspace not found or access denied.');
    }

    // Revoke current session and issue a new token for target workspace
    $pdo->prepare("UPDATE sessions SET revoked_at = UTC_TIMESTAMP() WHERE id = ?")->execute(array($auth['session_id']));

    $ttl = (int) env_val('JWT_TTL_SECONDS', '28800');
    $now = time();
    $exp = $now + $ttl;
    $jti = bin2hex(random_bytes(16));

    $pdo->prepare(
        "INSERT INTO sessions (workspace_id, user_id, token_jti, expires_at) VALUES (?, ?, ?, ?)"
    )->execute(array($target['id'], $target['user_id'], $jti, gmdate('Y-m-d H:i:s', $exp)));

    $token = jwt_create(array(
        'sub' => $target['user_id'],
        'wid' => $target['id'],
        'jti' => $jti,
        'iat' => $now,
        'exp' => $exp,
    ));

    json_response(200, array(
        'access_token' => $token,
        'token_type' => 'Bearer',
        'expires_at' => gmdate('Y-m-d\TH:i:s\Z', $exp),
        'workspace' => array(
            'id' => $target['id'],
            'slug' => $target['slug'],
            'name' => $target['name'],
            'default_locale' => $target['default_locale'],
            'timezone' => $target['timezone'],
        ),
    ));
}

function handle_sign_out()
{
    $auth = require_auth();
    $pdo = get_db();
    $pdo->prepare("UPDATE sessions SET revoked_at = UTC_TIMESTAMP() WHERE id = ?")->execute(array($auth['session_id']));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'auth.sign_out', 'session', $auth['session_id'], 'success');
    json_response(204, null);
}

function handle_get_options($kind)
{
    $auth = require_auth();
    $pdo = get_db();
    $locale = get_request_locale();

    $master_kinds = array(
        'case_categories', 'departments', 'intake_channels', 'employment_types',
        'industries', 'skills', 'task_types', 'programme_categories',
        'work_situations', 'donor_contact_channels',
    );

    if (in_array($kind, $master_kinds, true)) {
        $stmt = $pdo->prepare(
            "SELECT m.id, m.code, COALESCE(ml.label, m.label) AS label, m.settings
             FROM master_values m
             LEFT JOIN master_labels ml
               ON ml.workspace_id = m.workspace_id AND ml.master_value_id = m.id AND ml.locale = ?
             WHERE m.workspace_id = ? AND m.kind = ? AND m.active = 1
             ORDER BY label ASC"
        );
        $stmt->execute(array($locale, $auth['workspace_id'], $kind));
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['settings'] = json_decode($r['settings'], true);
        }
        json_response(200, array('items' => $rows, 'locale' => $locale));
    }

    if ($kind === 'wards') {
        $stmt = $pdo->prepare("SELECT id, ward_code AS code, ward_name AS label FROM wards WHERE workspace_id = ? ORDER BY ward_code ASC");
        $stmt->execute(array($auth['workspace_id']));
        json_response(200, array('items' => $stmt->fetchAll()));
    }

    if ($kind === 'users') {
        $stmt = $pdo->prepare(
            "SELECT id, display_name AS label, email FROM users WHERE workspace_id = ? AND status = 'active' ORDER BY display_name ASC"
        );
        $stmt->execute(array($auth['workspace_id']));
        json_response(200, array('items' => $stmt->fetchAll()));
    }

    json_error(404, 'not_found', "Unknown option kind: $kind");
}
