<?php
// ============================================================================
// Routes: Field Visits & Evidence (Procedural Core PHP)
// ============================================================================

function format_visit($row)
{
    return array(
        'id' => $row['id'],
        'title' => $row['title'],
        'assignee_user_id' => $row['assignee_user_id'],
        'assignee_name' => isset($row['assignee_name']) ? $row['assignee_name'] : null,
        'ward_id' => $row['ward_id'],
        'ward_name' => isset($row['ward_name']) ? $row['ward_name'] : null,
        'status' => $row['status'],
        'visit_on' => $row['visit_on'],
        'case_id' => $row['case_id'],
        'case_reference' => isset($row['case_reference']) ? $row['case_reference'] : null,
        'visit_type' => $row['visit_type'],
        'landmark' => $row['landmark'],
        'evidence_checklist' => $row['evidence_checklist'],
        'verification_outcome' => $row['verification_outcome'],
        'next_review_on' => $row['next_review_on'],
        'observations' => $row['observations'],
        'file_id' => $row['file_id'],
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_visits()
{
    $auth = require_auth();
    require_permission($auth, 'visit.read');

    $pdo = get_db();
    $limit = get_limit_param();
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $ward_id = isset($_GET['ward_id']) ? trim($_GET['ward_id']) : '';
    $case_id = isset($_GET['case_id']) ? trim($_GET['case_id']) : '';
    $assignee_id = isset($_GET['assignee_user_id']) ? trim($_GET['assignee_user_id']) : '';

    $scope_key = implode('|', array('visits', $auth['workspace_id'], $auth['user_id'], $status, $ward_id, $case_id, $assignee_id));
    $scope_hash = hash('sha256', $scope_key);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT v.*, u.display_name AS assignee_name, w.ward_name, c.reference AS case_reference
            FROM field_visits v
            LEFT JOIN users u ON u.workspace_id = v.workspace_id AND u.id = v.assignee_user_id
            LEFT JOIN wards w ON w.workspace_id = v.workspace_id AND w.id = v.ward_id
            LEFT JOIN cases c ON c.workspace_id = v.workspace_id AND c.id = v.case_id
            WHERE v.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if (!$auth['has_workspace_scope']) {
        $clauses = array();
        if (!empty($auth['ward_ids'])) {
            $ph = implode(',', array_fill(0, count($auth['ward_ids']), '?'));
            $clauses[] = "v.ward_id IN ($ph)";
            $params = array_merge($params, $auth['ward_ids']);
        }
        if ($auth['assigned_only']) {
            $clauses[] = "v.assignee_user_id = ?";
            $params[] = $auth['user_id'];
        }
        if (empty($clauses)) {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
        $sql .= " AND (" . implode(' OR ', $clauses) . ")";
    }

    if ($status !== '') {
        $sql .= " AND v.status = ?";
        $params[] = $status;
    }
    if ($ward_id !== '' && is_valid_uuid($ward_id)) {
        $sql .= " AND v.ward_id = ?";
        $params[] = $ward_id;
    }
    if ($case_id !== '' && is_valid_uuid($case_id)) {
        $sql .= " AND v.case_id = ?";
        $params[] = $case_id;
    }
    if ($assignee_id !== '' && is_valid_uuid($assignee_id)) {
        $sql .= " AND v.assignee_user_id = ?";
        $params[] = $assignee_id;
    }
    if ($cursor !== null) {
        $sql .= " AND (v.created_at < ? OR (v.created_at = ? AND v.id < ?))";
        $params[] = $cursor['created_at'];
        $params[] = $cursor['created_at'];
        $params[] = $cursor['id'];
    }
    $sql .= " ORDER BY v.created_at DESC, v.id DESC LIMIT " . ($limit + 1);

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
        $items[] = format_visit($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => $next_cursor));
}

function handle_get_visit($id)
{
    $auth = require_auth();
    require_permission($auth, 'visit.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Field visit not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT v.*, u.display_name AS assignee_name, w.ward_name, c.reference AS case_reference
         FROM field_visits v
         LEFT JOIN users u ON u.workspace_id = v.workspace_id AND u.id = v.assignee_user_id
         LEFT JOIN wards w ON w.workspace_id = v.workspace_id AND w.id = v.ward_id
         LEFT JOIN cases c ON c.workspace_id = v.workspace_id AND c.id = v.case_id
         WHERE v.workspace_id = ? AND v.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['assignee_user_id'])) {
        json_error(404, 'not_found', 'Field visit not found.');
    }
    json_response(200, format_visit($row), $row['row_version']);
}

function handle_create_visit()
{
    $auth = require_auth();
    require_permission($auth, 'visit.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $case_id = req_uuid($input, 'case_id', $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $assignee_user_id = isset($input['assignee_user_id']) ? req_uuid($input, 'assignee_user_id', $errors) : $auth['user_id'];
    $visit_on = req_str($input, 'visit_on', 10, $errors);
    if ($visit_on !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $visit_on)) {
        $errors['visit_on'] = 'Must be an ISO date (YYYY-MM-DD).';
    }
    $visit_type = opt_str($input, 'visit_type', 64, $errors);
    $landmark = opt_str($input, 'landmark', 200, $errors);
    $evidence_checklist = opt_str($input, 'evidence_checklist', 2000, $errors);
    $next_review_on = opt_str($input, 'next_review_on', 10, $errors);
    $observations = req_str($input, 'observations', 8000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO field_visits
             (id, workspace_id, title, assignee_user_id, ward_id, status, visit_on, case_id,
              visit_type, landmark, evidence_checklist, next_review_on, observations)
             VALUES (?, ?, ?, ?, ?, 'planned', ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(
            $id, $auth['workspace_id'], $title, $assignee_user_id, $ward_id, $visit_on, $case_id,
            $visit_type, $landmark, $evidence_checklist, $next_review_on, $observations,
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'visit.create', 'field_visit', $id, 'success', array(
            'case_id' => $case_id, 'assignee_user_id' => $assignee_user_id,
        ));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid case_id, ward_id, or assignee_user_id for this workspace.');
    }

    $stmt = $pdo->prepare(
        "SELECT v.*, u.display_name AS assignee_name, w.ward_name, c.reference AS case_reference
         FROM field_visits v
         LEFT JOIN users u ON u.workspace_id = v.workspace_id AND u.id = v.assignee_user_id
         LEFT JOIN wards w ON w.workspace_id = v.workspace_id AND w.id = v.ward_id
         LEFT JOIN cases c ON c.workspace_id = v.workspace_id AND c.id = v.case_id
         WHERE v.workspace_id = ? AND v.id = ?"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, format_visit($row), $row['row_version']);
}

function handle_update_visit($id)
{
    $auth = require_auth();
    require_permission($auth, 'visit.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Field visit not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM field_visits WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['assignee_user_id'])) {
        json_error(404, 'not_found', 'Field visit not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    if ($row['status'] === 'verified') {
        json_error(422, 'invalid_transition', 'Verified visits cannot be edited directly.');
    }

    $input = get_json_input();
    $errors = array();
    $title = array_key_exists('title', $input) ? req_str($input, 'title', 160, $errors) : $row['title'];
    $landmark = array_key_exists('landmark', $input) ? opt_str($input, 'landmark', 200, $errors) : $row['landmark'];
    $evidence_checklist = array_key_exists('evidence_checklist', $input) ? opt_str($input, 'evidence_checklist', 2000, $errors) : $row['evidence_checklist'];
    $observations = array_key_exists('observations', $input) ? req_str($input, 'observations', 8000, $errors) : $row['observations'];
    $next_review_on = array_key_exists('next_review_on', $input) ? opt_str($input, 'next_review_on', 10, $errors) : $row['next_review_on'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE field_visits
         SET title = ?, landmark = ?, evidence_checklist = ?, observations = ?, next_review_on = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($title, $landmark, $evidence_checklist, $observations, $next_review_on, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'visit.update', 'field_visit', $id, 'success');
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_visit($updated), $updated['row_version']);
}

function handle_transition_visit($id)
{
    $auth = require_auth();
    require_permission($auth, 'visit.transition');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Field visit not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM field_visits WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $visit = $stmt->fetch();
    if (!$visit || !can_access_record_scope($auth, $visit['ward_id'], $visit['assignee_user_id'])) {
        json_error(404, 'not_found', 'Field visit not found.');
    }
    check_row_version($visit['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $action = req_enum($input, 'action', array('submit', 'verify', 'return', 'cancel'), $errors);
    $note = opt_str($input, 'note', 2000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $from = $visit['status'];
    $to = $from;
    $outcome = $visit['verification_outcome'];

    if ($action === 'submit') {
        if (!in_array($from, array('planned', 'returned'), true)) {
            json_error(422, 'invalid_transition', "Cannot submit a visit in status $from.");
        }
        $to = 'submitted';
    } elseif ($action === 'verify') {
        if (!has_permission($auth, 'visit.verify')) {
            json_error(403, 'forbidden', 'Only a supervisor can verify field visits.');
        }
        if ($from !== 'submitted') {
            json_error(422, 'invalid_transition', 'Only submitted visits can be verified.');
        }
        $outcome = $note !== null ? $note : 'Verified by supervisor.';
        $to = 'verified';
    } elseif ($action === 'return') {
        if (!has_permission($auth, 'visit.verify')) {
            json_error(403, 'forbidden', 'Only a supervisor can return field visits.');
        }
        if ($from !== 'submitted') {
            json_error(422, 'invalid_transition', 'Only submitted visits can be returned.');
        }
        if ($note === null) {
            json_error(422, 'required_field', 'A note explaining why the visit was returned is required.');
        }
        $outcome = $note;
        $to = 'returned';
    } elseif ($action === 'cancel') {
        if (!has_permission($auth, 'visit.verify')) {
            json_error(403, 'forbidden', 'Only a supervisor can cancel field visits.');
        }
        if (in_array($from, array('verified', 'cancelled'), true)) {
            json_error(422, 'invalid_transition', "Cannot cancel a visit in status $from.");
        }
        $outcome = $note;
        $to = 'cancelled';
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE field_visits SET status = ?, verification_outcome = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($to, $outcome, $auth['workspace_id'], $id));

    // Record timeline update on parent case for submit / verify
    if ($action === 'submit' || $action === 'verify') {
        $case_note = ($action === 'verify')
            ? "Field visit verified: {$visit['title']}."
            : "Field visit evidence submitted: {$visit['title']}.";
        $pdo->prepare(
            "INSERT INTO case_updates (id, workspace_id, case_id, actor_user_id, event_type, visibility, note)
             VALUES (?, ?, ?, ?, 'visit', 'internal', ?)"
        )->execute(array(generate_uuid(), $auth['workspace_id'], $visit['case_id'], $auth['user_id'], $case_note));
    }

    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'visit.' . $action, 'field_visit', $id, 'success', array(
        'from' => $from, 'to' => $to,
    ));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_visit($updated), $updated['row_version']);
}
