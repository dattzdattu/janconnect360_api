<?php
// ============================================================================
// Routes: Notices, Translations & Citizen Inbox (Procedural Core PHP)
// ============================================================================

function handle_list_notices()
{
    $auth = require_auth();
    require_permission($auth, 'notice.read');

    $pdo = get_db();
    $sql = "SELECT n.*, w.ward_name FROM notices n
            LEFT JOIN wards w ON w.workspace_id = n.workspace_id AND w.id = n.ward_id
            WHERE n.workspace_id = ?";
    $params = array($auth['workspace_id']);
    if (isset($_GET['status']) && $_GET['status'] !== '') {
        $sql .= " AND n.status = ?";
        $params[] = trim($_GET['status']);
    }
    $sql .= " ORDER BY n.publish_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_notice()
{
    $auth = require_auth();
    require_permission($auth, 'notice.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $category = req_str($input, 'category', 64, $errors);
    $ward_id = opt_uuid($input, 'ward_id', $errors);
    $locale = isset($input['locale']) ? req_enum($input, 'locale', get_enabled_locales(), $errors) : $auth['workspace_default_locale'];
    $publish_raw = req_str($input, 'publish_at', 40, $errors);
    $pub_ts = strtotime($publish_raw);
    if ($pub_ts === false) {
        $errors['publish_at'] = 'Must be a valid ISO timestamp.';
    }
    $repeat_rule = isset($input['repeat_rule']) ? req_enum($input, 'repeat_rule', array('none', 'daily', 'weekly', 'monthly'), $errors) : 'none';
    $repeat_until = opt_str($input, 'repeat_until', 10, $errors);
    if ($repeat_rule !== 'none' && $repeat_until === null) {
        $errors['repeat_until'] = 'repeat_until is required for recurring notices.';
    }
    $message = req_str($input, 'message', 8000, $errors);
    $youtube_url = opt_str($input, 'youtube_url', 2048, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO notices
         (id, workspace_id, title, category, ward_id, locale, publish_at, repeat_rule, repeat_until, message, youtube_url, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')"
    )->execute(array(
        $id, $auth['workspace_id'], $title, $category, $ward_id, $locale,
        gmdate('Y-m-d H:i:s', $pub_ts), $repeat_rule, $repeat_until, $message, $youtube_url,
    ));

    $stmt = $pdo->prepare("SELECT * FROM notices WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_upsert_notice_translation($notice_id)
{
    $auth = require_auth();
    require_permission($auth, 'notice.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($notice_id)) {
        json_error(404, 'not_found', 'Notice not found.');
    }

    $input = get_json_input();
    $errors = array();
    $locale = req_enum($input, 'locale', get_enabled_locales(), $errors);
    $title = req_str($input, 'title', 160, $errors);
    $message = req_str($input, 'message', 8000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    try {
        $pdo->prepare(
            "INSERT INTO notice_translations (id, workspace_id, notice_id, locale, title, message)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE title = VALUES(title), message = VALUES(message), row_version = row_version + 1"
        )->execute(array($id, $auth['workspace_id'], $notice_id, $locale, $title, $message));
    } catch (PDOException $e) {
        json_error(404, 'not_found', 'Notice not found.');
    }

    $stmt = $pdo->prepare("SELECT * FROM notice_translations WHERE workspace_id = ? AND notice_id = ? AND locale = ?");
    $stmt->execute(array($auth['workspace_id'], $notice_id, $locale));
    $row = $stmt->fetch();
    json_response(200, $row, $row['row_version']);
}

function handle_publish_notice($id)
{
    $auth = require_auth();
    require_permission($auth, 'notice.publish');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Notice not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM notices WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $notice = $stmt->fetch();
    if (!$notice) {
        json_error(404, 'not_found', 'Notice not found.');
    }
    check_row_version($notice['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $action = req_enum($input, 'action', array('publish', 'schedule', 'withdraw'), $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    if ($action === 'withdraw') {
        $pdo->prepare("UPDATE notices SET status = 'withdrawn', row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
            ->execute(array($auth['workspace_id'], $id));
        $pdo->prepare("UPDATE notice_occurrences SET status = 'cancelled' WHERE workspace_id = ? AND notice_id = ? AND status = 'pending'")
            ->execute(array($auth['workspace_id'], $id));
    } else {
        $new_status = ($action === 'schedule') ? 'scheduled' : 'published';
        $occ_status = ($action === 'schedule') ? 'pending' : 'published';
        $pdo->prepare("UPDATE notices SET status = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
            ->execute(array($new_status, $auth['workspace_id'], $id));
        $pdo->prepare(
            "INSERT INTO notice_occurrences (id, workspace_id, notice_id, occurs_at, status)
             VALUES (?, ?, ?, ?, ?)"
        )->execute(array(generate_uuid(), $auth['workspace_id'], $id, $notice['publish_at'], $occ_status));
    }
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'notice.' . $action, 'notice', $id, 'success');
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, $updated, $updated['row_version']);
}

function handle_get_my_notifications()
{
    $auth = require_auth();
    $locale = get_request_locale();
    $pdo = get_db();

    $stmt = $pdo->prepare(
        "SELECT o.id AS occurrence_id, o.occurs_at, n.id AS notice_id, n.category, n.ward_id,
                COALESCE(nt.title, n.title) AS title,
                COALESCE(nt.message, n.message) AS message,
                (nr.id IS NOT NULL) AS is_read
         FROM notice_occurrences o
         INNER JOIN notices n ON n.workspace_id = o.workspace_id AND n.id = o.notice_id
         LEFT JOIN notice_translations nt
           ON nt.workspace_id = n.workspace_id AND nt.notice_id = n.id AND nt.locale = ?
         LEFT JOIN notification_reads nr
           ON nr.workspace_id = o.workspace_id AND nr.notice_occurrence_id = o.id AND nr.user_id = ?
         WHERE o.workspace_id = ? AND o.status = 'published' AND n.status = 'published'
         ORDER BY o.occurs_at DESC LIMIT 50"
    );
    $stmt->execute(array($locale, $auth['user_id'], $auth['workspace_id']));
    $items = $stmt->fetchAll();
    foreach ($items as &$it) {
        $it['is_read'] = (bool) $it['is_read'];
        $it['occurs_at'] = to_iso_utc($it['occurs_at']);
    }
    json_response(200, array('items' => $items, 'locale' => $locale));
}

function handle_mark_notifications_read()
{
    $auth = require_auth();
    $input = get_json_input();
    $pdo = get_db();

    $mark_all = isset($input['mark_all']) && $input['mark_all'];
    $ids = isset($input['occurrence_ids']) && is_array($input['occurrence_ids']) ? $input['occurrence_ids'] : array();

    $istmt = $pdo->prepare(
        "INSERT IGNORE INTO notification_reads (id, workspace_id, notice_occurrence_id, user_id)
         VALUES (?, ?, ?, ?)"
    );
    if ($mark_all) {
        $qstmt = $pdo->prepare("SELECT id FROM notice_occurrences WHERE workspace_id = ? AND status = 'published'");
        $qstmt->execute(array($auth['workspace_id']));
        foreach ($qstmt->fetchAll() as $r) {
            $istmt->execute(array(generate_uuid(), $auth['workspace_id'], $r['id'], $auth['user_id']));
        }
    } else {
        foreach ($ids as $oid) {
            if (is_valid_uuid($oid)) {
                $istmt->execute(array(generate_uuid(), $auth['workspace_id'], strtolower($oid), $auth['user_id']));
            }
        }
    }

    $ustmt = $pdo->prepare(
        "SELECT COUNT(*) AS unread_count
         FROM notice_occurrences o
         LEFT JOIN notification_reads nr
           ON nr.workspace_id = o.workspace_id AND nr.notice_occurrence_id = o.id AND nr.user_id = ?
         WHERE o.workspace_id = ? AND o.status = 'published' AND nr.id IS NULL"
    );
    $ustmt->execute(array($auth['user_id'], $auth['workspace_id']));
    json_response(200, array('unread_count' => (int) $ustmt->fetch()['unread_count']));
}
