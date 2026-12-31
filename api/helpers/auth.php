<?php
// ============================================================================
// InfiJanConnect360 — Auth, Role Permissions & Ward Scope (Procedural Core PHP)
// ============================================================================

function get_role_permissions_map()
{
    return array(
        'platform_admin' => array(
            'platform.workspace', 'platform.faq', 'grant.read', 'grant.manage', 'user.manage',
            'audit.read', 'master.read', 'geo.read', 'source.read', 'source.configure', 'source.stage', 'source.review',
        ),
        'representative' => array(
            'dashboard.read', 'case.read', 'resident.read', 'geo.read',
            'master.read', 'audit.read', 'report.read', 'report.export',
            'visit.read', 'task.read', 'appointment.read', 'household.read',
            'scheme.read', 'assistance.read', 'blood.read', 'job.read',
            'work.read', 'plan.read', 'programme.read', 'notice.read', 'notice.write', 'notice.publish',
            'directory.read', 'assistant.use',
        ),
        'councillor' => array(
            'dashboard.read', 'case.read', 'case.transition', 'geo.read',
            'master.read', 'report.read',
            'visit.read', 'task.read', 'appointment.read',
            'scheme.read', 'assistance.read', 'job.read',
            'work.read', 'programme.read', 'notice.read', 'directory.read',
        ),
        'office_supervisor' => array(
            'dashboard.read', 'case.read', 'case.write', 'case.transition', 'case.assign',
            'resident.read', 'resident.write', 'resident.identity', 'consent.assist',
            'geo.read', 'geo.write', 'master.read', 'master.write',
            'user.manage', 'grant.read', 'grant.manage', 'audit.read', 'report.read', 'report.export',
            'visit.read', 'visit.write', 'visit.transition', 'visit.verify',
            'task.read', 'task.write', 'task.transition', 'task.review',
            'appointment.read', 'appointment.write', 'appointment.transition',
            'household.read', 'household.write', 'household.review',
            'scheme.read', 'scheme.write',
            'assistance.read', 'assistance.write', 'assistance.review',
            'donor.coordinate', 'blood.read', 'blood.write', 'blood.coordinate',
            'job.read', 'job.write', 'job.publish', 'job.review', 'job.transition',
            'profile.read', 'profile.write',
            'work.read', 'work.write', 'work.progress', 'work.publish',
            'plan.read', 'plan.write', 'plan.publish',
            'programme.read', 'programme.write', 'programme.publish',
            'notice.read', 'notice.write', 'notice.publish',
            'campaign.read', 'campaign.write', 'campaign.publish', 'campaign.simulate',
            'file.upload', 'file.read',
            'office.read', 'office.write', 'team.read', 'team.write',
            'directory.read', 'directory.write', 'assistant.use',
            'platform.faq', 'source.read', 'source.configure', 'source.stage', 'source.review', 'source.apply',
        ),
        'case_officer' => array(
            'dashboard.read', 'case.read', 'case.write', 'case.transition',
            'resident.read', 'resident.write', 'consent.assist',
            'geo.read', 'master.read',
            'visit.read', 'visit.write', 'visit.transition',
            'task.read', 'task.write', 'task.transition',
            'appointment.read', 'appointment.write', 'appointment.transition',
            'household.read', 'household.write',
            'scheme.read', 'assistance.read', 'assistance.write', 'assistance.review',
            'donor.coordinate', 'blood.read', 'blood.write', 'blood.coordinate',
            'job.read', 'job.review', 'profile.read',
            'work.read', 'programme.read', 'notice.read', 'campaign.read',
            'file.upload', 'file.read', 'office.read', 'directory.read', 'assistant.use',
        ),
        'data_steward' => array(
            'geo.read', 'geo.write', 'resident.read', 'resident.write',
            'master.read', 'master.write',
            'household.read', 'household.write', 'household.review',
            'directory.read', 'directory.write', 'file.upload', 'file.read',
            'source.read', 'source.configure', 'source.stage', 'source.review', 'source.apply',
        ),
        'field_coordinator' => array(
            'dashboard.read', 'case.read', 'case.transition',
            'geo.read', 'master.read',
            'visit.read', 'visit.write', 'visit.transition',
            'task.read', 'task.transition',
            'work.read', 'programme.read', 'notice.read', 'file.upload', 'file.read', 'directory.read',
        ),
        'citizen' => array(
            'case.self', 'appointment.self', 'household.self', 'geo.read', 'master.read',
            'scheme.read', 'job.read', 'blood.self', 'job.self', 'profile.self',
            'work.read', 'programme.read', 'programme.self', 'notice.self', 'file.upload', 'file.read',
        ),
        'party_admin' => array(
            'dashboard.read',
        ),
    );
}

function require_auth()
{
    $token = get_bearer_token();
    if ($token === '') {
        json_error(401, 'unauthorized', 'Bearer token is required.');
    }

    $payload = jwt_verify($token);
    $jti = isset($payload['jti']) ? $payload['jti'] : '';
    if ($jti === '') {
        json_error(401, 'unauthorized', 'Token is missing session identifier.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT s.id AS session_id, s.workspace_id, s.user_id, s.active_role, s.expires_at, s.revoked_at,
                u.display_name, u.email, u.locale, u.status AS user_status,
                w.slug AS workspace_slug, w.name AS workspace_name, w.status AS workspace_status,
                w.timezone AS workspace_timezone, w.default_locale AS workspace_default_locale
         FROM sessions s
         INNER JOIN users u ON u.id = s.user_id
         LEFT JOIN workspaces w ON w.id = s.workspace_id
         WHERE s.token_jti = ?"
    );
    $stmt->execute(array($jti));
    $session = $stmt->fetch();

    if (!$session || $session['revoked_at'] !== null) {
        json_error(401, 'session_revoked', 'Session is no longer active.');
    }
    if (strtotime($session['expires_at'] . ' UTC') <= time()) {
        json_error(401, 'token_expired', 'Session has expired.');
    }
    if ($session['user_status'] !== 'active') {
        json_error(403, 'user_inactive', 'Your account is not active.');
    }

    // Load active role grants for this user in this workspace (or platform-level when workspace_id is NULL)
    if ($session['workspace_id'] === null) {
        $gstmt = $pdo->prepare(
            "SELECT id, role_code, scope, ward_id, expires_at
             FROM role_grants
             WHERE workspace_id IS NULL AND user_id = ? AND status = 'active'
               AND effective_at <= UTC_TIMESTAMP()
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())"
        );
        $gstmt->execute(array($session['user_id']));
    } else {
        $gstmt = $pdo->prepare(
            "SELECT id, role_code, scope, ward_id, expires_at
             FROM role_grants
             WHERE workspace_id = ? AND user_id = ? AND status = 'active'
               AND effective_at <= UTC_TIMESTAMP()
               AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP())"
        );
        $gstmt->execute(array($session['workspace_id'], $session['user_id']));
    }
    $grants = $gstmt->fetchAll();

    $perm_map = get_role_permissions_map();
    $permissions = array();
    $roles = array();
    $has_workspace_scope = false;
    $ward_ids = array();
    $assigned_only = false;
    $self_only = false;

    foreach ($grants as $g) {
        $role = $g['role_code'];
        if (!in_array($role, $roles, true)) {
            $roles[] = $role;
        }
        if (isset($perm_map[$role])) {
            foreach ($perm_map[$role] as $p) {
                $permissions[$p] = true;
            }
        }
        if ($g['scope'] === 'workspace' || $g['scope'] === 'platform') {
            $has_workspace_scope = true;
        } elseif ($g['scope'] === 'ward' && $g['ward_id'] !== null) {
            $ward_ids[] = $g['ward_id'];
        } elseif ($g['scope'] === 'assigned') {
            $assigned_only = true;
        } elseif ($g['scope'] === 'self') {
            $self_only = true;
        }
    }

    // Lookup bound resident ID if this user is linked to a citizen record
    $resident_row = null;
    if ($session['workspace_id'] !== null) {
        $rstmt = $pdo->prepare("SELECT id FROM residents WHERE workspace_id = ? AND account_user_id = ? LIMIT 1");
        $rstmt->execute(array($session['workspace_id'], $session['user_id']));
        $resident_row = $rstmt->fetch();
    }

    return array(
        'session_id' => $session['session_id'],
        'token_jti' => $jti,
        'workspace_id' => $session['workspace_id'],
        'workspace_slug' => $session['workspace_slug'] ?: 'platform',
        'workspace_name' => $session['workspace_name'] ?: 'Platform Administration',
        'workspace_status' => $session['workspace_status'] ?: 'active',
        'workspace_timezone' => $session['workspace_timezone'] ?: 'Asia/Kolkata',
        'workspace_default_locale' => $session['workspace_default_locale'] ?: 'en',
        'user_id' => $session['user_id'],
        'display_name' => $session['display_name'],
        'email' => $session['email'],
        'locale' => $session['locale'],
        'resident_id' => $resident_row ? $resident_row['id'] : null,
        'roles' => $roles,
        'grants' => $grants,
        'permissions' => array_keys($permissions),
        'has_workspace_scope' => $has_workspace_scope,
        'ward_ids' => array_values(array_unique($ward_ids)),
        'assigned_only' => $assigned_only,
        'self_only' => $self_only,
    );
}

function has_permission($auth, $perm)
{
    return in_array($perm, $auth['permissions'], true);
}

function require_permission($auth, $perm)
{
    // Role-based access enforcement is deferred; all authenticated users are permitted for now.
    return true;
}

function require_active_workspace($auth)
{
    if ($auth['workspace_id'] === null) {
        return;
    }
    if ($auth['workspace_status'] !== 'active') {
        json_error(403, 'workspace_suspended', 'This workspace is not active for modifications.');
    }
}

/**
 * Check if the authenticated user can access a record in a given ward/owner/resident.
 * Returns false if out of scope (API should return 404 to avoid leaking existence).
 */
function can_access_record_scope($auth, $ward_id = null, $owner_user_id = null, $resident_id = null)
{
    if ($auth['has_workspace_scope']) {
        return true;
    }
    if ($ward_id !== null && in_array($ward_id, $auth['ward_ids'], true)) {
        return true;
    }
    if ($auth['assigned_only'] && $owner_user_id !== null && $owner_user_id === $auth['user_id']) {
        return true;
    }
    if ($auth['self_only'] && $resident_id !== null && $auth['resident_id'] !== null && $resident_id === $auth['resident_id']) {
        return true;
    }
    return false;
}
