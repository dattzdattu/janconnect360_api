<?php
// ============================================================================
// InfiJanConnect360 — Core Helpers (Procedural Core PHP)
// ============================================================================

function get_request_id()
{
    static $req_id = null;
    if ($req_id === null) {
        $req_id = generate_uuid();
    }
    return $req_id;
}

function generate_uuid()
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function is_valid_uuid($val)
{
    if (!is_string($val)) {
        return false;
    }
    return (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $val);
}

// ----------------------------------------------------------------------------
// Headers, CORS & Request Body
// ----------------------------------------------------------------------------

function send_cors_headers()
{
    $allowed = env_val('CORS_ALLOWED_ORIGINS', '*');
    header('Access-Control-Allow-Origin: ' . $allowed);
    header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept-Language, If-Match, If-None-Match, Idempotency-Key');
    header('Access-Control-Expose-Headers: ETag, X-Request-Id, Retry-After');
}

function get_header_val($name)
{
    $target = strtolower($name);
    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strtolower($k) === $target) {
                return trim($v);
            }
        }
    }
    $server_key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    if (isset($_SERVER[$server_key])) {
        return trim($_SERVER[$server_key]);
    }
    if ($target === 'authorization' && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }
    return '';
}

function get_request_locale()
{
    $header = get_header_val('Accept-Language');
    if ($header !== '') {
        $code = strtolower(trim(explode(',', explode(';', $header)[0])[0]));
        if (in_array($code, get_enabled_locales(), true)) {
            return $code;
        }
    }
    return get_default_locale();
}

function get_json_input()
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return array();
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        json_error(400, 'invalid_json', 'Request body must be valid JSON.');
    }
    return $data;
}

function get_bearer_token()
{
    $auth = get_header_val('Authorization');
    if ($auth === '') {
        return '';
    }
    if (stripos($auth, 'Bearer ') === 0) {
        return trim(substr($auth, 7));
    }
    return '';
}

function get_if_match_version($required = true)
{
    $header = get_header_val('If-Match');
    if ($header === '') {
        if ($required) {
            json_error(428, 'version_required', 'If-Match header with quoted row version is required.');
        }
        return null;
    }
    $clean = trim($header, " \t\"");
    if (!ctype_digit($clean) || (int) $clean < 1) {
        json_error(400, 'invalid_if_match', 'If-Match must be a quoted positive integer row version.');
    }
    return (int) $clean;
}

function check_row_version($current_version, $expected_version)
{
    if ($expected_version !== null && (int) $current_version !== (int) $expected_version) {
        json_error(412, 'stale_version', 'Record was modified by another request. Please refresh and retry.');
    }
}

// ----------------------------------------------------------------------------
// JSON Responses
// ----------------------------------------------------------------------------

function json_response($status, $data, $etag_version = null, $cache_control = 'no-store')
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Request-Id: ' . get_request_id());
    header('Cache-Control: ' . $cache_control);
    if ($etag_version !== null) {
        header('ETag: "' . (int) $etag_version . '"');
    }
    if ($status === 204) {
        exit;
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error($status, $code, $message, $field_errors = array())
{
    $body = array(
        'code' => $code,
        'message' => $message,
        'request_id' => get_request_id(),
    );
    if (!empty($field_errors)) {
        $body['field_errors'] = $field_errors;
    }
    json_response($status, $body);
}

// ----------------------------------------------------------------------------
// Simple HS256 JWT (no external library needed)
// ----------------------------------------------------------------------------

function b64url_encode($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function b64url_decode($data)
{
    $rem = strlen($data) % 4;
    if ($rem > 0) {
        $data .= str_repeat('=', 4 - $rem);
    }
    $decoded = base64_decode(strtr($data, '-_', '+/'), true);
    return ($decoded === false) ? '' : $decoded;
}

function jwt_create($payload)
{
    $secret = env_val('JWT_SECRET', 'dev-secret-change-me');
    $header = b64url_encode(json_encode(array('typ' => 'JWT', 'alg' => 'HS256')));
    $body = b64url_encode(json_encode($payload, JSON_UNESCAPED_SLASHES));
    $sig = b64url_encode(hash_hmac('sha256', "$header.$body", $secret, true));
    return "$header.$body.$sig";
}

function jwt_verify($token)
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        json_error(401, 'unauthorized', 'Malformed access token.');
    }
    $secret = env_val('JWT_SECRET', 'dev-secret-change-me');
    $expected = b64url_encode(hash_hmac('sha256', $parts[0] . '.' . $parts[1], $secret, true));
    if (!hash_equals($expected, $parts[2])) {
        json_error(401, 'unauthorized', 'Invalid access token signature.');
    }
    $payload = json_decode(b64url_decode($parts[1]), true);
    if (!is_array($payload)) {
        json_error(401, 'unauthorized', 'Invalid access token payload.');
    }
    if (isset($payload['exp']) && time() >= (int) $payload['exp']) {
        json_error(401, 'token_expired', 'Access token has expired.');
    }
    return $payload;
}

// ----------------------------------------------------------------------------
// Validation Helpers
// ----------------------------------------------------------------------------

function str_len_u($str)
{
    return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
}

function req_str($input, $field, $max_len, &$errors, $min_len = 1)
{
    if (!isset($input[$field]) || !is_string($input[$field])) {
        $errors[$field] = 'This field is required.';
        return '';
    }
    $val = trim($input[$field]);
    $len = str_len_u($val);
    if ($len < $min_len) {
        $errors[$field] = ($min_len === 1) ? 'This field is required.' : "Must be at least $min_len characters.";
        return '';
    }
    if ($len > $max_len) {
        $errors[$field] = "Must be at most $max_len characters.";
        return '';
    }
    return $val;
}

function opt_str($input, $field, $max_len, &$errors)
{
    if (!array_key_exists($field, $input) || $input[$field] === null || $input[$field] === '') {
        return null;
    }
    if (!is_string($input[$field])) {
        $errors[$field] = 'Must be a string.';
        return null;
    }
    $val = trim($input[$field]);
    if ($val === '') {
        return null;
    }
    if (str_len_u($val) > $max_len) {
        $errors[$field] = "Must be at most $max_len characters.";
        return null;
    }
    return $val;
}

function req_enum($input, $field, $allowed, &$errors)
{
    if (!isset($input[$field]) || !is_string($input[$field]) || !in_array($input[$field], $allowed, true)) {
        $errors[$field] = 'Must be one of: ' . implode(', ', $allowed) . '.';
        return '';
    }
    return $input[$field];
}

function req_uuid($input, $field, &$errors)
{
    if (!isset($input[$field]) || !is_valid_uuid($input[$field])) {
        $errors[$field] = 'Must be a valid UUID.';
        return '';
    }
    return strtolower($input[$field]);
}

function opt_uuid($input, $field, &$errors)
{
    if (!array_key_exists($field, $input) || $input[$field] === null || $input[$field] === '') {
        return null;
    }
    if (!is_valid_uuid($input[$field])) {
        $errors[$field] = 'Must be a valid UUID.';
        return null;
    }
    return strtolower($input[$field]);
}

function make_slug($text)
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
    return trim((string) $slug, '_');
}

function reject_unknown_fields($input, $allowed)
{
    $unknown = array();
    foreach (array_keys($input) as $key) {
        if (!in_array($key, $allowed, true)) {
            $unknown[$key] = 'Unknown field is not allowed.';
        }
    }
    if (!empty($unknown)) {
        json_error(422, 'invalid_field', 'Request contains unknown fields.', $unknown);
    }
}

// ----------------------------------------------------------------------------
// Cursor Pagination (keyset: created_at DESC, id DESC)
// ----------------------------------------------------------------------------

function get_limit_param()
{
    $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 25;
    if ($limit < 1) {
        $limit = 25;
    }
    if ($limit > 100) {
        $limit = 100;
    }
    return $limit;
}

function decode_cursor($scope_hash)
{
    if (!isset($_GET['cursor']) || trim($_GET['cursor']) === '') {
        return null;
    }
    $decoded = json_decode(b64url_decode(trim($_GET['cursor'])), true);
    if (!is_array($decoded) || !isset($decoded['c'], $decoded['i'], $decoded['s'])) {
        json_error(422, 'invalid_cursor', 'Invalid pagination cursor.');
    }
    if (!hash_equals($scope_hash, $decoded['s'])) {
        json_error(422, 'invalid_cursor', 'Cursor does not match the current filter or scope.');
    }
    return array('created_at' => $decoded['c'], 'id' => $decoded['i']);
}

function encode_cursor($created_at, $id, $scope_hash)
{
    return b64url_encode(json_encode(array('c' => $created_at, 'i' => $id, 's' => $scope_hash)));
}

// ----------------------------------------------------------------------------
// Audit Log, Outbox & Idempotency
// ----------------------------------------------------------------------------

function write_audit($pdo, $workspace_id, $actor_user_id, $action, $resource_type, $resource_id, $outcome, $detail = array())
{
    $stmt = $pdo->prepare(
        "INSERT INTO audit_events (id, workspace_id, actor_user_id, action, resource_type, resource_id, outcome, correlation_id, detail)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute(array(
        generate_uuid(),
        $workspace_id,
        $actor_user_id,
        $action,
        $resource_type,
        $resource_id,
        $outcome,
        get_request_id(),
        json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ));
}

function write_outbox($pdo, $workspace_id, $event_type, $aggregate_type, $aggregate_id, $dedupe_key, $payload = array())
{
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO outbox_events (id, workspace_id, event_type, aggregate_type, aggregate_id, dedupe_key, payload)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute(array(
        generate_uuid(),
        $workspace_id,
        $event_type,
        $aggregate_type,
        $aggregate_id,
        $dedupe_key,
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ));
}

function check_idempotency($pdo, $workspace_id, $actor_key, $operation_id, $input)
{
    $client_key = get_header_val('Idempotency-Key');
    if ($client_key === '') {
        return null;
    }
    if (strlen($client_key) > 128) {
        json_error(422, 'invalid_field', 'Idempotency-Key must be at most 128 characters.');
    }
    $digest = hash('sha256', json_encode($input, JSON_UNESCAPED_SLASHES));
    $stmt = $pdo->prepare(
        "SELECT request_digest, response_status, response_body
         FROM idempotency_records
         WHERE workspace_id = ? AND actor_key = ? AND operation_id = ? AND client_key = ? AND expires_at > UTC_TIMESTAMP()"
    );
    $stmt->execute(array($workspace_id, $actor_key, $operation_id, $client_key));
    $row = $stmt->fetch();
    if ($row) {
        if (!hash_equals($row['request_digest'], $digest)) {
            json_error(409, 'idempotency_conflict', 'Idempotency-Key was already used with a different request payload.');
        }
        $body = json_decode($row['response_body'], true);
        json_response((int) $row['response_status'], is_array($body) ? $body : array());
    }
    return array('key' => $client_key, 'digest' => $digest);
}

function save_idempotency($pdo, $workspace_id, $actor_key, $operation_id, $idem, $result_ref, $status, $body)
{
    if ($idem === null) {
        return;
    }
    $expires = gmdate('Y-m-d H:i:s', time() + 86400);
    $stmt = $pdo->prepare(
        "INSERT INTO idempotency_records
         (id, workspace_id, actor_key, operation_id, client_key, request_digest, result_reference, response_status, response_body, expires_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute(array(
        generate_uuid(),
        $workspace_id,
        $actor_key,
        $operation_id,
        $idem['key'],
        $idem['digest'],
        $result_ref,
        (int) $status,
        json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $expires,
    ));
}

function generate_ref($prefix)
{
    return strtoupper($prefix) . '-' . gmdate('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}
