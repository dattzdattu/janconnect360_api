<?php
// ============================================================================
// Routes: Appointments & Janata Darbar (Procedural Core PHP)
// ============================================================================

function format_appointment($row)
{
    return array(
        'id' => $row['id'],
        'title' => $row['title'],
        'meeting_type' => $row['meeting_type'],
        'ward_id' => $row['ward_id'],
        'ward_name' => isset($row['ward_name']) ? $row['ward_name'] : null,
        'status' => $row['status'],
        'resident_id' => $row['resident_id'],
        'resident_ref' => isset($row['resident_ref']) ? $row['resident_ref'] : null,
        'resident_name' => isset($row['resident_name']) ? $row['resident_name'] : null,
        'preferred_on' => $row['preferred_on'],
        'preferred_time' => $row['preferred_time'],
        'confirmed_start' => to_iso_utc($row['confirmed_start']),
        'confirmed_end' => to_iso_utc($row['confirmed_end']),
        'venue_or_url' => $row['venue_or_url'],
        'duration_min' => $row['duration_min'] !== null ? (int) $row['duration_min'] : null,
        'case_id' => $row['case_id'],
        'case_reference' => isset($row['case_reference']) ? $row['case_reference'] : null,
        'case_title' => isset($row['case_title']) ? $row['case_title'] : null,
        'accessibility_note' => $row['accessibility_note'],
        'coordinator_user_id' => $row['coordinator_user_id'],
        'coordinator_name' => isset($row['coordinator_name']) ? $row['coordinator_name'] : null,
        'details' => $row['details'],
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_appointments()
{
    $auth = require_auth();
    if (!has_permission($auth, 'appointment.read') && !has_permission($auth, 'appointment.self')) {
        json_error(403, 'forbidden', 'Missing required permission.');
    }

    $is_citizen = !has_permission($auth, 'appointment.read') && has_permission($auth, 'appointment.self');
    $pdo = get_db();
    $limit = get_limit_param();
    $status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $ward_id = isset($_GET['ward_id']) ? trim($_GET['ward_id']) : '';
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';

    $scope_key = implode('|', array('appointments', $auth['workspace_id'], $auth['user_id'], $status, $ward_id, $q));
    $scope_hash = hash('sha256', $scope_key);
    $cursor = decode_cursor($scope_hash);

    $sql = "SELECT a.*, w.ward_name, u.display_name AS coordinator_name,
                   r.resident_ref, r.display_name AS resident_name,
                   c.reference AS case_reference, c.title AS case_title
            FROM appointments a
            LEFT JOIN wards w ON w.workspace_id = a.workspace_id AND w.id = a.ward_id
            LEFT JOIN users u ON u.id = a.coordinator_user_id
            LEFT JOIN residents r ON r.workspace_id = a.workspace_id AND r.id = a.resident_id
            LEFT JOIN cases c ON c.workspace_id = a.workspace_id AND c.id = a.case_id
            WHERE a.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if ($is_citizen) {
        if ($auth['resident_id'] === null) {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
        $sql .= " AND a.resident_id = ?";
        $params[] = $auth['resident_id'];
    } elseif (!$auth['has_workspace_scope']) {
        if (!empty($auth['ward_ids'])) {
            $ph = implode(',', array_fill(0, count($auth['ward_ids']), '?'));
            $sql .= " AND a.ward_id IN ($ph)";
            $params = array_merge($params, $auth['ward_ids']);
        } else {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
    }

    if ($status !== '') {
        $sql .= " AND a.status = ?";
        $params[] = $status;
    }
    if ($ward_id !== '' && is_valid_uuid($ward_id)) {
        $sql .= " AND a.ward_id = ?";
        $params[] = $ward_id;
    }
    if ($q !== '') {
        $like = '%' . $q . '%';
        $sql .= " AND (a.title LIKE ? OR a.meeting_type LIKE ? OR a.venue_or_url LIKE ? OR r.display_name LIKE ? OR r.resident_ref LIKE ? OR u.display_name LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    if ($cursor !== null) {
        $sql .= " AND (a.created_at < ? OR (a.created_at = ? AND a.id < ?))";
        $params[] = $cursor['created_at'];
        $params[] = $cursor['created_at'];
        $params[] = $cursor['id'];
    }
    $sql .= " ORDER BY a.created_at DESC, a.id DESC LIMIT " . ($limit + 1);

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
        $items[] = format_appointment($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => $next_cursor));
}

function handle_get_appointment($id)
{
    $auth = require_auth();
    if (!has_permission($auth, 'appointment.read') && !has_permission($auth, 'appointment.self')) {
        json_error(403, 'forbidden', 'Missing required permission.');
    }
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Appointment not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT a.*, w.ward_name, u.display_name AS coordinator_name,
                r.resident_ref, r.display_name AS resident_name,
                c.reference AS case_reference, c.title AS case_title
         FROM appointments a
         LEFT JOIN wards w ON w.workspace_id = a.workspace_id AND w.id = a.ward_id
         LEFT JOIN users u ON u.id = a.coordinator_user_id
         LEFT JOIN residents r ON r.workspace_id = a.workspace_id AND r.id = a.resident_id
         LEFT JOIN cases c ON c.workspace_id = a.workspace_id AND c.id = a.case_id
         WHERE a.workspace_id = ? AND a.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['coordinator_user_id'], $row['resident_id'])) {
        json_error(404, 'not_found', 'Appointment not found.');
    }
    json_response(200, format_appointment($row), $row['row_version']);
}

function handle_create_appointment()
{
    $auth = require_auth();
    $is_citizen = !has_permission($auth, 'appointment.write') && has_permission($auth, 'appointment.self');
    if (!has_permission($auth, 'appointment.write') && !$is_citizen) {
        json_error(403, 'forbidden', 'Missing required permission.');
    }
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $meeting_type = req_str($input, 'meeting_type', 80, $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $preferred_on = req_str($input, 'preferred_on', 10, $errors);
    if ($preferred_on !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $preferred_on)) {
        $errors['preferred_on'] = 'Must be an ISO date (YYYY-MM-DD).';
    }
    $preferred_time = req_str($input, 'preferred_time', 8, $errors);
    if ($preferred_time !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $preferred_time)) {
        $errors['preferred_time'] = 'Must be HH:mm or HH:mm:ss.';
    }
    $venue = opt_str($input, 'venue_or_url', 500, $errors);
    $case_id = opt_uuid($input, 'case_id', $errors);
    $accessibility = opt_str($input, 'accessibility_note', 1000, $errors);
    $details = req_str($input, 'details', 8000, $errors);
    $resident_id = $is_citizen ? $auth['resident_id'] : opt_uuid($input, 'resident_id', $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO appointments
             (workspace_id, title, meeting_type, ward_id, status, resident_id, preferred_on, preferred_time,
              venue_or_url, case_id, accessibility_note, details)
             VALUES (?, ?, ?, ?, 'requested', ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(
            $auth['workspace_id'], $title, $meeting_type, $ward_id, $resident_id,
            $preferred_on, $preferred_time, $venue, $case_id, $accessibility, $details,
        ));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'appointment.create', 'appointment', $id, 'success');
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid ward_id, resident_id, or case_id for this workspace.');
    }

    $stmt = $pdo->prepare(
        "SELECT a.*, w.ward_name, u.display_name AS coordinator_name,
                r.resident_ref, r.display_name AS resident_name,
                c.reference AS case_reference, c.title AS case_title
         FROM appointments a
         LEFT JOIN wards w ON w.workspace_id = a.workspace_id AND w.id = a.ward_id
         LEFT JOIN users u ON u.id = a.coordinator_user_id
         LEFT JOIN residents r ON r.workspace_id = a.workspace_id AND r.id = a.resident_id
         LEFT JOIN cases c ON c.workspace_id = a.workspace_id AND c.id = a.case_id
         WHERE a.workspace_id = ? AND a.id = ?"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, format_appointment($row), $row['row_version']);
}

function handle_update_appointment($id)
{
    $auth = require_auth();
    require_permission($auth, 'appointment.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Appointment not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row || !can_access_record_scope($auth, $row['ward_id'], $row['coordinator_user_id'], $row['resident_id'])) {
        json_error(404, 'not_found', 'Appointment not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $title = array_key_exists('title', $input) ? req_str($input, 'title', 160, $errors) : $row['title'];
    $meeting_type = array_key_exists('meeting_type', $input) ? req_str($input, 'meeting_type', 80, $errors) : $row['meeting_type'];
    $ward_id = array_key_exists('ward_id', $input) ? req_uuid($input, 'ward_id', $errors) : $row['ward_id'];
    $resident_id = array_key_exists('resident_id', $input) ? opt_uuid($input, 'resident_id', $errors) : $row['resident_id'];
    $case_id = array_key_exists('case_id', $input) ? opt_uuid($input, 'case_id', $errors) : $row['case_id'];
    $preferred_on = array_key_exists('preferred_on', $input) ? req_str($input, 'preferred_on', 10, $errors) : $row['preferred_on'];
    if ($preferred_on !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $preferred_on)) {
        $errors['preferred_on'] = 'Must be an ISO date (YYYY-MM-DD).';
    }
    $preferred_time = array_key_exists('preferred_time', $input) ? req_str($input, 'preferred_time', 8, $errors) : $row['preferred_time'];
    if ($preferred_time !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $preferred_time)) {
        $errors['preferred_time'] = 'Must be HH:mm or HH:mm:ss.';
    }
    $venue = array_key_exists('venue_or_url', $input) ? opt_str($input, 'venue_or_url', 500, $errors) : $row['venue_or_url'];
    $accessibility = array_key_exists('accessibility_note', $input) ? opt_str($input, 'accessibility_note', 1000, $errors) : $row['accessibility_note'];
    $details = array_key_exists('details', $input) ? req_str($input, 'details', 8000, $errors) : $row['details'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE appointments
         SET title = ?, meeting_type = ?, ward_id = ?, resident_id = ?, case_id = ?,
             preferred_on = ?, preferred_time = ?, venue_or_url = ?, accessibility_note = ?,
             details = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array(
        $title, $meeting_type, $ward_id, $resident_id, $case_id,
        $preferred_on, $preferred_time, $venue, $accessibility,
        $details, $auth['workspace_id'], $id
    ));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'appointment.update', 'appointment', $id, 'success');
    $stmt = $pdo->prepare(
        "SELECT a.*, w.ward_name, u.display_name AS coordinator_name,
                r.resident_ref, r.display_name AS resident_name,
                c.reference AS case_reference, c.title AS case_title
         FROM appointments a
         LEFT JOIN wards w ON w.workspace_id = a.workspace_id AND w.id = a.ward_id
         LEFT JOIN users u ON u.id = a.coordinator_user_id
         LEFT JOIN residents r ON r.workspace_id = a.workspace_id AND r.id = a.resident_id
         LEFT JOIN cases c ON c.workspace_id = a.workspace_id AND c.id = a.case_id
         WHERE a.workspace_id = ? AND a.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_appointment($updated), $updated['row_version']);
}

function handle_transition_appointment($id)
{
    $auth = require_auth();
    require_permission($auth, 'appointment.transition');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Appointment not found.');
    }

    $expected_version = get_if_match_version(true);
    $input = get_json_input();
    $errors = array();
    $action = req_enum($input, 'action', array('confirm', 'reschedule', 'attend', 'no_show', 'cancel'), $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM appointments WHERE workspace_id = ? AND id = ? LIMIT 1 FOR UPDATE");
        $stmt->execute(array($auth['workspace_id'], $id));
        $appt = $stmt->fetch();
        if (!$appt || !can_access_record_scope($auth, $appt['ward_id'], $appt['coordinator_user_id'], $appt['resident_id'])) {
            $pdo->rollBack();
            json_error(404, 'not_found', 'Appointment not found.');
        }
        check_row_version($appt['row_version'], $expected_version);

        $from = $appt['status'];
        $to = $from;
        $coord_id = $appt['coordinator_user_id'];
        $start_db = $appt['confirmed_start'];
        $end_db = $appt['confirmed_end'];
        $duration = $appt['duration_min'];
        $venue = $appt['venue_or_url'];

        if ($action === 'confirm' || $action === 'reschedule') {
            $coord_id = isset($input['coordinator_user_id']) ? req_uuid($input, 'coordinator_user_id', $errors) : (string) $coord_id;
            $start_raw = req_str($input, 'confirmed_start', 40, $errors);
            $duration = isset($input['duration_min']) ? (int) $input['duration_min'] : 30;
            if ($duration < 5 || $duration > 240) {
                $errors['duration_min'] = 'Duration must be between 5 and 240 minutes.';
            }
            if ($coord_id === '') {
                $errors['coordinator_user_id'] = 'coordinator_user_id is required to confirm a slot.';
            }
            $start_ts = strtotime($start_raw);
            if ($start_ts === false || $start_ts <= time()) {
                $errors['confirmed_start'] = 'Confirmed start must be a valid future ISO timestamp.';
            }
            if (array_key_exists('venue_or_url', $input)) {
                $venue = opt_str($input, 'venue_or_url', 500, $errors);
            }
            if (!empty($errors)) {
                $pdo->rollBack();
                json_error(422, 'invalid_field', 'Validation failed.', $errors);
            }

            $end_ts = $start_ts + ($duration * 60);
            $start_db = gmdate('Y-m-d H:i:s', $start_ts);
            $end_db = gmdate('Y-m-d H:i:s', $end_ts);

            // Atomic overlap check for the same coordinator
            $ostmt = $pdo->prepare(
                "SELECT id FROM appointments
                 WHERE workspace_id = ? AND coordinator_user_id = ? AND id <> ?
                   AND status IN ('confirmed', 'rescheduled')
                   AND confirmed_start < ? AND confirmed_end > ?
                 LIMIT 1 FOR UPDATE"
            );
            $ostmt->execute(array($auth['workspace_id'], $coord_id, $id, $end_db, $start_db));
            if ($ostmt->fetch()) {
                $pdo->rollBack();
                json_error(409, 'slot_conflict', 'The selected coordinator already has an overlapping appointment in this time slot.');
            }
            $to = ($action === 'reschedule') ? 'rescheduled' : 'confirmed';
        } elseif ($action === 'attend') {
            if (!in_array($from, array('confirmed', 'rescheduled'), true)) {
                $pdo->rollBack();
                json_error(422, 'invalid_transition', 'Only confirmed or rescheduled appointments can be marked attended.');
            }
            $to = 'attended';
        } elseif ($action === 'no_show') {
            if (!in_array($from, array('confirmed', 'rescheduled'), true)) {
                $pdo->rollBack();
                json_error(422, 'invalid_transition', 'Only confirmed or rescheduled appointments can be marked no_show.');
            }
            $to = 'no_show';
        } elseif ($action === 'cancel') {
            if (in_array($from, array('attended', 'cancelled'), true)) {
                $pdo->rollBack();
                json_error(422, 'invalid_transition', "Cannot cancel an appointment in status $from.");
            }
            $to = 'cancelled';
        }

        $pdo->prepare(
            "UPDATE appointments
             SET status = ?, coordinator_user_id = ?, confirmed_start = ?, confirmed_end = ?,
                 duration_min = ?, venue_or_url = ?, row_version = row_version + 1
             WHERE workspace_id = ? AND id = ?"
        )->execute(array($to, $coord_id, $start_db, $end_db, $duration, $venue, $auth['workspace_id'], $id));

        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'appointment.' . $action, 'appointment', $id, 'success', array(
            'from' => $from, 'to' => $to, 'confirmed_start' => $start_db,
        ));
        write_outbox($pdo, $auth['workspace_id'], 'appointment.' . $to, 'appointment', $id, 'appt.' . $id . '.v' . ($appt['row_version'] + 1), array(
            'status' => $to, 'confirmed_start' => $start_db,
        ));

        $stmt->execute(array($auth['workspace_id'], $id));
        $updated = $stmt->fetch();
        $pdo->commit();
        json_response(200, format_appointment($updated), $updated['row_version']);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_error(422, 'wrong_scope', 'Invalid coordinator_user_id for this workspace.');
    }
}
