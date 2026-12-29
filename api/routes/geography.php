<?php
// ============================================================================
// Routes: Geography, Wards & Polling Parts (Procedural Core PHP)
// ============================================================================

function handle_list_geography()
{
    $auth = require_auth();
    require_permission($auth, 'geo.read');

    $pdo = get_db();
    $sql = "SELECT * FROM geography_nodes WHERE workspace_id = ?";
    $params = array($auth['workspace_id']);
    if (isset($_GET['node_type']) && $_GET['node_type'] !== '') {
        $sql .= " AND node_type = ?";
        $params[] = $_GET['node_type'];
    }
    $sql .= " ORDER BY node_type ASC, code ASC LIMIT 200";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_geography()
{
    $auth = require_auth();
    require_permission($auth, 'geo.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $parent_id = opt_uuid($input, 'parent_id', $errors);
    $node_type = req_enum($input, 'node_type', array(
        'country', 'state', 'district', 'assembly', 'local_body', 'ward', 'polling_part', 'locality',
    ), $errors);
    $code = strtoupper(req_str($input, 'code', 64, $errors));
    $name = req_str($input, 'name', 160, $errors);
    $active = isset($input['active']) ? (int) (bool) $input['active'] : 1;
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    try {
        $pdo->prepare(
            "INSERT INTO geography_nodes (id, workspace_id, parent_id, node_type, code, name, active)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        )->execute(array($id, $auth['workspace_id'], $parent_id, $node_type, $code, $name, $active));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'geography.create', 'geography_node', $id, 'success', array(
            'node_type' => $node_type, 'code' => $code,
        ));
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'Geography node code already exists or parent is invalid.');
        }
        throw $e;
    }

    $stmt = $pdo->prepare("SELECT * FROM geography_nodes WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_list_wards()
{
    $auth = require_auth();
    require_permission($auth, 'geo.read');

    $pdo = get_db();
    $sql = "SELECT * FROM wards WHERE workspace_id = ?";
    $params = array($auth['workspace_id']);
    if (!$auth['has_workspace_scope'] && !empty($auth['ward_ids'])) {
        $placeholders = implode(',', array_fill(0, count($auth['ward_ids']), '?'));
        $sql .= " AND id IN ($placeholders)";
        $params = array_merge($params, $auth['ward_ids']);
    }
    $sql .= " ORDER BY ward_code ASC LIMIT 200";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_get_ward($id)
{
    $auth = require_auth();
    require_permission($auth, 'geo.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Ward not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM wards WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Ward not found.');
    }
    json_response(200, $row, $row['row_version']);
}

function handle_create_ward()
{
    $auth = require_auth();
    require_permission($auth, 'geo.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $geography_id = req_uuid($input, 'geography_id', $errors);
    $ward_code = strtoupper(req_str($input, 'ward_code', 40, $errors));
    $ward_name = req_str($input, 'ward_name', 160, $errors);
    $service_zone = opt_str($input, 'service_zone', 120, $errors);
    $pop = isset($input['population_total']) ? max(0, (int) $input['population_total']) : null;
    $hh = isset($input['household_total']) ? max(0, (int) $input['household_total']) : null;
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $gstmt = $pdo->prepare("SELECT node_type FROM geography_nodes WHERE workspace_id = ? AND id = ? LIMIT 1");
    $gstmt->execute(array($auth['workspace_id'], $geography_id));
    $geo = $gstmt->fetch();
    if (!$geo || $geo['node_type'] !== 'ward') {
        json_error(422, 'invalid_field', 'geography_id must reference a geography node of type ward.');
    }

    $id = generate_uuid();
    try {
        $pdo->prepare(
            "INSERT INTO wards (id, workspace_id, geography_id, ward_code, ward_name, service_zone, population_total, household_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array($id, $auth['workspace_id'], $geography_id, $ward_code, $ward_name, $service_zone, $pop, $hh));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'ward.create', 'ward', $id, 'success', array('ward_code' => $ward_code));
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'Ward code or geography node is already used.');
        }
        throw $e;
    }

    $stmt = $pdo->prepare("SELECT * FROM wards WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_list_polling_parts()
{
    $auth = require_auth();
    require_permission($auth, 'geo.read');

    $pdo = get_db();
    $sql = "SELECT * FROM polling_parts WHERE workspace_id = ?";
    $params = array($auth['workspace_id']);
    if (isset($_GET['ward_id']) && is_valid_uuid($_GET['ward_id'])) {
        $sql .= " AND ward_id = ?";
        $params[] = $_GET['ward_id'];
    }
    $sql .= " ORDER BY part_code ASC LIMIT 200";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_polling_part()
{
    $auth = require_auth();
    require_permission($auth, 'geo.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $geography_id = req_uuid($input, 'geography_id', $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $part_code = strtoupper(req_str($input, 'part_code', 40, $errors));
    $booth_name = req_str($input, 'booth_name', 160, $errors);
    $eligible_total = isset($input['eligible_total']) ? max(0, (int) $input['eligible_total']) : null;
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    try {
        $pdo->prepare(
            "INSERT INTO polling_parts (id, workspace_id, geography_id, ward_id, part_code, booth_name, eligible_total, active)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)"
        )->execute(array($id, $auth['workspace_id'], $geography_id, $ward_id, $part_code, $booth_name, $eligible_total));
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'Polling part code already exists or references are invalid.');
        }
        throw $e;
    }

    $stmt = $pdo->prepare("SELECT * FROM polling_parts WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}
