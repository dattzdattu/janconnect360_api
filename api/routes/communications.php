<?php
// ============================================================================
// Routes: Campaigns & Delivery Simulator (Procedural Core PHP)
// Note: Simulation mode never invokes any external SMS/WhatsApp/Email provider.
// ============================================================================

function handle_list_campaigns()
{
    $auth = require_auth();
    require_permission($auth, 'campaign.read');

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM campaigns WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->execute(array($auth['workspace_id']));
    $items = $stmt->fetchAll();
    foreach ($items as &$it) {
        $it['channels'] = json_decode($it['channels'], true);
    }
    json_response(200, array('items' => $items, 'next_cursor' => null));
}

function handle_create_campaign()
{
    $auth = require_auth();
    require_permission($auth, 'campaign.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $ward_id = opt_uuid($input, 'ward_id', $errors);
    $locale = isset($input['locale']) ? req_enum($input, 'locale', get_enabled_locales(), $errors) : $auth['workspace_default_locale'];
    $channels = isset($input['channels']) && is_array($input['channels']) ? array_values(array_unique($input['channels'])) : array();
    if (empty($channels)) {
        $errors['channels'] = 'At least one delivery channel is required.';
    }
    $scheduled_raw = req_str($input, 'scheduled_at', 40, $errors);
    $sched_ts = strtotime($scheduled_raw);
    if ($sched_ts === false) {
        $errors['scheduled_at'] = 'Must be a valid ISO timestamp.';
    }
    $notice_type = req_str($input, 'notice_type', 64, $errors);
    $message = req_str($input, 'message', 8000, $errors);
    $service_url = opt_str($input, 'service_url', 2048, $errors);
    if ($service_url !== null && stripos($service_url, 'https://') !== 0) {
        $errors['service_url'] = 'service_url must use HTTPS.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $pdo->prepare(
        "INSERT INTO campaigns (id, workspace_id, title, ward_id, locale, channels, scheduled_at, notice_type, service_url, message, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')"
    )->execute(array(
        $id, $auth['workspace_id'], $title, $ward_id, $locale, json_encode($channels),
        gmdate('Y-m-d H:i:s', $sched_ts), $notice_type, $service_url, $message,
    ));

    $stmt = $pdo->prepare("SELECT * FROM campaigns WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    $row['channels'] = json_decode($row['channels'], true);
    json_response(201, $row, $row['row_version']);
}

function handle_preview_campaign($id)
{
    $auth = require_auth();
    require_permission($auth, 'campaign.write');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Campaign not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM campaigns WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $camp = $stmt->fetch();
    if (!$camp) {
        json_error(404, 'not_found', 'Campaign not found.');
    }

    // Count residents with active outreach consent
    $sql = "SELECT COUNT(DISTINCT r.id) AS eligible
            FROM residents r
            INNER JOIN consents c
              ON c.workspace_id = r.workspace_id AND c.resident_id = r.id
             AND c.purpose = 'outreach' AND c.decision = 'granted'
            WHERE r.workspace_id = ? AND r.status = 'active'";
    $params = array($auth['workspace_id']);
    if ($camp['ward_id'] !== null) {
        $sql .= " AND r.ward_id = ?";
        $params[] = $camp['ward_id'];
    }
    $estmt = $pdo->prepare($sql);
    $estmt->execute($params);
    $eligible = (int) $estmt->fetch()['eligible'];

    json_response(200, array(
        'campaign_id' => $id,
        'channels' => json_decode($camp['channels'], true),
        'eligible_recipients' => $eligible,
        'note' => 'Counts reflect residents with granted outreach consent in scope.',
    ));
}

function handle_run_delivery_simulation()
{
    $auth = require_auth();
    require_permission($auth, 'campaign.simulate');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $channel = req_enum($input, 'channel', array('email', 'sms', 'whatsapp', 'in_app'), $errors);
    $scenario = isset($input['scenario']) ? req_str($input, 'scenario', 64, $errors) : 'synthetic_ok';
    $message_text = req_str($input, 'message_text', 2000, $errors);
    $campaign_id = opt_uuid($input, 'campaign_id', $errors);
    $reference = opt_str($input, 'reference', 100, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $id = generate_uuid();
    $delivery_key = 'sim:' . $id;
    $status = ($scenario === 'synthetic_fail') ? 'failed' : 'delivered';
    $failure_code = ($status === 'failed') ? 'SIMULATED_ERROR' : null;

    $pdo->prepare(
        "INSERT INTO delivery_attempts
         (id, workspace_id, campaign_id, channel, mode, scenario, reference, message_text,
          provider_message_id, attempt_no, delivery_key, status, failure_code)
         VALUES (?, ?, ?, ?, 'simulation', ?, ?, ?, ?, 1, ?, ?, ?)"
    )->execute(array(
        $id, $auth['workspace_id'], $campaign_id, $channel, $scenario, $reference,
        $message_text, 'sim-' . substr(bin2hex(random_bytes(6)), 0, 12), $delivery_key, $status, $failure_code,
    ));

    $stmt = $pdo->prepare("SELECT * FROM delivery_attempts WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    json_response(201, $stmt->fetch());
}

function handle_list_delivery_attempts()
{
    $auth = require_auth();
    require_permission($auth, 'campaign.read');

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM delivery_attempts WHERE workspace_id = ? ORDER BY created_at DESC LIMIT 100");
    $stmt->execute(array($auth['workspace_id']));
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}
