<?php
// ============================================================================
// Routes: Team Tasks (Procedural Core PHP)
// ============================================================================

function format_task($row)
{
    return array(
        'id' => $row['id'],
        'title' => $row['title'],
        'owner_user_id' => $row['owner_user_id'],
        'owner_name' => isset($row['owner_name']) ? $row['owner_name'] : null,
        'reviewer_user_id' => $row['reviewer_user_id'],
        'ward_id' => $row['ward_id'],
        'ward_name' => isset($row['ward_name']) ? $row['ward_name'] : null,
        'status' => $row['status'],
        'due_on' => $row['due_on'],
        'priority' => $row['priority'],
        'service_reference' => $row['service_reference'],
        'expected_outcome' => $row['expected_outcome'],
        'task_type_id' => $row['task_type_id'],
        'case_id' => $row['case_id'],
        'details_rich' => $row['details_rich'],
        'review_note' => $row['review_note'],
        'file_id' => $row['file_id'],
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_tasks()
{
    $auth = require_auth();
    require_permission($auth, 'task.read');

    $pdo = get_db();
    $limit = get_limit_param();
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $ward_id = isset($_GET['ward_id']) ? trim($_GET['ward_id']) : '';
    $owner_id = isset($_GET['owner_user_id']) ? trim($_GET['owner_user_id']) : '';
    $priority = isset($_GET['priority']) ? trim($_GET['priority']) : '';

    $scope_key = implode('|', array('tasks', $auth['workspace_id'], $auth['user_id'], $status, $ward_id, $owner_id, $priority));
    $scope_hash = hash('sha256', $scope_key);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT t.*, u.display_name AS owner_name, w.ward_name
            FROM tasks t
            LEFT JOIN users u ON u.workspace_id = t.workspace_id AND u.id = t.owner_user_id
            LEFT JOIN wards w ON w.workspace_id = t.workspace_id AND w.id = t.ward_id
            WHERE t.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if (!$auth['has_workspace_scope']) {
        $clauses = array();
        if (!empty($auth['ward_ids'])) {
            $ph = implode(',', array_fill(0, count($auth['ward_ids']), '?'));
            $clauses[] = "t.ward_id IN ($ph)";
            $params = array_merge($params, $auth['ward_ids']);
        }
        if ($auth['assigned_only']) {
            $clauses[] = "(t.owner_user_id = ? OR t.reviewer_user_id = ?)";
            $params[] = $auth['user_id'];
            $params[] = $auth['user_id'];
        }
        if (empty($clauses)) {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
        $sql .= " AND (" . implode(' OR ', $clauses) . ")";
    }

    if ($status !== '') {
        $sql .= " AND t.status = ?";
        $params[] = $status;
    }
    if ($ward_id !== '' && is_valid_uuid($ward_id)) {
        $sql .= " AND t.ward_id = ?";
        $params[] = $ward_id;
    }
    if ($owner_id !== '' && is_valid_uuid($owner_id)) {
        $sql .= " AND t.owner_user_id = ?";
        $params[] = $owner_id;
    }
    if ($priority !== '') {
        $sql .= " AND t.priority = ?";
        $params[] = $priority;
    }
    if ($cursor !== null) {
        $sql .= " AND (t.created_at < ? OR (t.created_at = ? AND t.id < ?))";
        $params[] = $cursor['created_at'];
        $params[] = $cursor['created_at'];
        $params[] = $cursor['id'];
    }
    $sql .= " ORDER BY t.created_at DESC, t.id DESC LIMIT " . ($limit + 1);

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
        $items[] = format_task($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => $next_cursor));
}

function handle_get_task($id)
{
    $auth = require_auth();
    require_permission($auth, 'task.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Task not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT t.*, u.display_name AS owner_name, w.ward_name
         FROM tasks t
         LEFT JOIN users u ON u.workspace_id = t.workspace_id AND u.id = t.owner_user_id
         LEFT JOIN wards w ON w.workspace_id = t.workspace_id AND w.id = t.ward_id
         WHERE t.workspace_id = ? AND t.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['owner_user_id'])) {
        json_error(404, 'not_found', 'Task not found.');
    }
    json_response(200, format_task($row), $row['row_version']);
}

function handle_create_task()
{
    $auth = require_auth();
    require_permission($auth, 'task.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $owner_user_id = req_uuid($input, 'owner_user_id', $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $task_type_id = req_uuid($input, 'task_type_id', $errors);
    $due_on = req_str($input, 'due_on', 10, $errors);
    if ($due_on !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_on)) {
        $errors['due_on'] = 'Must be an ISO date (YYYY-MM-DD).';
    }
    $priority = isset($input['priority'])
        ? req_enum($input, 'priority', array('low', 'normal', 'high', 'urgent'), $errors)
        : 'normal';
    $service_ref = opt_str($input, 'service_reference', 100, $errors);
    $expected_outcome = opt_str($input, 'expected_outcome', 2000, $errors);
    $reviewer_user_id = opt_uuid($input, 'reviewer_user_id', $errors);
    $case_id = opt_uuid($input, 'case_id', $errors);
    $details_rich = req_str($input, 'details_rich', 20000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    // Basic HTML sanitization for rich text field
    $details_clean = strip_tags($details_rich, '<p><br><b><strong><i><em><ul><ol><li><h1><h2><h3><code><a>');

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO tasks
             (id, workspace_id, title, owner_user_id, ward_id, status, due_on, priority,
              service_reference, expected_outcome, reviewer_user_id, task_type_id, case_id, details_rich)
             VALUES (?, ?, ?, ?, ?, 'todo', ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(
            $id, $auth['workspace_id'], $title, $owner_user_id, $ward_id, $due_on, $priority,
            $service_ref, $expected_outcome, $reviewer_user_id, $task_type_id, $case_id, $details_clean,
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'task.create', 'task', $id, 'success', array(
            'owner_user_id' => $owner_user_id, 'due_on' => $due_on,
        ));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid owner, reviewer, ward, task_type, or case reference.');
    }

    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, format_task($row), $row['row_version']);
}

function handle_update_task($id)
{
    $auth = require_auth();
    require_permission($auth, 'task.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Task not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['owner_user_id'])) {
        json_error(404, 'not_found', 'Task not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $title = array_key_exists('title', $input) ? req_str($input, 'title', 160, $errors) : $row['title'];
    $due_on = array_key_exists('due_on', $input) ? req_str($input, 'due_on', 10, $errors) : $row['due_on'];
    $priority = array_key_exists('priority', $input) ? req_enum($input, 'priority', array('low', 'normal', 'high', 'urgent'), $errors) : $row['priority'];
    $expected_outcome = array_key_exists('expected_outcome', $input) ? opt_str($input, 'expected_outcome', 2000, $errors) : $row['expected_outcome'];
    $details_rich = array_key_exists('details_rich', $input) ? req_str($input, 'details_rich', 20000, $errors) : $row['details_rich'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $details_clean = strip_tags($details_rich, '<p><br><b><strong><i><em><ul><ol><li><h1><h2><h3><code><a>');
    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE tasks
         SET title = ?, due_on = ?, priority = ?, expected_outcome = ?, details_rich = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($title, $due_on, $priority, $expected_outcome, $details_clean, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'task.update', 'task', $id, 'success');
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_task($updated), $updated['row_version']);
}

function handle_transition_task($id)
{
    $auth = require_auth();
    require_permission($auth, 'task.transition');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Task not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $task = $stmt->fetch();
    if (!$task || !can_access_record_scope($auth, $task['ward_id'], $task['owner_user_id'])) {
        json_error(404, 'not_found', 'Task not found.');
    }
    check_row_version($task['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $action = req_enum($input, 'action', array('start', 'submit', 'complete', 'return', 'cancel'), $errors);
    $note = opt_str($input, 'note', 2000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $from = $task['status'];
    $to = $from;

    if ($action === 'start') {
        if (!in_array($from, array('todo', 'returned'), true)) {
            json_error(422, 'invalid_transition', "Cannot start a task in status $from.");
        }
        $to = 'in_progress';
    } elseif ($action === 'submit') {
        if (!in_array($from, array('in_progress', 'returned'), true)) {
            json_error(422, 'invalid_transition', "Cannot submit a task in status $from.");
        }
        $to = 'submitted';
    } elseif ($action === 'complete') {
        if (!has_permission($auth, 'task.review') && $task['reviewer_user_id'] !== $auth['user_id']) {
            json_error(403, 'forbidden', 'Only the reviewer or supervisor can complete this task.');
        }
        if ($from !== 'submitted') {
            json_error(422, 'invalid_transition', 'Only submitted tasks can be marked done.');
        }
        $to = 'done';
    } elseif ($action === 'return') {
        if (!has_permission($auth, 'task.review') && $task['reviewer_user_id'] !== $auth['user_id']) {
            json_error(403, 'forbidden', 'Only the reviewer or supervisor can return this task.');
        }
        if ($from !== 'submitted') {
            json_error(422, 'invalid_transition', 'Only submitted tasks can be returned.');
        }
        if ($note === null) {
            json_error(422, 'required_field', 'A note is required when returning a task.');
        }
        $to = 'returned';
    } elseif ($action === 'cancel') {
        if (!has_permission($auth, 'task.review')) {
            json_error(403, 'forbidden', 'Only a supervisor can cancel a task.');
        }
        if (in_array($from, array('done', 'cancelled'), true)) {
            json_error(422, 'invalid_transition', "Cannot cancel a task in status $from.");
        }
        $to = 'cancelled';
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE tasks SET status = ?, review_note = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($to, $note, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'task.' . $action, 'task', $id, 'success', array(
        'from' => $from, 'to' => $to,
    ));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_task($updated), $updated['row_version']);
}
