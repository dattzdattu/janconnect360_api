<?php
// ============================================================================
// InfiJanConnect360 — Core PHP REST API Front Controller (/api/v1/...)
// Pure procedural Core PHP (no framework, no OOP)
// ============================================================================

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/helpers.php';
require_once __DIR__ . '/helpers/auth.php';

require_once __DIR__ . '/routes/auth.php';
require_once __DIR__ . '/routes/workspaces.php';
require_once __DIR__ . '/routes/users.php';
require_once __DIR__ . '/routes/masters.php';
require_once __DIR__ . '/routes/geography.php';
require_once __DIR__ . '/routes/residents.php';
require_once __DIR__ . '/routes/cases.php';
require_once __DIR__ . '/routes/public.php';
require_once __DIR__ . '/routes/audit.php';

// Global CORS & preflight handling
send_cors_headers();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Clean JSON error handling for unexpected exceptions
set_exception_handler(function ($e) {
    $debug = strtolower(env_val('APP_DEBUG', 'false')) === 'true';
    $msg = $debug ? $e->getMessage() : 'An unexpected server error occurred.';
    json_error(500, 'server_error', $msg);
});

// Normalize request path so both XAMPP (/janConnect360/api/v1/...) and php -S (/v1/...) work
$uri_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$pos = strpos($uri_path, '/v1/');
if ($pos !== false) {
    $path = substr($uri_path, $pos); // e.g. /v1/cases
} elseif (substr($uri_path, -3) === '/v1') {
    $path = '/v1';
} else {
    $path = $uri_path;
}
$path = rtrim($path, '/');
if ($path === '') {
    $path = '/';
}

// Simple regex route matcher helper
function match_route($expected_method, $pattern, $method, $path, &$matches)
{
    if ($method !== $expected_method) {
        return false;
    }
    $regex = '#^' . $pattern . '$#';
    return (bool) preg_match($regex, $path, $matches);
}

$m = array();

// Health check
if (match_route('GET', '/v1/health', $method, $path, $m)) {
    $db_ok = false;
    try {
        get_db()->query('SELECT 1');
        $db_ok = true;
    } catch (Throwable $e) {
        $db_ok = false;
    }
    json_response($db_ok ? 200 : 503, array(
        'status' => $db_ok ? 'ok' : 'degraded',
        'service' => 'InfiJanConnect360 Core PHP API',
        'version' => '1.0.0',
        'database' => $db_ok ? 'connected' : 'unavailable',
        'time_utc' => gmdate('Y-m-d\TH:i:s\Z'),
    ));
}

// Auth & Session
if (match_route('POST', '/v1/auth/login', $method, $path, $m)) { handle_auth_login(); }
if (match_route('GET', '/v1/session', $method, $path, $m)) { handle_get_session(); }
if (match_route('POST', '/v1/session/workspace', $method, $path, $m)) { handle_switch_workspace(); }
if (match_route('POST', '/v1/session/sign-out', $method, $path, $m)) { handle_sign_out(); }
if (match_route('GET', '/v1/options/([a-z_]+)', $method, $path, $m)) { handle_get_options($m[1]); }

// Platform Workspaces
if (match_route('GET', '/v1/platform/workspaces', $method, $path, $m)) { handle_list_workspaces(); }
if (match_route('POST', '/v1/platform/workspaces', $method, $path, $m)) { handle_create_workspace(); }
if (match_route('GET', '/v1/platform/workspaces/([^/]+)', $method, $path, $m)) { handle_get_workspace($m[1]); }
if (match_route('POST', '/v1/platform/workspaces/([^/]+)/transition', $method, $path, $m)) { handle_transition_workspace($m[1]); }

// Users & Role Grants
if (match_route('GET', '/v1/users', $method, $path, $m)) { handle_list_users(); }
if (match_route('POST', '/v1/users', $method, $path, $m)) { handle_create_user(); }
if (match_route('GET', '/v1/users/([^/]+)', $method, $path, $m)) { handle_get_user($m[1]); }
if (match_route('POST', '/v1/users/([^/]+)/status', $method, $path, $m)) { handle_update_user_status($m[1]); }

if (match_route('GET', '/v1/role-grants', $method, $path, $m)) { handle_list_role_grants(); }
if (match_route('POST', '/v1/role-grants', $method, $path, $m)) { handle_create_role_grant(); }
if (match_route('POST', '/v1/role-grants/([^/]+)/decision', $method, $path, $m)) { handle_decide_role_grant($m[1]); }

// Masters & Labels
if (match_route('GET', '/v1/masters', $method, $path, $m)) { handle_list_masters(); }
if (match_route('POST', '/v1/masters', $method, $path, $m)) { handle_create_master(); }
if (match_route('GET', '/v1/masters/([^/]+)', $method, $path, $m)) { handle_get_master($m[1]); }
if (match_route('PATCH', '/v1/masters/([^/]+)', $method, $path, $m)) { handle_update_master($m[1]); }
if (match_route('GET', '/v1/master-labels', $method, $path, $m)) { handle_list_master_labels(); }
if (match_route('POST', '/v1/master-labels', $method, $path, $m)) { handle_create_master_label(); }

// Geography, Wards & Polling Parts
if (match_route('GET', '/v1/geography', $method, $path, $m)) { handle_list_geography(); }
if (match_route('POST', '/v1/geography', $method, $path, $m)) { handle_create_geography(); }
if (match_route('GET', '/v1/wards', $method, $path, $m)) { handle_list_wards(); }
if (match_route('POST', '/v1/wards', $method, $path, $m)) { handle_create_ward(); }
if (match_route('GET', '/v1/wards/([^/]+)', $method, $path, $m)) { handle_get_ward($m[1]); }
if (match_route('GET', '/v1/polling-parts', $method, $path, $m)) { handle_list_polling_parts(); }
if (match_route('POST', '/v1/polling-parts', $method, $path, $m)) { handle_create_polling_part(); }

// Residents & Consents
if (match_route('GET', '/v1/residents', $method, $path, $m)) { handle_list_residents(); }
if (match_route('POST', '/v1/residents', $method, $path, $m)) { handle_create_resident(); }
if (match_route('GET', '/v1/residents/([^/]+)', $method, $path, $m)) { handle_get_resident($m[1]); }
if (match_route('PATCH', '/v1/residents/([^/]+)', $method, $path, $m)) { handle_update_resident($m[1]); }
if (match_route('POST', '/v1/residents/([^/]+)/consents', $method, $path, $m)) { handle_create_resident_consent($m[1]); }

// Cases / Requests (put /bulk-assign before /{id})
if (match_route('POST', '/v1/cases/bulk-assign', $method, $path, $m)) { handle_bulk_assign_cases(); }
if (match_route('GET', '/v1/cases', $method, $path, $m)) { handle_list_cases(); }
if (match_route('POST', '/v1/cases', $method, $path, $m)) { handle_create_case(); }
if (match_route('GET', '/v1/cases/([^/]+)/timeline', $method, $path, $m)) { handle_get_case_timeline($m[1]); }
if (match_route('POST', '/v1/cases/([^/]+)/transition', $method, $path, $m)) { handle_transition_case($m[1]); }
if (match_route('POST', '/v1/cases/([^/]+)/feedback', $method, $path, $m)) { handle_case_feedback($m[1]); }
if (match_route('GET', '/v1/cases/([^/]+)', $method, $path, $m)) { handle_get_case($m[1]); }
if (match_route('PATCH', '/v1/cases/([^/]+)', $method, $path, $m)) { handle_update_case($m[1]); }

// Public Website Intake & Tracking (no login required)
if (match_route('GET', '/v1/public/([^/]+)/home', $method, $path, $m)) { handle_public_home($m[1]); }
if (match_route('GET', '/v1/public/([^/]+)/forms/cases/options', $method, $path, $m)) { handle_public_case_options($m[1]); }
if (match_route('POST', '/v1/public/([^/]+)/cases', $method, $path, $m)) { handle_public_create_case($m[1]); }
if (match_route('POST', '/v1/public/([^/]+)/case-tracking', $method, $path, $m)) { handle_public_track_case($m[1]); }

// Audit Events
if (match_route('GET', '/v1/audit-events', $method, $path, $m)) { handle_list_audit_events(); }

json_error(404, 'not_found', "Route not found: $method $path");
