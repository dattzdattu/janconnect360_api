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

// --- Electoral Roll Direct PDF Import (Polling Station Master + Citizens) ---
function handle_import_electoral_roll()
{
    $auth = require_auth();
    if (!has_permission($auth, 'source.apply') && !has_permission($auth, 'platform.workspace')) {
        json_error(403, 'forbidden', 'You do not have permission to import electoral roll data.');
    }

    $input = get_json_input();
    $errors = array();
    $target_ws_id = isset($input['workspace_id']) && is_valid_uuid($input['workspace_id'])
        ? (int) $input['workspace_id']
        : (int) $auth['workspace_id'];

    if ($target_ws_id !== (int) $auth['workspace_id'] && !has_permission($auth, 'platform.workspace')) {
        json_error(403, 'forbidden', 'Only platform admins can import into another constituency.');
    }

    $part_no = trim((string) ($input['part_no'] ?? ''));
    if ($part_no === '') {
        $errors['part_no'] = 'Part number is required.';
    }
    $booth_name = req_str($input, 'booth_name', 160, $errors);
    $station_address = opt_str($input, 'station_address', 255, $errors);
    $village_city = opt_str($input, 'village_city', 120, $errors);
    $taluka = opt_str($input, 'taluka', 120, $errors);
    $district = opt_str($input, 'district', 120, $errors);
    $state = opt_str($input, 'state', 120, $errors);
    $pin = opt_str($input, 'pin', 6, $errors);
    $eligible_total = isset($input['eligible_total']) ? max(0, (int) $input['eligible_total']) : 0;
    $rows = isset($input['rows']) && is_array($input['rows']) ? $input['rows'] : array();
    if (empty($rows)) {
        $errors['rows'] = 'At least one elector row is required.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $wchk = $pdo->prepare("SELECT id, default_locale FROM workspaces WHERE id = ? AND status <> 'archived' LIMIT 1");
    $wchk->execute(array($target_ws_id));
    $ws = $wchk->fetch();
    if (!$ws) {
        json_error(404, 'not_found', 'Target constituency workspace not found.');
    }

    $part_num_clean = preg_replace('/[^0-9A-Za-z]/', '', $part_no);
    $ward_code = 'W-' . str_pad($part_num_clean, 2, '0', STR_PAD_LEFT);
    $part_code = 'P-' . str_pad($part_num_clean, 3, '0', STR_PAD_LEFT);
    $ward_name = 'Part ' . $part_num_clean . ($village_city ? ' — ' . ucwords(strtolower($village_city)) : '');

    $pdo->beginTransaction();
    try {
        // 1. Find or create Ward (using Part No. as Ward)
        $wstmt = $pdo->prepare("SELECT id FROM wards WHERE workspace_id = ? AND ward_code = ? LIMIT 1");
        $wstmt->execute(array($target_ws_id, $ward_code));
        $ward = $wstmt->fetch();
        if ($ward) {
            $ward_id = (int) $ward['id'];
        } else {
            $pdo->prepare(
                "INSERT INTO geography_nodes (workspace_id, parent_id, node_type, code, name, active)
                 VALUES (?, NULL, 'ward', ?, ?, 1)
                 ON DUPLICATE KEY UPDATE name = VALUES(name)"
            )->execute(array($target_ws_id, $ward_code, $ward_name));
            $gn = $pdo->prepare("SELECT id FROM geography_nodes WHERE workspace_id = ? AND code = ? LIMIT 1");
            $gn->execute(array($target_ws_id, $ward_code));
            $geo_ward_id = (int) $gn->fetchColumn();

            $pdo->prepare(
                "INSERT INTO wards (workspace_id, geography_id, ward_code, ward_name, population_total)
                 VALUES (?, ?, ?, ?, ?)"
            )->execute(array($target_ws_id, $geo_ward_id, $ward_code, $ward_name, $eligible_total));
            $ward_id = (int) $pdo->lastInsertId();
        }

        // 2. Find or create Polling Station master (polling_parts)
        $pstmt = $pdo->prepare("SELECT id FROM polling_parts WHERE workspace_id = ? AND part_code = ? LIMIT 1");
        $pstmt->execute(array($target_ws_id, $part_code));
        $pp = $pstmt->fetch();
        $pp_created = false;
        if ($pp) {
            $polling_part_id = (int) $pp['id'];
            $pdo->prepare(
                "UPDATE polling_parts
                 SET booth_name = ?, village_city = ?, taluka = ?, district = ?, state = ?, pin = ?, station_address = ?, eligible_total = ?, row_version = row_version + 1
                 WHERE workspace_id = ? AND id = ?"
            )->execute(array(
                $booth_name, $village_city, $taluka, $district, $state, $pin, $station_address,
                $eligible_total ?: count($rows), $target_ws_id, $polling_part_id
            ));
        } else {
            $pdo->prepare(
                "INSERT INTO geography_nodes (workspace_id, parent_id, node_type, code, name, active)
                 VALUES (?, NULL, 'polling_part', ?, ?, 1)
                 ON DUPLICATE KEY UPDATE name = VALUES(name)"
            )->execute(array($target_ws_id, $part_code, $booth_name));
            $gnp = $pdo->prepare("SELECT id FROM geography_nodes WHERE workspace_id = ? AND code = ? LIMIT 1");
            $gnp->execute(array($target_ws_id, $part_code));
            $geo_pp_id = (int) $gnp->fetchColumn();

            $pdo->prepare(
                "INSERT INTO polling_parts
                 (workspace_id, geography_id, ward_id, part_code, booth_name, village_city, taluka, district, state, pin, station_address, eligible_total, active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)"
            )->execute(array(
                $target_ws_id, $geo_pp_id, $ward_id, $part_code, $booth_name,
                $village_city, $taluka, $district, $state, $pin, $station_address,
                $eligible_total ?: count($rows)
            ));
            $polling_part_id = (int) $pdo->lastInsertId();
            $pp_created = true;
        }

        // 3. Upsert Citizens into residents
        $inserted = 0;
        $updated = 0;
        $findEpic = $pdo->prepare("SELECT id FROM residents WHERE workspace_id = ? AND epic_number = ? LIMIT 1");
        $insRes = $pdo->prepare(
            "INSERT INTO residents
             (workspace_id, resident_ref, display_name, ward_id, polling_part_id, section_name, preferred_locale,
              status, gender_code, relation_type, relative_name, age, age_band, address, house_number, pin,
              identity_status, epic_number)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, ?, ?, ?, ?, ?, ?, 'verified', ?)"
        );
        $updRes = $pdo->prepare(
            "UPDATE residents
             SET display_name = ?, ward_id = ?, polling_part_id = ?, section_name = ?,
                 gender_code = ?, relation_type = ?, relative_name = ?, age = ?, age_band = ?,
                 address = ?, house_number = ?, pin = ?, row_version = row_version + 1
             WHERE workspace_id = ? AND id = ?"
        );

        $findHh = $pdo->prepare(
            "SELECT id FROM households WHERE workspace_id = ? AND ward_id = ? AND (label = ? OR label LIKE CONCAT('House ', ?, ' ·%')) LIMIT 1"
        );
        $insHh = $pdo->prepare(
            "INSERT INTO households (workspace_id, household_ref, label, ward_id, landmark, verification_status, office_note)
             VALUES (?, ?, ?, ?, ?, 'unverified', ?)"
        );
        $findHhMem = $pdo->prepare(
            "SELECT id FROM household_members WHERE workspace_id = ? AND household_id = ? AND resident_id = ? AND valid_to IS NULL LIMIT 1"
        );
        $countHhMem = $pdo->prepare(
            "SELECT COUNT(*) FROM household_members WHERE workspace_id = ? AND household_id = ? AND valid_to IS NULL"
        );
        $insHhMem = $pdo->prepare(
            "INSERT INTO household_members (workspace_id, household_id, resident_id, relationship_code)
             VALUES (?, ?, ?, ?)"
        );
        $hhCache = array();
        $hh_created = 0;

        foreach ($rows as $r) {
            $name = trim((string) ($r['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $epic = strtoupper(trim((string) ($r['epic'] ?? '')));
            $epic_val = $epic !== '' ? substr($epic, 0, 20) : null;
            $g = strtolower(trim((string) ($r['gender'] ?? '')));
            $gender_code = ($g === 'female') ? 'female' : (($g === 'male') ? 'male' : (($g !== '') ? 'nonbinary' : null));
            $age_val = isset($r['age']) && is_numeric($r['age']) ? max(0, min(150, (int) $r['age'])) : null;
            $age_band = null;
            if ($age_val !== null) {
                $age_band = ($age_val < 18) ? '0-17' : (($age_val < 30) ? '18-29' : (($age_val < 45) ? '30-44' : (($age_val < 60) ? '45-59' : '60+')));
            }
            $rel_raw = strtolower(trim((string) ($r['relation_type'] ?? '')));
            $relation_type = in_array($rel_raw, array('father', 'husband', 'mother', 'other'), true) ? $rel_raw : null;
            $relative_name = isset($r['relative_name']) && trim((string) $r['relative_name']) !== '' ? substr(trim((string) $r['relative_name']), 0, 160) : null;
            $house_no = isset($r['house_number']) && trim((string) $r['house_number']) !== '' ? substr(trim((string) $r['house_number']), 0, 60) : null;
            $section = isset($r['section_name']) && trim((string) $r['section_name']) !== '' ? substr(trim((string) $r['section_name']), 0, 160) : null;
            $addr_parts = array_filter(array($house_no ? 'H.No. ' . $house_no : null, $section, $village_city));
            $address = !empty($addr_parts) ? substr(implode(', ', $addr_parts), 0, 500) : null;

            $existing_id = null;
            if ($epic_val !== null) {
                $findEpic->execute(array($target_ws_id, $epic_val));
                $existing_id = $findEpic->fetchColumn();
            }

            if ($existing_id) {
                $res_id = (int) $existing_id;
                $updRes->execute(array(
                    substr($name, 0, 160), $ward_id, $polling_part_id, $section,
                    $gender_code, $relation_type, $relative_name, $age_val, $age_band,
                    $address, $house_no, $pin, $target_ws_id, $res_id
                ));
                $updated++;
            } else {
                $ref = generate_ref('RES');
                $insRes->execute(array(
                    $target_ws_id, $ref, substr($name, 0, 160), $ward_id, $polling_part_id, $section,
                    $ws['default_locale'] ?: 'en', $gender_code, $relation_type, $relative_name,
                    $age_val, $age_band, $address, $house_no, $pin, $epic_val
                ));
                $res_id = (int) $pdo->lastInsertId();
                $inserted++;
            }

            // Auto-group into Household by normalized house_number within this ward/polling part
            if ($house_no !== null) {
                $hKey = strtoupper(trim($house_no));
                if (!isset($hhCache[$hKey])) {
                    $hhLabel = substr('House ' . $house_no . ($section ? ' · ' . $section : ($village_city ? ' · ' . $village_city : '')), 0, 160);
                    $findHh->execute(array($target_ws_id, $ward_id, $hhLabel, $house_no));
                    $hhId = $findHh->fetchColumn();
                    if (!$hhId) {
                        $insHh->execute(array(
                            $target_ws_id,
                            generate_ref('HH'),
                            $hhLabel,
                            $ward_id,
                            substr($section ?: ($village_city ?: ''), 0, 200) ?: null,
                            'Auto-grouped from Electoral Roll ' . $part_code
                        ));
                        $hhId = (int) $pdo->lastInsertId();
                        $hh_created++;
                    }
                    $hhCache[$hKey] = (int) $hhId;
                }
                $hhId = $hhCache[$hKey];
                $findHhMem->execute(array($target_ws_id, $hhId, $res_id));
                if (!$findHhMem->fetchColumn()) {
                    $countHhMem->execute(array($target_ws_id, $hhId));
                    $existingMembers = (int) $countHhMem->fetchColumn();
                    $relCode = ($existingMembers === 0) ? 'head' : (($relation_type === 'husband') ? 'spouse' : 'member');
                    $insHhMem->execute(array($target_ws_id, $hhId, $res_id, $relCode));
                }
            }
        }

        write_audit($pdo, $target_ws_id, $auth['user_id'], 'import.electoral_roll', 'polling_part', $polling_part_id, 'success', array(
            'part_code' => $part_code, 'inserted' => $inserted, 'updated' => $updated, 'households_created' => $hh_created,
        ));
        $pdo->commit();

        json_response(201, array(
            'workspace_id' => $target_ws_id,
            'ward_id' => $ward_id,
            'ward_code' => $ward_code,
            'polling_part_id' => $polling_part_id,
            'part_code' => $part_code,
            'booth_name' => $booth_name,
            'polling_station_created' => $pp_created,
            'inserted' => $inserted,
            'updated' => $updated,
            'households_created' => $hh_created,
        ));
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
