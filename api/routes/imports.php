<?php
// ============================================================================
// Routes: Data Feeds / Import Batches, Report Exports & Webhooks
// ============================================================================

// --- Source Connectors ---
function handle_list_source_connectors()
{
    $auth = require_auth();
    require_permission($auth, 'source.read');
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM source_connectors WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_source_connector()
{
    $auth = require_auth();
    require_permission($auth, 'source.configure');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $source_type = req_enum($input, 'source_type', array('census', 'electoral_roll', 'birth', 'death'), $errors);
    $geography_id = req_uuid($input, 'geography_id', $errors);
    $label = req_str($input, 'label', 160, $errors);
    $update_mode = isset($input['update_mode']) ? req_enum($input, 'update_mode', array('manual', 'schedule', 'event'), $errors) : 'manual';
    $mode = isset($input['mode']) ? req_enum($input, 'mode', array('simulation', 'production'), $errors) : 'simulation';
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO source_connectors (id, workspace_id, source_type, geography_id, update_mode, label, enabled, mode)
         VALUES (?, ?, ?, ?, ?, ?, 1, ?)"
    )->execute(array($id, $auth['workspace_id'], $source_type, $geography_id, $update_mode, $label, $mode));

    $stmt = $pdo->prepare("SELECT * FROM source_connectors WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

// --- Import Batches (Staging -> Independent Review -> Apply) ---
function handle_list_import_batches()
{
    $auth = require_auth();
    require_permission($auth, 'source.read');
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM import_batches WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_create_import_batch()
{
    $auth = require_auth();
    require_permission($auth, 'source.stage');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $source_type = req_enum($input, 'source_type', array('census', 'electoral_roll', 'birth', 'death'), $errors);
    $geography_id = req_uuid($input, 'geography_id', $errors);
    $release_ref = req_str($input, 'release_reference', 160, $errors);
    $issued_on = req_str($input, 'issued_on', 10, $errors);
    $intent = isset($input['intent']) ? req_enum($input, 'intent', array('snapshot', 'incremental', 'correction', 'reconciliation'), $errors) : 'snapshot';
    $rows = isset($input['rows']) && is_array($input['rows']) ? $input['rows'] : array();
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $fingerprint = hash('sha256', $source_type . '|' . $geography_id . '|' . $release_ref . '|' . json_encode($rows));

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO import_batches
             (id, workspace_id, source_type, geography_id, release_reference, issued_on, intent, fingerprint, status, staged_by_user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'in_review', ?)"
        )->execute(array($id, $auth['workspace_id'], $source_type, $geography_id, $release_ref, $issued_on, $intent, $fingerprint, $auth['user_id']));

        $rstmt = $pdo->prepare(
            "INSERT INTO import_rows (id, workspace_id, batch_id, row_number, source_reference, status, staging_payload, error_codes)
             VALUES (?, ?, ?, ?, ?, 'valid', ?, '[]')"
        );
        $num = 1;
        foreach ($rows as $r) {
            if (!is_array($r)) {
                continue;
            }
            $sref = isset($r['source_reference']) ? substr((string) $r['source_reference'], 0, 120) : null;
            $rstmt->execute(array(generate_uuid(), $auth['workspace_id'], $id, $num++, $sref, json_encode($r)));
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'An identical import batch fingerprint has already been staged.');
        }
        throw $e;
    }

    $stmt = $pdo->prepare("SELECT * FROM import_batches WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(202, $row, $row['row_version']);
}

function handle_list_import_rows($batch_id)
{
    $auth = require_auth();
    require_permission($auth, 'source.review');
    if (!is_valid_uuid($batch_id)) {
        json_error(404, 'not_found', 'Import batch not found.');
    }
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM import_rows WHERE workspace_id = ? AND batch_id = ? ORDER BY row_number ASC LIMIT 200");
    $stmt->execute(array($auth['workspace_id'], $batch_id));
    $items = $stmt->fetchAll();
    foreach ($items as &$it) {
        $it['staging_payload'] = json_decode($it['staging_payload'], true);
        $it['error_codes'] = json_decode($it['error_codes'], true);
    }
    json_response(200, array('items' => $items, 'next_cursor' => null));
}

function handle_decide_import_batch($id)
{
    $auth = require_auth();
    require_permission($auth, 'source.review');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Import batch not found.');
    }

    $input = get_json_input();
    $errors = array();
    $decision = req_enum($input, 'decision', array('approved', 'rejected'), $errors);
    $note = opt_str($input, 'review_note', 4000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM import_batches WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $batch = $stmt->fetch();
    if (!$batch) {
        json_error(404, 'not_found', 'Import batch not found.');
    }
    // Maker-checker rule: stager cannot approve their own batch
    if ($decision === 'approved' && $batch['staged_by_user_id'] === $auth['user_id']) {
        json_error(403, 'independent_review_required', 'A different reviewer must approve this import batch.');
    }

    $pdo->prepare(
        "UPDATE import_batches SET status = ?, reviewer_user_id = ?, review_note = ?, reviewed_at = UTC_TIMESTAMP(), row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($decision, $auth['user_id'], $note, $auth['workspace_id'], $id));

    $stmt->execute(array($auth['workspace_id'], $id));
    json_response(200, $stmt->fetch());
}

function handle_apply_import_batch($id)
{
    $auth = require_auth();
    require_permission($auth, 'source.apply');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Import batch not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM import_batches WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $batch = $stmt->fetch();
    if (!$batch || $batch['status'] !== 'approved') {
        json_error(422, 'invalid_transition', 'Only approved import batches can be applied.');
    }

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE import_rows SET status = 'applied' WHERE workspace_id = ? AND batch_id = ? AND status = 'valid'")
        ->execute(array($auth['workspace_id'], $id));
    $pdo->prepare("UPDATE import_batches SET status = 'applied', applied_at = UTC_TIMESTAMP(), row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'import_batch.apply', 'import_batch', $id, 'success');
    $pdo->commit();

    $stmt->execute(array($auth['workspace_id'], $id));
    json_response(202, $stmt->fetch());
}

// --- Report Exports ---
function handle_list_report_exports()
{
    $auth = require_auth();
    require_permission($auth, 'report.read');
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM report_exports WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute(array($auth['workspace_id']));
    $items = $stmt->fetchAll();
    foreach ($items as &$it) {
        $it['filters'] = json_decode($it['filters'], true);
    }
    json_response(200, array('items' => $items, 'next_cursor' => null));
}

function handle_create_report_export()
{
    $auth = require_auth();
    require_permission($auth, 'report.export');

    $input = get_json_input();
    $errors = array();
    $report_code = req_str($input, 'report_code', 64, $errors);
    $format = isset($input['format']) ? req_enum($input, 'format', array('csv', 'pdf'), $errors) : 'csv';
    $filters = isset($input['filters']) && is_array($input['filters']) ? $input['filters'] : array();
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $expires = gmdate('Y-m-d H:i:s', time() + 86400);
    $pdo->prepare(
        "INSERT INTO report_exports (id, workspace_id, report_code, requested_by_user_id, format, filters, status, expires_at)
         VALUES (?, ?, ?, ?, ?, ?, 'ready', ?)"
    )->execute(array($id, $auth['workspace_id'], $report_code, $auth['user_id'], $format, json_encode($filters), $expires));

    $stmt = $pdo->prepare("SELECT * FROM report_exports WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    $row['filters'] = json_decode($row['filters'], true);
    json_response(202, $row);
}

// --- Deduplicated Webhooks ---
function handle_webhook_receive($provider)
{
    $input = get_json_input();
    $event_id = isset($input['event_id']) ? substr(trim((string) $input['event_id']), 0, 180) : bin2hex(random_bytes(8));
    $event_type = isset($input['event_type']) ? substr(trim((string) $input['event_type']), 0, 100) : 'callback';

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT IGNORE INTO provider_events (id, provider, external_event_id, event_type, processing_status)
         VALUES (?, ?, ?, ?, 'received')"
    )->execute(array($id, substr($provider, 0, 80), $event_id, $event_type));

    json_response(202, array('provider' => $provider, 'event_id' => $event_id, 'status' => 'received'));
}
