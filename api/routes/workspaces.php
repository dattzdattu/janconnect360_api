<?php
// ============================================================================
// Routes: Platform Workspaces (Procedural Core PHP)
// ============================================================================

function format_workspace($row)
{
    return array(
        'id' => $row['id'],
        'slug' => $row['slug'],
        'name' => $row['name'],
        'assembly_name' => $row['assembly_name'],
        'assembly_code' => $row['assembly_code'],
        'state_name' => $row['state_name'],
        'district_name' => $row['district_name'],
        'local_body' => $row['local_body'],
        'representative_name' => $row['representative_name'],
        'ward_target' => (int) $row['ward_target'],
        'polling_part_target' => (int) $row['polling_part_target'],
        'term_start' => $row['term_start'],
        'term_end' => $row['term_end'],
        'default_locale' => $row['default_locale'],
        'timezone' => $row['timezone'],
        'status' => $row['status'],
        'public_enabled' => (bool) $row['public_enabled'],
        'public_contact' => $row['public_contact'] ? json_decode($row['public_contact'], true) : null,
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_workspaces()
{
    $auth = require_auth();
    require_permission($auth, 'platform.workspace');

    $pdo = get_db();
    $limit = get_limit_param();
    $scope_hash = hash('sha256', 'platform_workspaces|' . $auth['user_id']);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT * FROM workspaces";
    $params = array();
    if ($cursor !== null) {
        $sql .= " WHERE (created_at < ? OR (created_at = ? AND id < ?))";
        $params = array($cursor['created_at'], $cursor['created_at'], $cursor['id']);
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
        $items[] = format_workspace($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => $next_cursor));
}

function handle_get_workspace($id)
{
    $auth = require_auth();
    require_permission($auth, 'platform.workspace');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Workspace not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM workspaces WHERE id = ? LIMIT 1");
    $stmt->execute(array($id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Workspace not found.');
    }
    json_response(200, format_workspace($row), $row['row_version']);
}

function handle_create_workspace()
{
    $auth = require_auth();
    require_permission($auth, 'platform.workspace');

    $input = get_json_input();
    $errors = array();

    $slug = strtolower(req_str($input, 'slug', 80, $errors));
    if ($slug !== '' && !preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug)) {
        $errors['slug'] = 'Use lowercase letters, digits, and single hyphens only.';
    }
    $name = req_str($input, 'name', 160, $errors);
    $assembly_name = req_str($input, 'assembly_name', 160, $errors);
    $assembly_code = strtoupper(req_str($input, 'assembly_code', 40, $errors));
    $state_name = req_str($input, 'state_name', 100, $errors);
    $district_name = req_str($input, 'district_name', 100, $errors);
    $local_body = opt_str($input, 'local_body', 160, $errors);
    $rep_name = req_str($input, 'representative_name', 160, $errors);
    $ward_target = isset($input['ward_target']) ? max(0, (int) $input['ward_target']) : 0;
    $pp_target = isset($input['polling_part_target']) ? max(0, (int) $input['polling_part_target']) : 0;
    $default_locale = isset($input['default_locale']) ? $input['default_locale'] : 'en';
    if (!in_array($default_locale, get_enabled_locales(), true)) {
        $errors['default_locale'] = 'Unsupported locale.';
    }
    $timezone = isset($input['timezone']) ? trim((string) $input['timezone']) : 'Asia/Kolkata';

    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $idem = check_idempotency($pdo, $auth['workspace_id'], $auth['user_id'], 'workspace.create', $input);

    $ws_id = generate_uuid();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO workspaces
             (id, slug, name, assembly_name, assembly_code, state_name, district_name, local_body,
              representative_name, ward_target, polling_part_target, default_locale, timezone, status, public_enabled)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 0)"
        );
        $stmt->execute(array(
            $ws_id, $slug, $name, $assembly_name, $assembly_code, $state_name, $district_name,
            $local_body, $rep_name, $ward_target, $pp_target, $default_locale, $timezone,
        ));

        // Seed minimal default intake channels and case categories
        $defaults = array(
            array('intake_channels', 'public_web', 'Public Website'),
            array('intake_channels', 'citizen_app', 'Citizen App'),
            array('intake_channels', 'office_walk_in', 'Office Walk-in'),
            array('intake_channels', 'phone', 'Phone Call'),
            array('case_categories', 'roads', 'Roads & Footpaths'),
            array('case_categories', 'water', 'Water Supply'),
            array('case_categories', 'sanitation', 'Sanitation & Waste'),
            array('departments', 'pwd', 'Public Works Department'),
            array('departments', 'water_dept', 'Water Supply Department'),
        );
        $mstmt = $pdo->prepare(
            "INSERT INTO master_values (id, workspace_id, kind, code, label, active, settings)
             VALUES (?, ?, ?, ?, ?, 1, '{}')"
        );
        foreach ($defaults as $d) {
            $mstmt->execute(array(generate_uuid(), $ws_id, $d[0], $d[1], $d[2]));
        }

        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'workspace.create', 'workspace', $ws_id, 'success', array('slug' => $slug));
        write_outbox($pdo, $ws_id, 'workspace.provisioned', 'workspace', $ws_id, 'workspace.provisioned.' . $ws_id, array('slug' => $slug));

        $row_stmt = $pdo->prepare("SELECT * FROM workspaces WHERE id = ?");
        $row_stmt->execute(array($ws_id));
        $body = format_workspace($row_stmt->fetch());
        save_idempotency($pdo, $auth['workspace_id'], $auth['user_id'], 'workspace.create', $idem, $ws_id, 201, $body);

        $pdo->commit();
        json_response(201, $body, 1);
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'A workspace with this slug or assembly code already exists.');
        }
        throw $e;
    }
}

function handle_transition_workspace($id)
{
    $auth = require_auth();
    require_permission($auth, 'platform.workspace');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Workspace not found.');
    }

    $expected_version = get_if_match_version(true);
    $input = get_json_input();
    $errors = array();
    $status = req_enum($input, 'status', array('draft', 'active', 'suspended', 'archived'), $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Invalid status.', $errors);
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM workspaces WHERE id = ? LIMIT 1");
    $stmt->execute(array($id));
    $ws = $stmt->fetch();
    if (!$ws) {
        json_error(404, 'not_found', 'Workspace not found.');
    }
    check_row_version($ws['row_version'], $expected_version);

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE workspaces SET status = ?, row_version = row_version + 1 WHERE id = ?")
        ->execute(array($status, $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'workspace.transition', 'workspace', $id, 'success', array(
        'from' => $ws['status'], 'to' => $status,
    ));
    $stmt->execute(array($id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_workspace($updated), $updated['row_version']);
}
