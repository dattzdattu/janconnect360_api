<?php
// ============================================================================
// Routes: Master Registers & Translated Labels (Procedural Core PHP)
// ============================================================================

function get_valid_master_kinds()
{
    return array(
        'case_categories', 'departments', 'intake_channels', 'employment_types',
        'industries', 'skills', 'task_types', 'programme_categories',
        'work_situations', 'donor_contact_channels',
        'service_categories', 'required_documents',
    );
}

function format_master($row)
{
    return array(
        'id' => $row['id'],
        'kind' => $row['kind'],
        'code' => $row['code'],
        'label' => $row['label'],
        'localized_label' => isset($row['localized_label']) ? $row['localized_label'] : $row['label'],
        'active' => (bool) $row['active'],
        'internal_note' => $row['internal_note'],
        'settings' => json_decode($row['settings'], true),
        'row_version' => (int) $row['row_version'],
        'created_at' => to_iso_utc($row['created_at']),
        'updated_at' => to_iso_utc($row['updated_at']),
    );
}

function handle_list_masters()
{
    $auth = require_auth();
    require_permission($auth, 'master.read');

    $pdo = get_db();
    $locale = get_request_locale();
    $kind = isset($_GET['kind']) ? trim($_GET['kind']) : '';
    $q = isset($_GET['q']) ? trim($_GET['q']) : '';

    $sql = "SELECT m.*, COALESCE(ml.label, m.label) AS localized_label
            FROM master_values m
            LEFT JOIN master_labels ml
              ON ml.workspace_id = m.workspace_id AND ml.master_value_id = m.id AND ml.locale = ?
            WHERE m.workspace_id = ?";
    $params = array($locale, $auth['workspace_id']);

    if ($kind !== '') {
        if (!in_array($kind, get_valid_master_kinds(), true)) {
            json_error(422, 'invalid_field', 'Unknown master kind.');
        }
        $sql .= " AND m.kind = ?";
        $params[] = $kind;
    }
    if ($q !== '') {
        $sql .= " AND (m.label LIKE ? OR m.code LIKE ?)";
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
    }
    $sql .= " ORDER BY m.kind ASC, m.label ASC LIMIT 200";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = array();
    foreach ($stmt->fetchAll() as $r) {
        $items[] = format_master($r);
    }
    json_response(200, array('items' => $items, 'next_cursor' => null));
}

function handle_get_master($id)
{
    $auth = require_auth();
    require_permission($auth, 'master.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Master record not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM master_values WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Master record not found.');
    }
    json_response(200, format_master($row), $row['row_version']);
}

function handle_create_master()
{
    $auth = require_auth();
    require_permission($auth, 'master.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $kind = req_enum($input, 'kind', get_valid_master_kinds(), $errors);
    $label = req_str($input, 'label', 120, $errors);
    $code = isset($input['code']) && trim((string) $input['code']) !== '' ? make_slug((string) $input['code']) : make_slug($label);
    if ($code === '' || strlen($code) > 64) {
        $errors['code'] = 'Code must be 1 to 64 lowercase alphanumeric/underscore characters.';
    }
    $active = isset($input['active']) ? (int) (bool) $input['active'] : 1;
    $note = opt_str($input, 'internal_note', 1000, $errors);
    $settings = isset($input['settings']) && is_array($input['settings']) ? $input['settings'] : array();
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            "INSERT INTO master_values (workspace_id, kind, code, label, active, internal_note, settings)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        )->execute(array($auth['workspace_id'], $kind, $code, $label, $active, $note, json_encode($settings)));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'master.create', 'master_value', $id, 'success', array(
            'kind' => $kind, 'code' => $code,
        ));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'A master value with this kind and code already exists.');
        }
        throw $e;
    }

    $stmt = $pdo->prepare("SELECT * FROM master_values WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, format_master($row), $row['row_version']);
}

function handle_update_master($id)
{
    $auth = require_auth();
    require_permission($auth, 'master.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Master record not found.');
    }

    $expected_version = get_if_match_version(true);
    $input = get_json_input();
    $errors = array();

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM master_values WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Master record not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $label = array_key_exists('label', $input) ? req_str($input, 'label', 120, $errors) : $row['label'];
    $active = array_key_exists('active', $input) ? (int) (bool) $input['active'] : (int) $row['active'];
    $note = array_key_exists('internal_note', $input) ? opt_str($input, 'internal_note', 1000, $errors) : $row['internal_note'];
    $settings = array_key_exists('settings', $input) && is_array($input['settings']) ? json_encode($input['settings']) : $row['settings'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE master_values SET label = ?, active = ?, internal_note = ?, settings = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($label, $active, $note, $settings, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'master.update', 'master_value', $id, 'success', array(
        'active' => (bool) $active,
    ));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, format_master($updated), $updated['row_version']);
}

function handle_create_master_label()
{
    $auth = require_auth();
    require_permission($auth, 'master.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $master_value_id = req_uuid($input, 'master_value_id', $errors);
    $locale = req_enum($input, 'locale', get_enabled_locales(), $errors);
    $label = req_str($input, 'label', 120, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    try {
        $pdo->prepare(
            "INSERT INTO master_labels (workspace_id, master_value_id, locale, label)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE label = VALUES(label), row_version = row_version + 1"
        )->execute(array($auth['workspace_id'], $master_value_id, $locale, $label));
    } catch (PDOException $e) {
        json_error(422, 'wrong_scope', 'Invalid master_value_id for this workspace.');
    }

    $stmt = $pdo->prepare("SELECT * FROM master_labels WHERE workspace_id = ? AND master_value_id = ? AND locale = ?");
    $stmt->execute(array($auth['workspace_id'], $master_value_id, $locale));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_list_master_labels()
{
    $auth = require_auth();
    require_permission($auth, 'master.read');

    $pdo = get_db();
    $sql = "SELECT * FROM master_labels WHERE workspace_id = ?";
    $params = array($auth['workspace_id']);
    if (isset($_GET['master_value_id']) && is_valid_uuid($_GET['master_value_id'])) {
        $sql .= " AND master_value_id = ?";
        $params[] = $_GET['master_value_id'];
    }
    $sql .= " ORDER BY locale ASC LIMIT 200";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}
