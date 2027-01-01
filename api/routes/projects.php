<?php
// ============================================================================
// Routes: Development Works, Progress & 5/50-Yr Plans (Procedural Core PHP)
// ============================================================================

function handle_list_projects()
{
    $auth = require_auth();
    require_permission($auth, 'work.read');

    $pdo = get_db();
    $is_citizen = !has_permission($auth, 'work.write') && has_permission($auth, 'case.self');
    $sql = "SELECT p.*, w.ward_name, m.label AS department_label, f.original_name AS file_name
            FROM projects p
            LEFT JOIN wards w ON w.workspace_id = p.workspace_id AND w.id = p.ward_id
            LEFT JOIN master_values m ON m.workspace_id = p.workspace_id AND m.id = p.department_id
            LEFT JOIN files f ON f.workspace_id = p.workspace_id AND f.id = p.file_id
            WHERE p.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if ($is_citizen) {
        $sql .= " AND p.public_status = 'published'";
    } elseif (isset($_GET['status']) && $_GET['status'] !== '') {
        $sql .= " AND p.status = ?";
        $params[] = trim($_GET['status']);
    }
    if (isset($_GET['ward_id']) && is_valid_uuid($_GET['ward_id'])) {
        $sql .= " AND p.ward_id = ?";
        $params[] = $_GET['ward_id'];
    }
    if (isset($_GET['department_id']) && is_valid_uuid($_GET['department_id'])) {
        $sql .= " AND p.department_id = ?";
        $params[] = $_GET['department_id'];
    }
    if (isset($_GET['q']) && trim($_GET['q']) !== '') {
        $like = '%' . trim($_GET['q']) . '%';
        $sql .= " AND (p.title LIKE ? OR p.funding_source LIKE ? OR p.implementing_partner LIKE ? OR p.approval_reference LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= " ORDER BY p.created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_get_project($id)
{
    $auth = require_auth();
    require_permission($auth, 'work.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Development work not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT p.*, w.ward_name, m.label AS department_label, f.original_name AS file_name
         FROM projects p
         LEFT JOIN wards w ON w.workspace_id = p.workspace_id AND w.id = p.ward_id
         LEFT JOIN master_values m ON m.workspace_id = p.workspace_id AND m.id = p.department_id
         LEFT JOIN files f ON f.workspace_id = p.workspace_id AND f.id = p.file_id
         WHERE p.workspace_id = ? AND p.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Development work not found.');
    }
    json_response(200, $row, $row['row_version']);
}

function handle_create_project()
{
    $auth = require_auth();
    require_permission($auth, 'work.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $department_id = req_uuid($input, 'department_id', $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $status = isset($input['status'])
        ? req_enum($input, 'status', array('planned', 'approved', 'in_progress', 'blocked', 'completed', 'cancelled'), $errors)
        : 'planned';
    $target_on = req_str($input, 'target_on', 10, $errors);
    $completion_pct = isset($input['completion_pct']) ? max(0, min(100, (int) $input['completion_pct'])) : 0;
    if ($status === 'completed' && $completion_pct < 100) {
        $errors['completion_pct'] = 'A completed work must have 100% completion.';
    }
    $current_milestone = opt_str($input, 'current_milestone', 160, $errors);
    $funding_source = opt_str($input, 'funding_source', 160, $errors);
    $approved_budget = isset($input['approved_budget']) && is_numeric($input['approved_budget'])
        ? number_format(max(0, (float) $input['approved_budget']), 2, '.', '') : null;
    $recorded_spend = isset($input['recorded_spend']) && is_numeric($input['recorded_spend'])
        ? number_format(max(0, (float) $input['recorded_spend']), 2, '.', '') : null;
    $implementing_partner = opt_str($input, 'implementing_partner', 160, $errors);
    $approval_reference = opt_str($input, 'approval_reference', 100, $errors);
    $file_id = opt_uuid($input, 'file_id', $errors);
    $details = req_str($input, 'details', 8000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO projects
             (workspace_id, title, department_id, ward_id, status, target_on, completion_pct, current_milestone,
              funding_source, approved_budget, recorded_spend, implementing_partner, approval_reference, file_id, details, public_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'private')"
        )->execute(array(
            $auth['workspace_id'], $title, $department_id, $ward_id, $status, $target_on,
            $completion_pct, $current_milestone, $funding_source, $approved_budget, $recorded_spend,
            $implementing_partner, $approval_reference, $file_id, $details,
        ));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'project.create', 'project', $id, 'success', array('title' => $title));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid department_id or ward_id.');
    }

    $stmt = $pdo->prepare(
        "SELECT p.*, w.ward_name, m.label AS department_label
         FROM projects p
         LEFT JOIN wards w ON w.workspace_id = p.workspace_id AND w.id = p.ward_id
         LEFT JOIN master_values m ON m.workspace_id = p.workspace_id AND m.id = p.department_id
         WHERE p.workspace_id = ? AND p.id = ?"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_update_project($id)
{
    $auth = require_auth();
    require_permission($auth, 'work.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Development work not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Development work not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $title = array_key_exists('title', $input) ? req_str($input, 'title', 160, $errors) : $row['title'];
    $department_id = array_key_exists('department_id', $input) ? req_uuid($input, 'department_id', $errors) : $row['department_id'];
    $ward_id = array_key_exists('ward_id', $input) ? req_uuid($input, 'ward_id', $errors) : $row['ward_id'];
    $status = array_key_exists('status', $input)
        ? req_enum($input, 'status', array('planned', 'approved', 'in_progress', 'blocked', 'completed', 'cancelled'), $errors)
        : $row['status'];
    $target_on = array_key_exists('target_on', $input) ? req_str($input, 'target_on', 10, $errors) : $row['target_on'];
    $completion_pct = array_key_exists('completion_pct', $input) ? max(0, min(100, (int) $input['completion_pct'])) : (int) $row['completion_pct'];
    if ($status === 'completed' && $completion_pct < 100) {
        $errors['completion_pct'] = 'A completed work must have 100% completion.';
    }
    $current_milestone = array_key_exists('current_milestone', $input) ? opt_str($input, 'current_milestone', 160, $errors) : $row['current_milestone'];
    $funding_source = array_key_exists('funding_source', $input) ? opt_str($input, 'funding_source', 160, $errors) : $row['funding_source'];
    $approved_budget = array_key_exists('approved_budget', $input)
        ? (is_numeric($input['approved_budget']) ? number_format(max(0, (float) $input['approved_budget']), 2, '.', '') : null)
        : $row['approved_budget'];
    $recorded_spend = array_key_exists('recorded_spend', $input)
        ? (is_numeric($input['recorded_spend']) ? number_format(max(0, (float) $input['recorded_spend']), 2, '.', '') : null)
        : $row['recorded_spend'];
    $implementing_partner = array_key_exists('implementing_partner', $input) ? opt_str($input, 'implementing_partner', 160, $errors) : $row['implementing_partner'];
    $approval_reference = array_key_exists('approval_reference', $input) ? opt_str($input, 'approval_reference', 100, $errors) : $row['approval_reference'];
    $file_id = array_key_exists('file_id', $input) ? opt_uuid($input, 'file_id', $errors) : $row['file_id'];
    $details = array_key_exists('details', $input) ? req_str($input, 'details', 8000, $errors) : $row['details'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "UPDATE projects
             SET title = ?, department_id = ?, ward_id = ?, status = ?, target_on = ?, completion_pct = ?,
                 current_milestone = ?, funding_source = ?, approved_budget = ?, recorded_spend = ?,
                 implementing_partner = ?, approval_reference = ?, file_id = ?, details = ?, row_version = row_version + 1
             WHERE workspace_id = ? AND id = ?"
        )->execute(array(
            $title, $department_id, $ward_id, $status, $target_on, $completion_pct,
            $current_milestone, $funding_source, $approved_budget, $recorded_spend,
            $implementing_partner, $approval_reference, $file_id, $details, $auth['workspace_id'], $id
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'project.update', 'project', $id, 'success', array('status' => $status));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid department_id or ward_id.');
    }

    $gstmt = $pdo->prepare(
        "SELECT p.*, w.ward_name, m.label AS department_label
         FROM projects p
         LEFT JOIN wards w ON w.workspace_id = p.workspace_id AND w.id = p.ward_id
         LEFT JOIN master_values m ON m.workspace_id = p.workspace_id AND m.id = p.department_id
         WHERE p.workspace_id = ? AND p.id = ? LIMIT 1"
    );
    $gstmt->execute(array($auth['workspace_id'], $id));
    $updated = $gstmt->fetch();
    json_response(200, $updated, $updated['row_version']);
}

function handle_publish_project($id)
{
    $auth = require_auth();
    require_permission($auth, 'work.publish');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Development work not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Development work not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $public_status = req_enum($input, 'public_status', array('private', 'published', 'withdrawn'), $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE projects SET public_status = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($public_status, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'project.publication', 'project', $id, 'success', array('public_status' => $public_status));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, $updated, $updated['row_version']);
}

function handle_list_project_progress($project_id)
{
    $auth = require_auth();
    require_permission($auth, 'work.read');
    if (!is_valid_uuid($project_id)) {
        json_error(404, 'not_found', 'Development work not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT pp.*, f.original_name AS file_name
         FROM project_progress pp
         LEFT JOIN files f ON f.workspace_id = pp.workspace_id AND f.id = pp.file_id
         WHERE pp.workspace_id = ? AND pp.project_id = ?
         ORDER BY pp.inspection_on DESC, pp.created_at DESC LIMIT 100"
    );
    $stmt->execute(array($auth['workspace_id'], $project_id));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_project_progress($project_id)
{
    $auth = require_auth();
    require_permission($auth, 'work.progress');
    require_active_workspace($auth);
    if (!is_valid_uuid($project_id)) {
        json_error(404, 'not_found', 'Development work not found.');
    }

    $input = get_json_input();
    $errors = array();
    $inspection_on = req_str($input, 'inspection_on', 10, $errors);
    if ($inspection_on !== '' && $inspection_on > gmdate('Y-m-d')) {
        $errors['inspection_on'] = 'inspection_on cannot be in the future.';
    }
    $completion_pct = isset($input['completion_pct']) ? max(0, min(100, (int) $input['completion_pct'])) : -1;
    if ($completion_pct < 0 || $completion_pct > 100) {
        $errors['completion_pct'] = 'Must be an integer between 0 and 100.';
    }
    $status = req_enum($input, 'status', array('planned', 'approved', 'in_progress', 'blocked', 'completed', 'cancelled'), $errors);
    if ($status === 'completed' && $completion_pct < 100) {
        $errors['completion_pct'] = 'Completed status requires 100% progress.';
    }
    $milestone = opt_str($input, 'milestone_reached', 160, $errors);
    $next_milestone = opt_str($input, 'next_milestone', 160, $errors);
    $next_target_on = opt_str($input, 'next_target_on', 10, $errors);
    $spend_to_date = isset($input['spend_to_date']) && is_numeric($input['spend_to_date'])
        ? number_format(max(0, (float) $input['spend_to_date']), 2, '.', '') : null;
    $inspection_ref = opt_str($input, 'inspection_reference', 100, $errors);
    $severity = isset($input['issue_severity']) ? req_enum($input, 'issue_severity', array('none', 'low', 'medium', 'high'), $errors) : 'none';
    $evidence_note = req_str($input, 'evidence_note', 8000, $errors);
    $file_id = opt_uuid($input, 'file_id', $errors);
    $public_summary = opt_str($input, 'public_summary', 2000, $errors);
    $pub_status = isset($input['publish']) && $input['publish'] ? 'published' : 'private';
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pstmt = $pdo->prepare("SELECT * FROM projects WHERE workspace_id = ? AND id = ? LIMIT 1");
    $pstmt->execute(array($auth['workspace_id'], $project_id));
    $project = $pstmt->fetch();
    if (!$project) {
        json_error(404, 'not_found', 'Development work not found.');
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "INSERT INTO project_progress
         (workspace_id, project_id, inspection_on, completion_pct, status, milestone_reached, next_milestone,
          next_target_on, spend_to_date, inspection_reference, issue_severity, evidence_note, file_id, public_summary, publication_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    )->execute(array(
        $auth['workspace_id'], $project_id, $inspection_on, $completion_pct, $status,
        $milestone, $next_milestone, $next_target_on, $spend_to_date, $inspection_ref,
        $severity, $evidence_note, $file_id, $public_summary, $pub_status,
    ));
    $id = (int) $pdo->lastInsertId();

    // Update project header snapshot atomically
    $pdo->prepare(
        "UPDATE projects
         SET completion_pct = ?, status = ?, current_milestone = COALESCE(?, current_milestone),
             recorded_spend = COALESCE(?, recorded_spend), row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($completion_pct, $status, $milestone, $spend_to_date, $auth['workspace_id'], $project_id));

    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'project.progress', 'project_progress', $id, 'success', array(
        'project_id' => $project_id, 'completion_pct' => $completion_pct,
    ));
    $pdo->commit();

    $stmt = $pdo->prepare("SELECT * FROM project_progress WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_list_development_plans()
{
    $auth = require_auth();
    require_permission($auth, 'plan.read');

    $pdo = get_db();
    $sql = "SELECT * FROM development_plans WHERE workspace_id = ?";
    $params = array($auth['workspace_id']);
    if (isset($_GET['horizon']) && $_GET['horizon'] !== '') {
        $sql .= " AND horizon = ?";
        $params[] = trim($_GET['horizon']);
    }
    $sql .= " ORDER BY horizon ASC, start_year ASC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_development_plan()
{
    $auth = require_auth();
    require_permission($auth, 'plan.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $horizon = req_enum($input, 'horizon', array('years_1_5', 'years_6_15', 'years_16_50'), $errors);
    $title = req_str($input, 'title', 160, $errors);
    $start_year = isset($input['start_year']) ? (int) $input['start_year'] : 0;
    $end_year = isset($input['end_year']) ? (int) $input['end_year'] : 0;
    if ($start_year < 2020 || $end_year < $start_year) {
        $errors['end_year'] = 'Provide valid start_year and end_year (>= start_year).';
    }
    $ward_id = opt_uuid($input, 'ward_id', $errors);
    $project_id = opt_uuid($input, 'project_id', $errors);
    $indicator = opt_str($input, 'indicator', 160, $errors);
    $summary = req_str($input, 'summary', 4000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pdo->prepare(
        "INSERT INTO development_plans (workspace_id, horizon, title, start_year, end_year, ward_id, project_id, indicator, summary, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')"
    )->execute(array($auth['workspace_id'], $horizon, $title, $start_year, $end_year, $ward_id, $project_id, $indicator, $summary));
    $id = (int) $pdo->lastInsertId();

    $stmt = $pdo->prepare("SELECT * FROM development_plans WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}
