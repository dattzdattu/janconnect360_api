<?php
// ============================================================================
// Routes: Cases / Citizen & Public Service Requests (Procedural Core PHP)
// ============================================================================

function format_case($row, $is_citizen_projection = false)
{
    $data = array(
        'id' => $row['id'],
        'reference' => $row['reference'],
        'title' => $row['title'],
        'category_id' => $row['category_id'],
        'ward_id' => $row['ward_id'],
        'intake_id' => $row['intake_id'],
        'landmark' => $row['landmark'],
        'previous_case_id' => $row['previous_case_id'],
        'preferred_channel' => $row['preferred_channel'],
        'description' => $row['description'],
        'priority' => $row['priority'],
        'status' => $row['status'],
        'follow_up_due_at' => to_iso_utc($row['follow_up_due_at']),
        'resolution_outcome' => $row['resolution_outcome'],
        'overdue' => (
            $row['follow_up_due_at'] !== null &&
            !in_array($row['status'], array('resolved', 'closed', 'rejected'), true) &&
            strtotime($row['follow_up_due_at'] . ' UTC') < time()
        ),
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
    if (!$is_citizen_projection) {
        $data['resident_id'] = $row['resident_id'];
        $data['owner_user_id'] = $row['owner_user_id'];
        $data['department_id'] = $row['department_id'];
        $data['department_reference'] = $row['department_reference'];
    }
    if (isset($row['category_label'])) {
        $data['category_label'] = $row['category_label'];
    }
    if (isset($row['ward_name'])) {
        $data['ward_name'] = $row['ward_name'];
    }
    if (!$is_citizen_projection && isset($row['owner_name'])) {
        $data['owner_name'] = $row['owner_name'];
    }
    return $data;
}

function handle_list_cases()
{
    $auth = require_auth();
    if (!has_permission($auth, 'case.read') && !has_permission($auth, 'case.self')) {
        json_error(403, 'forbidden', 'You do not have permission to view requests.');
    }

    $is_citizen = !has_permission($auth, 'case.read') && has_permission($auth, 'case.self');
    $pdo = get_db();
    $limit = get_limit_param();

    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $ward_id = isset($_GET['ward_id']) ? trim($_GET['ward_id']) : '';
    $priority = isset($_GET['priority']) ? trim($_GET['priority']) : '';
    $owner_id = isset($_GET['owner_user_id']) ? trim($_GET['owner_user_id']) : '';
    $category_id = isset($_GET['category_id']) ? trim($_GET['category_id']) : '';
    $dept_id = isset($_GET['department_id']) ? trim($_GET['department_id']) : '';
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';

    $scope_key = implode('|', array('cases', $auth['workspace_id'], $auth['user_id'], $status, $ward_id, $priority, $owner_id, $category_id, $dept_id, $q));
    $scope_hash = hash('sha256', $scope_key);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT c.*, m.label AS category_label, w.ward_name, u.display_name AS owner_name
            FROM cases c
            LEFT JOIN master_values m ON m.workspace_id = c.workspace_id AND m.id = c.category_id
            LEFT JOIN wards w ON w.workspace_id = c.workspace_id AND w.id = c.ward_id
            LEFT JOIN users u ON u.workspace_id = c.workspace_id AND u.id = c.owner_user_id
            WHERE c.workspace_id = ?";
    $params = array($auth['workspace_id']);

    // Enforce row-level scope predicates before pagination
    if ($is_citizen) {
        if ($auth['resident_id'] === null) {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
        $sql .= " AND c.resident_id = ?";
        $params[] = $auth['resident_id'];
    } elseif (!$auth['has_workspace_scope']) {
        $clauses = array();
        if (!empty($auth['ward_ids'])) {
            $ph = implode(',', array_fill(0, count($auth['ward_ids']), '?'));
            $clauses[] = "c.ward_id IN ($ph)";
            $params = array_merge($params, $auth['ward_ids']);
        }
        if ($auth['assigned_only']) {
            $clauses[] = "c.owner_user_id = ?";
            $params[] = $auth['user_id'];
        }
        if (empty($clauses)) {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
        $sql .= " AND (" . implode(' OR ', $clauses) . ")";
    }

    if ($status !== '') {
        $sql .= " AND c.status = ?";
        $params[] = $status;
    }
    if ($ward_id !== '' && is_valid_uuid($ward_id)) {
        $sql .= " AND c.ward_id = ?";
        $params[] = $ward_id;
    }
    if ($priority !== '') {
        $sql .= " AND c.priority = ?";
        $params[] = $priority;
    }
    if (!$is_citizen && $owner_id !== '' && is_valid_uuid($owner_id)) {
        $sql .= " AND c.owner_user_id = ?";
        $params[] = $owner_id;
    }
    if ($category_id !== '' && is_valid_uuid($category_id)) {
        $sql .= " AND c.category_id = ?";
        $params[] = $category_id;
    }
    if (!$is_citizen && $dept_id !== '' && is_valid_uuid($dept_id)) {
        $sql .= " AND c.department_id = ?";
        $params[] = $dept_id;
    }
    if ($q !== '') {
        $sql .= " AND (c.reference LIKE ? OR c.title LIKE ? OR c.description LIKE ?)";
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($cursor !== null) {
        $sql .= " AND (c.created_at < ? OR (c.created_at = ? AND c.id < ?))";
        $params[] = $cursor['created_at'];
        $params[] = $cursor['created_at'];
        $params[] = $cursor['id'];
    }
    $sql .= " ORDER BY c.created_at DESC, c.id DESC LIMIT " . ($limit + 1);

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
        $items[] = format_case($r, $is_citizen);
    }
    json_response(200, array('items' => $items, 'next_cursor' => $next_cursor));
}

function handle_get_case($id)
{
    $auth = require_auth();
    if (!has_permission($auth, 'case.read') && !has_permission($auth, 'case.self')) {
        json_error(403, 'forbidden', 'You do not have permission to view this request.');
    }
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Request not found.');
    }

    $is_citizen = !has_permission($auth, 'case.read') && has_permission($auth, 'case.self');
    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT c.*, m.label AS category_label, w.ward_name, u.display_name AS owner_name
         FROM cases c
         LEFT JOIN master_values m ON m.workspace_id = c.workspace_id AND m.id = c.category_id
         LEFT JOIN wards w ON w.workspace_id = c.workspace_id AND w.id = c.ward_id
         LEFT JOIN users u ON u.workspace_id = c.workspace_id AND u.id = c.owner_user_id
         WHERE c.workspace_id = ? AND c.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['owner_user_id'], $row['resident_id'])) {
        json_error(404, 'not_found', 'Request not found.');
    }
    json_response(200, format_case($row, $is_citizen), $row['row_version']);
}

function handle_create_case()
{
    $auth = require_auth();
    $is_citizen = !has_permission($auth, 'case.write') && has_permission($auth, 'case.self');
    if (!has_permission($auth, 'case.write') && !$is_citizen) {
        json_error(403, 'forbidden', 'You do not have permission to create requests.');
    }
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $category_id = req_uuid($input, 'category_id', $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $landmark = opt_str($input, 'landmark', 200, $errors);
    $description = req_str($input, 'description', 8000, $errors);
    $preferred_channel = isset($input['preferred_channel'])
        ? req_enum($input, 'preferred_channel', array('in_app', 'email', 'sms', 'whatsapp', 'phone'), $errors)
        : 'in_app';
    $previous_case_id = opt_uuid($input, 'previous_case_id', $errors);

    $pdo = get_db();

    if ($is_citizen) {
        // Server derives channel and resident_id for citizen self-service
        $priority = 'normal';
        $resident_id = $auth['resident_id'];
        $owner_user_id = null;
        $istmt = $pdo->prepare("SELECT id FROM master_values WHERE workspace_id = ? AND kind = 'intake_channels' AND code = 'citizen_app' AND active = 1 LIMIT 1");
        $istmt->execute(array($auth['workspace_id']));
        $intake_row = $istmt->fetch();
        $intake_id = $intake_row ? $intake_row['id'] : '';
    } else {
        $intake_id = req_uuid($input, 'intake_id', $errors);
        $priority = isset($input['priority'])
            ? req_enum($input, 'priority', array('low', 'normal', 'high', 'urgent'), $errors)
            : 'normal';
        $resident_id = opt_uuid($input, 'resident_id', $errors);
        $owner_user_id = opt_uuid($input, 'owner_user_id', $errors);
    }

    if ($intake_id === '') {
        $errors['intake_id'] = 'Valid active intake channel is required.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $idem = check_idempotency($pdo, $auth['workspace_id'], $auth['user_id'], 'case.create', $input);

    $case_id = generate_uuid();
    $ref = generate_ref('REQ');

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO cases
             (id, workspace_id, reference, title, category_id, ward_id, intake_id, landmark, previous_case_id,
              preferred_channel, description, priority, resident_id, owner_user_id, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'received')"
        )->execute(array(
            $case_id, $auth['workspace_id'], $ref, $title, $category_id, $ward_id, $intake_id,
            $landmark, $previous_case_id, $preferred_channel, $description, $priority, $resident_id, $owner_user_id,
        ));

        $pdo->prepare(
            "INSERT INTO case_updates (id, workspace_id, case_id, actor_user_id, event_type, from_status, to_status, visibility, note)
             VALUES (?, ?, ?, ?, 'received', NULL, 'received', 'requester', ?)"
        )->execute(array(generate_uuid(), $auth['workspace_id'], $case_id, $auth['user_id'], "Request received with reference $ref."));

        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'case.create', 'case', $case_id, 'success', array(
            'reference' => $ref, 'ward_id' => $ward_id,
        ));
        write_outbox($pdo, $auth['workspace_id'], 'case.received', 'case', $case_id, 'case.received.' . $case_id, array(
            'reference' => $ref, 'preferred_channel' => $preferred_channel,
        ));

        $rstmt = $pdo->prepare("SELECT * FROM cases WHERE workspace_id = ? AND id = ?");
        $rstmt->execute(array($auth['workspace_id'], $case_id));
        $body = format_case($rstmt->fetch(), $is_citizen);
        save_idempotency($pdo, $auth['workspace_id'], $auth['user_id'], 'case.create', $idem, $ref, 201, $body);

        $pdo->commit();
        json_response(201, $body, 1);
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'One or more referenced IDs (category, ward, intake, resident, owner) are invalid for this workspace.');
    }
}

function handle_update_case($id)
{
    $auth = require_auth();
    require_permission($auth, 'case.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Request not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM cases WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['owner_user_id'], $row['resident_id'])) {
        json_error(404, 'not_found', 'Request not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $title = array_key_exists('title', $input) ? req_str($input, 'title', 160, $errors) : $row['title'];
    $landmark = array_key_exists('landmark', $input) ? opt_str($input, 'landmark', 200, $errors) : $row['landmark'];
    $description = array_key_exists('description', $input) ? req_str($input, 'description', 8000, $errors) : $row['description'];
    $priority = array_key_exists('priority', $input) ? req_enum($input, 'priority', array('low', 'normal', 'high', 'urgent'), $errors) : $row['priority'];
    $resident_id = array_key_exists('resident_id', $input) ? opt_uuid($input, 'resident_id', $errors) : $row['resident_id'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE cases
         SET title = ?, landmark = ?, description = ?, priority = ?, resident_id = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($title, $landmark, $description, $priority, $resident_id, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'case.update', 'case', $id, 'success');
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_case($updated, false), $updated['row_version']);
}

function handle_get_case_timeline($id)
{
    $auth = require_auth();
    if (!has_permission($auth, 'case.read') && !has_permission($auth, 'case.self')) {
        json_error(403, 'forbidden', 'You do not have permission to view this timeline.');
    }
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Request not found.');
    }

    $is_citizen = !has_permission($auth, 'case.read') && has_permission($auth, 'case.self');
    $pdo = get_db();
    $cstmt = $pdo->prepare("SELECT ward_id, owner_user_id, resident_id FROM cases WHERE workspace_id = ? AND id = ? LIMIT 1");
    $cstmt->execute(array($auth['workspace_id'], $id));
    $case = $cstmt->fetch();
    if (!$case || !can_access_record_scope($auth, $case['ward_id'], $case['owner_user_id'], $case['resident_id'])) {
        json_error(404, 'not_found', 'Request not found.');
    }

    $sql = "SELECT cu.id, cu.event_type, cu.from_status, cu.to_status, cu.visibility, cu.note, cu.created_at,
                   u.display_name AS actor_name
            FROM case_updates cu
            LEFT JOIN users u ON u.workspace_id = cu.workspace_id AND u.id = cu.actor_user_id
            WHERE cu.workspace_id = ? AND cu.case_id = ?";
    if ($is_citizen) {
        $sql .= " AND cu.visibility = 'requester'";
    }
    $sql .= " ORDER BY cu.created_at ASC, cu.id ASC LIMIT 200";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array($auth['workspace_id'], $id));
    $items = array();
    foreach ($stmt->fetchAll() as $r) {
        $item = array(
            'id' => $r['id'],
            'event_type' => $r['event_type'],
            'from_status' => $r['from_status'],
            'to_status' => $r['to_status'],
            'visibility' => $r['visibility'],
            'note' => $r['note'],
            'created_at' => to_iso_utc($r['created_at']),
        );
        if (!$is_citizen) {
            $item['actor_name'] = $r['actor_name'];
        }
        $items[] = $item;
    }
    json_response(200, array('items' => $items, 'next_cursor' => null));
}

function handle_transition_case($id)
{
    $auth = require_auth();
    require_permission($auth, 'case.transition');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Request not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM cases WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $case = $stmt->fetch();
    if (!$case || !can_access_record_scope($auth, $case['ward_id'], $case['owner_user_id'], $case['resident_id'])) {
        json_error(404, 'not_found', 'Request not found.');
    }
    check_row_version($case['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $action = req_enum($input, 'action', array('assign', 'reassign', 'start', 'refer', 'resolve', 'close', 'reopen', 'reject'), $errors);
    $note = req_str($input, 'note', 4000, $errors);
    $visibility = isset($input['visibility'])
        ? req_enum($input, 'visibility', array('internal', 'requester'), $errors)
        : 'requester';
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $from = $case['status'];
    $to = $from;
    $event_type = 'status_changed';
    $owner_user_id = $case['owner_user_id'];
    $dept_id = $case['department_id'];
    $dept_ref = $case['department_reference'];
    $follow_up = $case['follow_up_due_at'];
    $resolution = $case['resolution_outcome'];
    $priority = $case['priority'];

    if ($action === 'assign' || $action === 'reassign') {
        if (!in_array($from, array('received', 'assigned', 'in_progress', 'reopened'), true)) {
            json_error(422, 'invalid_transition', "Cannot $action a case in status $from.");
        }
        $owner_user_id = req_uuid($input, 'owner_user_id', $errors);
        $due_raw = req_str($input, 'follow_up_due_at', 40, $errors);
        if ($due_raw !== '') {
            $ts = strtotime($due_raw);
            if ($ts === false) {
                $errors['follow_up_due_at'] = 'Must be a valid ISO date/time.';
            } else {
                $follow_up = gmdate('Y-m-d H:i:s', $ts);
            }
        }
        if (isset($input['priority'])) {
            $priority = req_enum($input, 'priority', array('low', 'normal', 'high', 'urgent'), $errors);
        }
        $to = 'assigned';
        $event_type = ($action === 'reassign') ? 'reassigned' : 'assigned';
    } elseif ($action === 'start') {
        if (!in_array($from, array('assigned', 'reopened'), true)) {
            json_error(422, 'invalid_transition', "Cannot start a case in status $from.");
        }
        $to = 'in_progress';
    } elseif ($action === 'refer') {
        if (!in_array($from, array('assigned', 'in_progress', 'reopened'), true)) {
            json_error(422, 'invalid_transition', "Cannot refer a case in status $from.");
        }
        $dept_id = req_uuid($input, 'department_id', $errors);
        $dept_ref = opt_str($input, 'department_reference', 100, $errors);
        $due_raw = req_str($input, 'follow_up_due_at', 40, $errors);
        if ($due_raw !== '') {
            $ts = strtotime($due_raw);
            if ($ts === false) {
                $errors['follow_up_due_at'] = 'Must be a valid ISO date/time.';
            } else {
                $follow_up = gmdate('Y-m-d H:i:s', $ts);
            }
        }
        $to = 'referred';
        $event_type = 'referral';
    } elseif ($action === 'resolve') {
        if (!in_array($from, array('assigned', 'in_progress', 'referred'), true)) {
            json_error(422, 'invalid_transition', "Cannot resolve a case in status $from.");
        }
        $resolution = req_str($input, 'resolution_outcome', 2000, $errors);
        $to = 'resolved';
        $event_type = 'resolution';
    } elseif ($action === 'close') {
        if ($from !== 'resolved') {
            json_error(422, 'invalid_transition', "Only resolved cases can be closed.");
        }
        $to = 'closed';
        $event_type = 'closed';
    } elseif ($action === 'reopen') {
        if (!in_array($from, array('resolved', 'closed'), true)) {
            json_error(422, 'invalid_transition', "Only resolved or closed cases can be reopened.");
        }
        $to = 'reopened';
        $event_type = 'reopened';
    } elseif ($action === 'reject') {
        if (!has_permission($auth, 'case.assign')) {
            json_error(403, 'forbidden', 'Only a supervisor can reject a request.');
        }
        if (in_array($from, array('closed', 'rejected'), true)) {
            json_error(422, 'invalid_transition', "Cannot reject a case in status $from.");
        }
        $to = 'rejected';
    }

    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "UPDATE cases
             SET status = ?, priority = ?, owner_user_id = ?, department_id = ?, department_reference = ?,
                 follow_up_due_at = ?, resolution_outcome = ?, row_version = row_version + 1
             WHERE workspace_id = ? AND id = ?"
        )->execute(array(
            $to, $priority, $owner_user_id, $dept_id, $dept_ref,
            $follow_up, $resolution, $auth['workspace_id'], $id,
        ));

        $pdo->prepare(
            "INSERT INTO case_updates (id, workspace_id, case_id, actor_user_id, event_type, from_status, to_status, visibility, note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(generate_uuid(), $auth['workspace_id'], $id, $auth['user_id'], $event_type, $from, $to, $visibility, $note));

        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'case.' . $action, 'case', $id, 'success', array(
            'from' => $from, 'to' => $to,
        ));
        write_outbox($pdo, $auth['workspace_id'], 'case.' . $to, 'case', $id, 'case.' . $id . '.v' . ($case['row_version'] + 1), array(
            'reference' => $case['reference'], 'from' => $from, 'to' => $to, 'visibility' => $visibility,
        ));

        $stmt->execute(array($auth['workspace_id'], $id));
        $updated = $stmt->fetch();
        $pdo->commit();
        json_response(200, format_case($updated, false), $updated['row_version']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid owner_user_id or department_id for this workspace.');
    }
}

function handle_bulk_assign_cases()
{
    $auth = require_auth();
    require_permission($auth, 'case.assign');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $case_ids = isset($input['case_ids']) && is_array($input['case_ids']) ? $input['case_ids'] : array();
    $owner_user_id = req_uuid($input, 'owner_user_id', $errors);
    $preview = isset($input['preview']) ? (bool) $input['preview'] : false;
    $due_raw = req_str($input, 'follow_up_due_at', 40, $errors);
    $follow_up = null;
    if ($due_raw !== '') {
        $ts = strtotime($due_raw);
        if ($ts === false) {
            $errors['follow_up_due_at'] = 'Must be a valid ISO date/time.';
        } else {
            $follow_up = gmdate('Y-m-d H:i:s', $ts);
        }
    }

    if (empty($case_ids)) {
        $errors['case_ids'] = 'Provide at least one case ID.';
    } elseif (count($case_ids) > 100) {
        $errors['case_ids'] = 'Maximum 100 cases per bulk assignment.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $results = array();

    $pdo->beginTransaction();
    foreach ($case_ids as $cid) {
        if (!is_valid_uuid($cid)) {
            $results[] = array('id' => $cid, 'ok' => false, 'reason' => 'invalid_id');
            continue;
        }
        $stmt = $pdo->prepare("SELECT id, reference, status, ward_id, owner_user_id, resident_id FROM cases WHERE workspace_id = ? AND id = ? LIMIT 1");
        $stmt->execute(array($auth['workspace_id'], $cid));
        $c = $stmt->fetch();
        if (!$c || !can_access_record_scope($auth, $c['ward_id'], $c['owner_user_id'], $c['resident_id'])) {
            $results[] = array('id' => $cid, 'ok' => false, 'reason' => 'not_found');
            continue;
        }
        if (!in_array($c['status'], array('received', 'assigned', 'in_progress', 'reopened'), true)) {
            $results[] = array('id' => $cid, 'reference' => $c['reference'], 'ok' => false, 'reason' => 'invalid_status');
            continue;
        }
        if (!$preview) {
            $pdo->prepare(
                "UPDATE cases SET status = 'assigned', owner_user_id = ?, follow_up_due_at = ?, row_version = row_version + 1
                 WHERE workspace_id = ? AND id = ?"
            )->execute(array($owner_user_id, $follow_up, $auth['workspace_id'], $cid));
            $pdo->prepare(
                "INSERT INTO case_updates (id, workspace_id, case_id, actor_user_id, event_type, from_status, to_status, visibility, note)
                 VALUES (?, ?, ?, ?, 'assigned', ?, 'assigned', 'internal', 'Assigned via bulk assignment.')"
            )->execute(array(generate_uuid(), $auth['workspace_id'], $cid, $auth['user_id'], $c['status']));
        }
        $results[] = array('id' => $cid, 'reference' => $c['reference'], 'ok' => true, 'action' => $preview ? 'eligible' : 'assigned');
    }
    if (!$preview) {
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'case.bulk_assign', 'case', null, 'success', array(
            'count' => count($case_ids), 'owner_user_id' => $owner_user_id,
        ));
    }
    $pdo->commit();

    json_response(200, array('preview' => $preview, 'results' => $results));
}

function handle_case_feedback($id)
{
    $auth = require_auth();
    require_permission($auth, 'case.self');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Request not found.');
    }
    if ($auth['resident_id'] === null) {
        json_error(403, 'forbidden', 'No resident profile is linked to this account.');
    }

    $pdo = get_db();
    $cstmt = $pdo->prepare("SELECT id, status, resident_id FROM cases WHERE workspace_id = ? AND id = ? LIMIT 1");
    $cstmt->execute(array($auth['workspace_id'], $id));
    $case = $cstmt->fetch();
    if (!$case || $case['resident_id'] !== $auth['resident_id']) {
        json_error(404, 'not_found', 'Request not found.');
    }
    if (!in_array($case['status'], array('resolved', 'closed'), true)) {
        json_error(422, 'invalid_transition', 'Feedback can only be submitted after a request is resolved or closed.');
    }

    $input = get_json_input();
    $errors = array();
    $rating = isset($input['rating']) ? (int) $input['rating'] : 0;
    if ($rating < 1 || $rating > 5) {
        $errors['rating'] = 'Rating must be an integer between 1 and 5.';
    }
    $comment = opt_str($input, 'comment', 1000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $fb_id = generate_uuid();
    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            "INSERT INTO case_feedback (id, workspace_id, case_id, resident_id, rating, comment)
             VALUES (?, ?, ?, ?, ?, ?)"
        )->execute(array($fb_id, $auth['workspace_id'], $id, $auth['resident_id'], $rating, $comment));
        $pdo->prepare(
            "INSERT INTO case_updates (id, workspace_id, case_id, actor_user_id, event_type, visibility, note)
             VALUES (?, ?, ?, ?, 'feedback', 'requester', ?)"
        )->execute(array(generate_uuid(), $auth['workspace_id'], $id, $auth['user_id'], "Citizen submitted feedback: $rating/5."));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'Feedback has already been submitted for this request.');
        }
        throw $e;
    }

    json_response(201, array('id' => $fb_id, 'case_id' => $id, 'rating' => $rating, 'comment' => $comment));
}
