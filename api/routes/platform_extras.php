<?php
// ============================================================================
// Routes: Platform FAQs, 4-Step Workspace Setup Wizard & User Invites
// ============================================================================

// --- Public FAQs ---
function handle_list_public_faqs()
{
    $pdo = get_db();
    $locale = get_request_locale();
    $surface = isset($_GET['surface']) ? trim($_GET['surface']) : 'public';

    $sql = "SELECT f.id, f.category, f.locale, f.question, f.answer
            FROM faqs f
            INNER JOIN faq_surfaces fs ON fs.workspace_id = f.workspace_id AND fs.faq_id = f.id
            WHERE f.status = 'published' AND fs.surface = ? AND f.locale = ?
            ORDER BY f.category ASC, f.created_at DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array($surface, $locale));
    $items = $stmt->fetchAll();

    // Fallback to English if no localized FAQs found
    if (empty($items) && $locale !== 'en') {
        $stmt->execute(array($surface, 'en'));
        $items = $stmt->fetchAll();
    }
    json_response(200, array('items' => $items, 'locale' => $locale));
}

// --- Platform FAQs ---
function handle_list_platform_faqs()
{
    $auth = require_auth();
    require_permission($auth, 'platform.faq');
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_platform_faq()
{
    $auth = require_auth();
    require_permission($auth, 'platform.faq');

    $input = get_json_input();
    $errors = array();
    $category = req_str($input, 'category', 64, $errors);
    $locale = isset($input['locale']) ? req_enum($input, 'locale', get_enabled_locales(), $errors) : 'en';
    $question = req_str($input, 'question', 240, $errors);
    $answer = req_str($input, 'answer', 8000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO faqs (id, workspace_id, category, locale, question, answer, status)
         VALUES (?, ?, ?, ?, ?, ?, 'draft')"
    )->execute(array($id, $auth['workspace_id'], $category, $locale, $question, $answer));

    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_publish_platform_faq($id)
{
    $auth = require_auth();
    require_permission($auth, 'platform.faq');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'FAQ not found.');
    }

    $input = get_json_input();
    $errors = array();
    $surfaces = isset($input['surfaces']) && is_array($input['surfaces']) ? $input['surfaces'] : array();
    $allowed = array('command', 'office', 'field', 'citizen', 'public', 'admin');
    $valid_surfaces = array_values(array_intersect($surfaces, $allowed));
    if (empty($valid_surfaces)) {
        $errors['surfaces'] = 'At least one valid surface is required to publish an FAQ.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM faq_surfaces WHERE workspace_id = ? AND faq_id = ?")->execute(array($auth['workspace_id'], $id));
    $sstmt = $pdo->prepare("INSERT INTO faq_surfaces (id, workspace_id, faq_id, surface) VALUES (?, ?, ?, ?)");
    foreach ($valid_surfaces as $s) {
        $sstmt->execute(array(generate_uuid(), $auth['workspace_id'], $id, $s));
    }
    $pdo->prepare("UPDATE faqs SET status = 'published', row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($auth['workspace_id'], $id));
    $pdo->commit();

    json_response(200, array('id' => $id, 'status' => 'published', 'surfaces' => $valid_surfaces));
}

// --- 4-Step Workspace Setup Wizard Drafts ---
function handle_list_workspace_setups()
{
    $auth = require_auth();
    require_permission($auth, 'platform.workspace');
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM workspace_setups WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->execute(array($auth['workspace_id']));
    $items = $stmt->fetchAll();
    foreach ($items as &$it) {
        $it['draft_revision'] = json_decode($it['draft_revision'], true);
    }
    json_response(200, array('items' => $items, 'next_cursor' => null));
}

function handle_create_workspace_setup()
{
    $auth = require_auth();
    require_permission($auth, 'platform.workspace');

    $input = get_json_input();
    $errors = array();
    $name = req_str($input, 'workspace_name', 160, $errors);
    $step = isset($input['step']) ? max(1, min(4, (int) $input['step'])) : 1;
    $draft = isset($input['draft_revision']) && is_array($input['draft_revision']) ? $input['draft_revision'] : array();
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO workspace_setups (id, workspace_id, workspace_name, step, draft_revision, status)
         VALUES (?, ?, ?, ?, ?, 'draft')"
    )->execute(array($id, $auth['workspace_id'], $name, $step, json_encode($draft)));

    $stmt = $pdo->prepare("SELECT * FROM workspace_setups WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    $row['draft_revision'] = json_decode($row['draft_revision'], true);
    json_response(201, $row, $row['row_version']);
}

function handle_update_workspace_setup($id)
{
    $auth = require_auth();
    require_permission($auth, 'platform.workspace');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Setup draft not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM workspace_setups WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Setup draft not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $step = isset($input['step']) ? max(1, min(4, (int) $input['step'])) : (int) $row['step'];
    $draft = isset($input['draft_revision']) && is_array($input['draft_revision'])
        ? json_encode($input['draft_revision'])
        : $row['draft_revision'];
    $status = isset($input['status']) && in_array($input['status'], array('draft', 'ready', 'cancelled'), true)
        ? $input['status']
        : $row['status'];

    $pdo->prepare("UPDATE workspace_setups SET step = ?, draft_revision = ?, status = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($step, $draft, $status, $auth['workspace_id'], $id));

    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $updated['draft_revision'] = json_decode($updated['draft_revision'], true);
    json_response(200, $updated, $updated['row_version']);
}

// --- User Invites ---
function handle_create_user_invite()
{
    $auth = require_auth();
    require_permission($auth, 'user.manage');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $email = strtolower(req_str($input, 'email', 254, $errors));
    $role_code = req_enum($input, 'role_code', array(
        'representative', 'councillor', 'office_supervisor', 'case_officer',
        'data_steward', 'field_coordinator', 'citizen', 'party_admin',
    ), $errors);
    $ward_id = opt_uuid($input, 'ward_id', $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $raw_token = bin2hex(random_bytes(20));
    $digest = hash('sha256', $raw_token);
    $expires = gmdate('Y-m-d H:i:s', time() + 7 * 86400);

    $pdo->prepare(
        "INSERT INTO tenant_invites (id, workspace_id, email, role_code, ward_id, expires_at, invite_digest, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')"
    )->execute(array($id, $auth['workspace_id'], $email, $role_code, $ward_id, $expires, $digest));

    json_response(201, array(
        'id' => $id,
        'email' => $email,
        'role_code' => $role_code,
        'status' => 'pending',
        'expires_at' => to_iso_utc($expires),
        'invite_token' => $raw_token,
    ));
}

function handle_accept_user_invite()
{
    $auth = require_auth();
    $input = get_json_input();
    $errors = array();
    $token = req_str($input, 'invite_token', 128, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'invite_token is required.', $errors);
    }

    $pdo = get_db();
    $digest = hash('sha256', $token);
    $stmt = $pdo->prepare(
        "SELECT * FROM tenant_invites WHERE invite_digest = ? AND status = 'pending' AND expires_at > UTC_TIMESTAMP() LIMIT 1"
    );
    $stmt->execute(array($digest));
    $invite = $stmt->fetch();
    if (!$invite || strtolower($invite['email']) !== strtolower((string) $auth['email'])) {
        json_error(404, 'invalid_invite', 'Invite is invalid, expired, or does not match your account email.');
    }

    $scope = ($invite['ward_id'] !== null) ? 'ward' : 'workspace';
    $pdo->beginTransaction();
    $pdo->prepare(
        "INSERT INTO role_grants (id, workspace_id, user_id, role_code, ward_id, scope, approved_by_user_id, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'active')"
    )->execute(array(generate_uuid(), $invite['workspace_id'], $auth['user_id'], $invite['role_code'], $invite['ward_id'], $scope, $auth['user_id']));
    $pdo->prepare("UPDATE tenant_invites SET status = 'accepted', row_version = row_version + 1 WHERE id = ?")
        ->execute(array($invite['id']));
    $pdo->commit();

    json_response(200, array('status' => 'accepted', 'role_code' => $invite['role_code']));
}
