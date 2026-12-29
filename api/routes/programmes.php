<?php
// ============================================================================
// Routes: Community Programmes & Registration (Procedural Core PHP)
// ============================================================================

function handle_list_programmes()
{
    $auth = require_auth();
    require_permission($auth, 'programme.read');

    $pdo = get_db();
    $is_citizen = !has_permission($auth, 'programme.write') && has_permission($auth, 'programme.self');
    $sql = "SELECT pr.*, w.ward_name, m.label AS category_label
            FROM programmes pr
            LEFT JOIN wards w ON w.workspace_id = pr.workspace_id AND w.id = pr.ward_id
            LEFT JOIN master_values m ON m.workspace_id = pr.workspace_id AND m.id = pr.category_id
            WHERE pr.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if ($is_citizen) {
        $sql .= " AND pr.public_status = 'published'";
    } elseif (isset($_GET['status']) && $_GET['status'] !== '') {
        $sql .= " AND pr.status = ?";
        $params[] = trim($_GET['status']);
    }
    $sql .= " ORDER BY pr.event_on DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_get_programme($id)
{
    $auth = require_auth();
    require_permission($auth, 'programme.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Programme not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT pr.*, w.ward_name, m.label AS category_label
         FROM programmes pr
         LEFT JOIN wards w ON w.workspace_id = pr.workspace_id AND w.id = pr.ward_id
         LEFT JOIN master_values m ON m.workspace_id = pr.workspace_id AND m.id = pr.category_id
         WHERE pr.workspace_id = ? AND pr.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Programme not found.');
    }
    json_response(200, $row, $row['row_version']);
}

function handle_create_programme()
{
    $auth = require_auth();
    require_permission($auth, 'programme.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $programme_area = req_str($input, 'programme_area', 120, $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $event_on = req_str($input, 'event_on', 10, $errors);
    $start_time = opt_str($input, 'start_time', 8, $errors);
    $venue = opt_str($input, 'venue', 240, $errors);
    $capacity = isset($input['capacity']) ? max(0, (int) $input['capacity']) : null;
    $organiser = opt_str($input, 'organiser', 160, $errors);
    $category_id = req_uuid($input, 'category_id', $errors);
    $youtube_url = opt_str($input, 'youtube_url', 2048, $errors);
    $details = req_str($input, 'details', 8000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO programmes
             (id, workspace_id, title, programme_area, ward_id, status, event_on, start_time, venue,
              capacity, organiser, category_id, youtube_url, details, public_status)
             VALUES (?, ?, ?, ?, ?, 'draft', ?, ?, ?, ?, ?, ?, ?, ?, 'private')"
        )->execute(array(
            $id, $auth['workspace_id'], $title, $programme_area, $ward_id, $event_on, $start_time,
            $venue, $capacity, $organiser, $category_id, $youtube_url, $details,
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'programme.create', 'programme', $id, 'success', array('title' => $title));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid ward_id or category_id.');
    }

    $stmt = $pdo->prepare("SELECT * FROM programmes WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_transition_programme($id)
{
    $auth = require_auth();
    require_permission($auth, 'programme.publish');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Programme not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM programmes WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Programme not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $status = array_key_exists('status', $input)
        ? req_enum($input, 'status', array('draft', 'scheduled', 'open', 'completed', 'cancelled', 'archived'), $errors)
        : $row['status'];
    $public_status = array_key_exists('public_status', $input)
        ? req_enum($input, 'public_status', array('private', 'published', 'withdrawn'), $errors)
        : $row['public_status'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE programmes SET status = ?, public_status = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($status, $public_status, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'programme.transition', 'programme', $id, 'success', array(
        'status' => $status, 'public_status' => $public_status,
    ));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, $updated, $updated['row_version']);
}

function handle_register_programme($programme_id)
{
    $auth = require_auth();
    require_permission($auth, 'programme.self');
    require_active_workspace($auth);
    if ($auth['resident_id'] === null) {
        json_error(403, 'forbidden', 'No resident profile is linked to this account.');
    }
    if (!is_valid_uuid($programme_id)) {
        json_error(404, 'not_found', 'Programme not found.');
    }

    $pdo = get_db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM programmes WHERE workspace_id = ? AND id = ? LIMIT 1 FOR UPDATE");
        $stmt->execute(array($auth['workspace_id'], $programme_id));
        $prog = $stmt->fetch();
        if (!$prog || !in_array($prog['status'], array('scheduled', 'open'), true)) {
            $pdo->rollBack();
            json_error(409, 'programme_not_open', 'This programme is not open for registration.');
        }

        // Capacity lock check → auto-waitlist if full
        $part_status = 'registered';
        if ($prog['capacity'] !== null && (int) $prog['capacity'] > 0 && (int) $prog['registration_count'] >= (int) $prog['capacity']) {
            $part_status = 'waitlisted';
        }

        $pid = generate_uuid();
        $pdo->prepare(
            "INSERT INTO programme_participants (id, workspace_id, programme_id, resident_id, status)
             VALUES (?, ?, ?, ?, ?)"
        )->execute(array($pid, $auth['workspace_id'], $programme_id, $auth['resident_id'], $part_status));

        if ($part_status === 'registered') {
            $pdo->prepare("UPDATE programmes SET registration_count = registration_count + 1, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
                ->execute(array($auth['workspace_id'], $programme_id));
        }

        $pdo->commit();
        json_response(201, array(
            'id' => $pid,
            'programme_id' => $programme_id,
            'status' => $part_status,
        ));
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'You are already registered for this programme.');
        }
        throw $e;
    }
}

function handle_mark_programme_attendance($participant_id)
{
    $auth = require_auth();
    require_permission($auth, 'programme.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($participant_id)) {
        json_error(404, 'not_found', 'Participant not found.');
    }

    $input = get_json_input();
    $errors = array();
    $status = req_enum($input, 'status', array('attended', 'no_show', 'cancelled'), $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT * FROM programme_participants WHERE workspace_id = ? AND id = ? LIMIT 1 FOR UPDATE");
    $stmt->execute(array($auth['workspace_id'], $participant_id));
    $p = $stmt->fetch();
    if (!$p) {
        $pdo->rollBack();
        json_error(404, 'not_found', 'Participant not found.');
    }

    $checked_in = ($status === 'attended') ? now_utc() : $p['checked_in_at'];
    $pdo->prepare(
        "UPDATE programme_participants SET status = ?, checked_in_at = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($status, $checked_in, $auth['workspace_id'], $participant_id));

    if ($status === 'attended' && $p['status'] !== 'attended') {
        $pdo->prepare("UPDATE programmes SET attendance_count = attendance_count + 1 WHERE workspace_id = ? AND id = ?")
            ->execute(array($auth['workspace_id'], $p['programme_id']));
    }
    $pdo->commit();

    $stmt->execute(array($auth['workspace_id'], $participant_id));
    json_response(200, $stmt->fetch());
}
