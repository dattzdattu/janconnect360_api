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
require_once __DIR__ . '/routes/visits.php';
require_once __DIR__ . '/routes/tasks.php';
require_once __DIR__ . '/routes/households.php';
require_once __DIR__ . '/routes/appointments.php';
require_once __DIR__ . '/routes/welfare.php';
require_once __DIR__ . '/routes/blood.php';
require_once __DIR__ . '/routes/jobs.php';
require_once __DIR__ . '/routes/projects.php';
require_once __DIR__ . '/routes/programmes.php';
require_once __DIR__ . '/routes/notices.php';
require_once __DIR__ . '/routes/communications.php';
require_once __DIR__ . '/routes/reports.php';
require_once __DIR__ . '/routes/files.php';
require_once __DIR__ . '/routes/office_extras.php';
require_once __DIR__ . '/routes/platform_extras.php';
require_once __DIR__ . '/routes/imports.php';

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
if (match_route('GET', '/v1/auth/workspaces', $method, $path, $m)) { handle_auth_workspaces(); }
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
if (match_route('GET', '/v1/polling-parts/([^/]+)', $method, $path, $m)) { handle_get_polling_part($m[1]); }
if (match_route('PATCH', '/v1/polling-parts/([^/]+)', $method, $path, $m)) { handle_update_polling_part($m[1]); }

// Residents & Consents
if (match_route('GET', '/v1/residents', $method, $path, $m)) { handle_list_residents(); }
if (match_route('POST', '/v1/residents', $method, $path, $m)) { handle_create_resident(); }
if (match_route('GET', '/v1/residents/([^/]+)', $method, $path, $m)) { handle_get_resident($m[1]); }
if (match_route('PATCH', '/v1/residents/([^/]+)', $method, $path, $m)) { handle_update_resident($m[1]); }
if (match_route('GET', '/v1/residents/([^/]+)/consents', $method, $path, $m)) { handle_list_resident_consents($m[1]); }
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
if (match_route('POST', '/v1/public/resolve-epic', $method, $path, $m)) { handle_public_resolve_epic(); }
if (match_route('GET', '/v1/public/([^/]+)/home', $method, $path, $m)) { handle_public_home($m[1]); }
if (match_route('GET', '/v1/public/([^/]+)/forms/cases/options', $method, $path, $m)) { handle_public_case_options($m[1]); }
if (match_route('GET', '/v1/public/([^/]+)/cases', $method, $path, $m)) { json_error(405, 'method_not_allowed', 'Use POST to submit a public request.'); }
if (match_route('GET', '/v1/public/([^/]+)/content/([a-z-]+)', $method, $path, $m)) { handle_public_content_list($m[1], $m[2]); }
if (match_route('GET', '/v1/public/([^/]+)/projects/([^/]+)', $method, $path, $m)) { handle_public_get_project($m[1], $m[2]); }
if (match_route('POST', '/v1/public/([^/]+)/cases', $method, $path, $m)) { handle_public_create_case($m[1]); }
if (match_route('POST', '/v1/public/([^/]+)/case-tracking', $method, $path, $m)) { handle_public_track_case($m[1]); }
if (match_route('POST', '/v1/public/([^/]+)/files', $method, $path, $m)) { handle_public_upload_file($m[1]); }
if (match_route('POST', '/v1/public/([^/]+)/jobs/([^/]+)/apply', $method, $path, $m)) { handle_public_apply_job($m[1], $m[2]); }

// Audit Events
if (match_route('GET', '/v1/audit-events', $method, $path, $m)) { handle_list_audit_events(); }

// Sprint 2: Field Visits
if (match_route('GET', '/v1/visits', $method, $path, $m)) { handle_list_visits(); }
if (match_route('POST', '/v1/visits', $method, $path, $m)) { handle_create_visit(); }
if (match_route('POST', '/v1/visits/([^/]+)/transition', $method, $path, $m)) { handle_transition_visit($m[1]); }
if (match_route('GET', '/v1/visits/([^/]+)', $method, $path, $m)) { handle_get_visit($m[1]); }
if (match_route('PATCH', '/v1/visits/([^/]+)', $method, $path, $m)) { handle_update_visit($m[1]); }

// Sprint 2: Team Tasks
if (match_route('GET', '/v1/tasks', $method, $path, $m)) { handle_list_tasks(); }
if (match_route('POST', '/v1/tasks', $method, $path, $m)) { handle_create_task(); }
if (match_route('POST', '/v1/tasks/([^/]+)/transition', $method, $path, $m)) { handle_transition_task($m[1]); }
if (match_route('GET', '/v1/tasks/([^/]+)', $method, $path, $m)) { handle_get_task($m[1]); }
if (match_route('PATCH', '/v1/tasks/([^/]+)', $method, $path, $m)) { handle_update_task($m[1]); }

// Sprint 2: Households, Reviews & Family Connections
if (match_route('GET', '/v1/households', $method, $path, $m)) { handle_list_households(); }
if (match_route('POST', '/v1/households', $method, $path, $m)) { handle_create_household(); }
if (match_route('POST', '/v1/households/([^/]+)/membership-proposals', $method, $path, $m)) { handle_create_membership_proposal($m[1]); }
if (match_route('POST', '/v1/households/([^/]+)/family-connections', $method, $path, $m)) { handle_create_family_connection($m[1]); }
if (match_route('GET', '/v1/households/([^/]+)', $method, $path, $m)) { handle_get_household($m[1]); }
if (match_route('PATCH', '/v1/households/([^/]+)', $method, $path, $m)) { handle_update_household($m[1]); }

if (match_route('GET', '/v1/household-reviews', $method, $path, $m)) { handle_list_household_reviews(); }
if (match_route('POST', '/v1/household-reviews/([^/]+)/decision', $method, $path, $m)) { handle_decide_household_review($m[1]); }
if (match_route('GET', '/v1/family-connections', $method, $path, $m)) { handle_list_family_connections(); }

// Sprint 2: Appointments & Janata Darbar
if (match_route('GET', '/v1/appointments', $method, $path, $m)) { handle_list_appointments(); }
if (match_route('POST', '/v1/appointments', $method, $path, $m)) { handle_create_appointment(); }
if (match_route('POST', '/v1/appointments/([^/]+)/transition', $method, $path, $m)) { handle_transition_appointment($m[1]); }
if (match_route('GET', '/v1/appointments/([^/]+)', $method, $path, $m)) { handle_get_appointment($m[1]); }
if (match_route('PATCH', '/v1/appointments/([^/]+)', $method, $path, $m)) { handle_update_appointment($m[1]); }

// Sprint 3: Welfare Schemes & Individual Assistance
if (match_route('GET', '/v1/schemes', $method, $path, $m)) { handle_list_schemes(); }
if (match_route('POST', '/v1/schemes', $method, $path, $m)) { handle_create_scheme(); }
if (match_route('GET', '/v1/schemes/([^/]+)', $method, $path, $m)) { handle_get_scheme($m[1]); }
if (match_route('PATCH', '/v1/schemes/([^/]+)', $method, $path, $m)) { handle_update_scheme($m[1]); }

if (match_route('GET', '/v1/assistance', $method, $path, $m)) { handle_list_assistance(); }
if (match_route('POST', '/v1/assistance', $method, $path, $m)) { handle_create_assistance(); }
if (match_route('POST', '/v1/assistance/([^/]+)/transition', $method, $path, $m)) { handle_transition_assistance($m[1]); }
if (match_route('GET', '/v1/assistance/([^/]+)', $method, $path, $m)) { handle_get_assistance($m[1]); }
if (match_route('PATCH', '/v1/assistance/([^/]+)', $method, $path, $m)) { handle_update_assistance($m[1]); }

// Sprint 3: Blood Donor Registry & Coordination Requests
if (match_route('PUT', '/v1/me/donor-registration', $method, $path, $m)) { handle_put_my_donor_registration(); }
if (match_route('GET', '/v1/donors', $method, $path, $m)) { handle_list_donors(); }
if (match_route('GET', '/v1/blood-requests', $method, $path, $m)) { handle_list_blood_requests(); }
if (match_route('POST', '/v1/blood-requests', $method, $path, $m)) { handle_create_blood_request(); }
if (match_route('POST', '/v1/blood-requests/([^/]+)/transition', $method, $path, $m)) { handle_transition_blood_request($m[1]); }

// Sprint 3: Jobs, Applications & Work Profiles
if (match_route('GET', '/v1/jobs', $method, $path, $m)) { handle_list_jobs(); }
if (match_route('POST', '/v1/jobs', $method, $path, $m)) { handle_create_job(); }
if (match_route('POST', '/v1/jobs/([^/]+)/publication', $method, $path, $m)) { handle_publish_job($m[1]); }
if (match_route('POST', '/v1/jobs/([^/]+)/applications', $method, $path, $m)) { handle_apply_job($m[1]); }
if (match_route('GET', '/v1/jobs/([^/]+)', $method, $path, $m)) { handle_get_job($m[1]); }
if (match_route('PATCH', '/v1/jobs/([^/]+)', $method, $path, $m)) { handle_update_job($m[1]); }

if (match_route('GET', '/v1/job-applications', $method, $path, $m)) { handle_list_job_applications(); }
if (match_route('GET', '/v1/job-applications/([^/]+)', $method, $path, $m)) { handle_get_job_application($m[1]); }
if (match_route('POST', '/v1/job-applications/([^/]+)/transition', $method, $path, $m)) { handle_transition_job_application($m[1]); }

if (match_route('GET', '/v1/me/work-profile', $method, $path, $m)) { handle_get_my_work_profile(); }
if (match_route('PUT', '/v1/me/work-profile', $method, $path, $m)) { handle_put_my_work_profile(); }
if (match_route('GET', '/v1/work-profiles', $method, $path, $m)) { handle_list_work_profiles(); }

// Sprint 4: Development Works, Progress & 5/50-Year Plans
if (match_route('GET', '/v1/projects', $method, $path, $m)) { handle_list_projects(); }
if (match_route('POST', '/v1/projects', $method, $path, $m)) { handle_create_project(); }
if (match_route('POST', '/v1/projects/([^/]+)/publication', $method, $path, $m)) { handle_publish_project($m[1]); }
if (match_route('GET', '/v1/projects/([^/]+)/progress', $method, $path, $m)) { handle_list_project_progress($m[1]); }
if (match_route('POST', '/v1/projects/([^/]+)/progress', $method, $path, $m)) { handle_create_project_progress($m[1]); }
if (match_route('GET', '/v1/projects/([^/]+)', $method, $path, $m)) { handle_get_project($m[1]); }
if (match_route('PATCH', '/v1/projects/([^/]+)', $method, $path, $m)) { handle_update_project($m[1]); }

if (match_route('GET', '/v1/development-plans', $method, $path, $m)) { handle_list_development_plans(); }
if (match_route('POST', '/v1/development-plans', $method, $path, $m)) { handle_create_development_plan(); }

// Sprint 4: Community Programmes & Attendance
if (match_route('GET', '/v1/programmes', $method, $path, $m)) { handle_list_programmes(); }
if (match_route('POST', '/v1/programmes', $method, $path, $m)) { handle_create_programme(); }
if (match_route('POST', '/v1/programmes/([^/]+)/transition', $method, $path, $m)) { handle_transition_programme($m[1]); }
if (match_route('POST', '/v1/programmes/([^/]+)/registration', $method, $path, $m)) { handle_register_programme($m[1]); }
if (match_route('GET', '/v1/programmes/([^/]+)', $method, $path, $m)) { handle_get_programme($m[1]); }
if (match_route('POST', '/v1/programme-participants/([^/]+)/attendance', $method, $path, $m)) { handle_mark_programme_attendance($m[1]); }

// Sprint 4: Notices, Translations & Citizen Inbox
if (match_route('GET', '/v1/notices', $method, $path, $m)) { handle_list_notices(); }
if (match_route('POST', '/v1/notices', $method, $path, $m)) { handle_create_notice(); }
if (match_route('PUT', '/v1/notices/([^/]+)/translations', $method, $path, $m)) { handle_upsert_notice_translation($m[1]); }
if (match_route('POST', '/v1/notices/([^/]+)/publication', $method, $path, $m)) { handle_publish_notice($m[1]); }
if (match_route('GET', '/v1/me/notifications', $method, $path, $m)) { handle_get_my_notifications(); }
if (match_route('POST', '/v1/me/notifications/read', $method, $path, $m)) { handle_mark_notifications_read(); }

// Sprint 4: Campaigns & Delivery Simulator
if (match_route('GET', '/v1/campaigns', $method, $path, $m)) { handle_list_campaigns(); }
if (match_route('POST', '/v1/campaigns', $method, $path, $m)) { handle_create_campaign(); }
if (match_route('POST', '/v1/campaigns/([^/]+)/preview', $method, $path, $m)) { handle_preview_campaign($m[1]); }
if (match_route('POST', '/v1/delivery-simulations', $method, $path, $m)) { handle_run_delivery_simulation(); }
if (match_route('GET', '/v1/delivery-attempts', $method, $path, $m)) { handle_list_delivery_attempts(); }

// Sprint 4: Dashboards & Reports
if (match_route('GET', '/v1/reports/exports', $method, $path, $m)) { handle_list_report_exports(); }
if (match_route('POST', '/v1/reports/exports', $method, $path, $m)) { handle_create_report_export(); }
if (match_route('GET', '/v1/dashboard/([a-z]+)', $method, $path, $m)) { handle_get_dashboard($m[1]); }
if (match_route('GET', '/v1/reports/([a-z-]+)', $method, $path, $m)) { handle_get_report($m[1]); }

// Sprint 5: Files
if (match_route('POST', '/v1/files', $method, $path, $m)) { handle_create_file(); }
if (match_route('POST', '/v1/files/([^/]+)/complete', $method, $path, $m)) { handle_complete_file($m[1]); }
if (match_route('GET', '/v1/files/([^/]+)/download', $method, $path, $m)) { handle_download_file($m[1]); }
if (match_route('GET', '/v1/files/([^/]+)', $method, $path, $m)) { handle_get_file($m[1]); }

// Sprint 5: Correspondence, Team Units, Directory, Recaps, Population, Identity Review & Assistant
if (match_route('GET', '/v1/correspondence', $method, $path, $m)) { handle_list_correspondence(); }
if (match_route('POST', '/v1/correspondence', $method, $path, $m)) { handle_create_correspondence(); }
if (match_route('GET', '/v1/team-units', $method, $path, $m)) { handle_list_team_units(); }
if (match_route('POST', '/v1/team-units', $method, $path, $m)) { handle_create_team_unit(); }
if (match_route('GET', '/v1/directory', $method, $path, $m)) { handle_list_directory(); }
if (match_route('POST', '/v1/directory', $method, $path, $m)) { handle_create_directory(); }
if (match_route('GET', '/v1/programme-recaps', $method, $path, $m)) { handle_list_programme_recaps(); }
if (match_route('POST', '/v1/programme-recaps', $method, $path, $m)) { handle_create_programme_recap(); }
if (match_route('GET', '/v1/population', $method, $path, $m)) { handle_get_population(); }
if (match_route('GET', '/v1/wards/([^/]+)/population', $method, $path, $m)) { handle_get_ward_population($m[1]); }
if (match_route('POST', '/v1/residents/([^/]+)/identity-review', $method, $path, $m)) { handle_resident_identity_review($m[1]); }
if (match_route('GET', '/v1/assistant-drafts', $method, $path, $m)) { handle_list_assistant_drafts(); }
if (match_route('POST', '/v1/assistant-drafts/generate', $method, $path, $m)) { handle_generate_assistant_draft(); }
if (match_route('POST', '/v1/assistant-drafts/([^/]+)/review', $method, $path, $m)) { handle_review_assistant_draft($m[1]); }

// Sprint 5: Platform FAQs, 4-Step Setup Wizard & User Invites
if (match_route('GET', '/v1/faqs', $method, $path, $m)) { handle_list_public_faqs(); }
if (match_route('GET', '/v1/platform/faqs', $method, $path, $m)) { handle_list_platform_faqs(); }
if (match_route('POST', '/v1/platform/faqs', $method, $path, $m)) { handle_create_platform_faq(); }
if (match_route('POST', '/v1/platform/faqs/([^/]+)/publication', $method, $path, $m)) { handle_publish_platform_faq($m[1]); }
if (match_route('GET', '/v1/platform/workspace-setups', $method, $path, $m)) { handle_list_workspace_setups(); }
if (match_route('POST', '/v1/platform/workspace-setups', $method, $path, $m)) { handle_create_workspace_setup(); }
if (match_route('PATCH', '/v1/platform/workspace-setups/([^/]+)', $method, $path, $m)) { handle_update_workspace_setup($m[1]); }
if (match_route('POST', '/v1/user-invites', $method, $path, $m)) { handle_create_user_invite(); }
if (match_route('POST', '/v1/user-invites/accept', $method, $path, $m)) { handle_accept_user_invite(); }

// Sprint 5: Data Feeds, Import Batches & Webhooks
if (match_route('POST', '/v1/imports/electoral-roll', $method, $path, $m)) { handle_import_electoral_roll(); }
if (match_route('GET', '/v1/source-connectors', $method, $path, $m)) { handle_list_source_connectors(); }
if (match_route('POST', '/v1/source-connectors', $method, $path, $m)) { handle_create_source_connector(); }
if (match_route('GET', '/v1/import-batches', $method, $path, $m)) { handle_list_import_batches(); }
if (match_route('POST', '/v1/import-batches', $method, $path, $m)) { handle_create_import_batch(); }
if (match_route('GET', '/v1/import-batches/([^/]+)/rows', $method, $path, $m)) { handle_list_import_rows($m[1]); }
if (match_route('POST', '/v1/import-batches/([^/]+)/decision', $method, $path, $m)) { handle_decide_import_batch($m[1]); }
if (match_route('POST', '/v1/import-batches/([^/]+)/apply', $method, $path, $m)) { handle_apply_import_batch($m[1]); }
if (match_route('POST', '/v1/webhooks/([a-z0-9_-]+)', $method, $path, $m)) { handle_webhook_receive($m[1]); }

// /v1/me/* citizen shortcut aliases
if (match_route('GET', '/v1/me/requests', $method, $path, $m)) { handle_list_cases(); }
if (match_route('GET', '/v1/me/appointments', $method, $path, $m)) { handle_list_appointments(); }
if (match_route('GET', '/v1/me/household', $method, $path, $m)) { handle_list_family_connections(); }
if (match_route('GET', '/v1/me/job-applications', $method, $path, $m)) { handle_list_job_applications(); }

json_error(404, 'not_found', "Route not found: $method $path");
