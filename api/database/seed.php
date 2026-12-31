<?php
// ============================================================================
// InfiJanConnect360 — Demo Seed Script (Procedural Core PHP, CLI Only)
// Run: php api/database/seed.php
// ============================================================================

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('This script must be run from the command line.');
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/helpers.php';

$pdo = get_db();

// Check if demo workspace already exists
$chk = $pdo->prepare("SELECT id FROM workspaces WHERE slug = 'panaji-demo' LIMIT 1");
$chk->execute();
if ($chk->fetch()) {
    echo "Demo workspace 'panaji-demo' already exists. Skipping seed.\n";
    exit(0);
}

$demo_pass_hash = password_hash('Password@123', PASSWORD_DEFAULT);

$pdo->beginTransaction();
try {
    // 1. Workspace
    $public_contact = json_encode(array(
        'phone' => '+91-832-2420000',
        'email' => 'office@panaji-demo.example',
        'address' => 'Constituency Office, Near Municipal Garden, Panaji, Goa 403001',
        'hours' => 'Mon-Fri 09:30-17:30 IST',
    ));
    $pdo->prepare(
        "INSERT INTO workspaces
         (slug, name, assembly_name, assembly_code, state_name, district_name, local_body,
          representative_name, ward_target, polling_part_target, default_locale, timezone, status, public_enabled, public_contact)
         VALUES ('panaji-demo', 'Panaji Constituency Office (Demo)', 'Panaji', 'GA-11', 'Goa', 'North Goa',
                 'Corporation of the City of Panaji', 'Sample Representative', 30, 120, 'en', 'Asia/Kolkata', 'active', 1, ?)"
    )->execute(array($public_contact));
    $ws_id = (int) $pdo->lastInsertId();

    // 2. Geography hierarchy (State -> District -> Assembly -> 2 Wards -> 2 Polling Parts)
    $gstmt = $pdo->prepare(
        "INSERT INTO geography_nodes (workspace_id, parent_id, node_type, code, name, active)
         VALUES (?, ?, ?, ?, ?, 1)"
    );
    $gstmt->execute(array($ws_id, null, 'state', 'GA', 'Goa'));
    $geo_state = (int) $pdo->lastInsertId();
    $gstmt->execute(array($ws_id, $geo_state, 'district', 'GA-NG', 'North Goa'));
    $geo_dist = (int) $pdo->lastInsertId();
    $gstmt->execute(array($ws_id, $geo_dist, 'assembly', 'GA-11', 'Panaji Assembly'));
    $geo_ac = (int) $pdo->lastInsertId();
    $gstmt->execute(array($ws_id, $geo_ac, 'ward', 'W-01', 'Ward 1 — Miramar'));
    $geo_w1 = (int) $pdo->lastInsertId();
    $gstmt->execute(array($ws_id, $geo_ac, 'ward', 'W-02', 'Ward 2 — Fontainhas'));
    $geo_w2 = (int) $pdo->lastInsertId();
    $gstmt->execute(array($ws_id, $geo_w1, 'polling_part', 'P-001', 'Booth 1 — Miramar Govt School'));
    $geo_p1 = (int) $pdo->lastInsertId();
    $gstmt->execute(array($ws_id, $geo_w2, 'polling_part', 'P-002', 'Booth 2 — Fontainhas Hall'));
    $geo_p2 = (int) $pdo->lastInsertId();

    $wstmt = $pdo->prepare(
        "INSERT INTO wards (workspace_id, geography_id, ward_code, ward_name, service_zone, population_total, household_total)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $wstmt->execute(array($ws_id, $geo_w1, 'W-01', 'Miramar', 'West Zone', 5200, 1300));
    $ward1 = (int) $pdo->lastInsertId();
    $wstmt->execute(array($ws_id, $geo_w2, 'W-02', 'Fontainhas', 'Central Zone', 4800, 1200));
    $ward2 = (int) $pdo->lastInsertId();

    $pstmt = $pdo->prepare(
        "INSERT INTO polling_parts (workspace_id, geography_id, ward_id, part_code, booth_name, eligible_total, active)
         VALUES (?, ?, ?, ?, ?, ?, 1)"
    );
    $pstmt->execute(array($ws_id, $geo_p1, $ward1, 'P-001', 'Miramar Govt School', 1100));
    $pp1 = (int) $pdo->lastInsertId();
    $pstmt->execute(array($ws_id, $geo_p2, $ward2, 'P-002', 'Fontainhas Hall', 980));
    $pp2 = (int) $pdo->lastInsertId();

    // 3. Master values (all 10 kinds)
    $masters = array(
        'cat_roads' => array('case_categories', 'roads', 'Roads & Footpaths'),
        'cat_water' => array('case_categories', 'water', 'Water Supply'),
        'cat_lights' => array('case_categories', 'streetlights', 'Street Lights'),
        'cat_sanitation' => array('case_categories', 'sanitation', 'Sanitation & Waste'),
        'dept_pwd' => array('departments', 'pwd', 'Public Works Department'),
        'dept_water' => array('departments', 'water_dept', 'Water Supply Department'),
        'dept_elec' => array('departments', 'electricity', 'Electricity Department'),
        'in_public' => array('intake_channels', 'public_web', 'Public Website'),
        'in_citizen' => array('intake_channels', 'citizen_app', 'Citizen App'),
        'in_office' => array('intake_channels', 'office_walk_in', 'Office Walk-in'),
        'in_phone' => array('intake_channels', 'phone', 'Phone Call'),
        'emp_full' => array('employment_types', 'full_time', 'Full Time'),
        'emp_part' => array('employment_types', 'part_time', 'Part Time'),
        'ind_it' => array('industries', 'it_services', 'IT & Services'),
        'ind_hosp' => array('industries', 'hospitality', 'Tourism & Hospitality'),
        'skill_elec' => array('skills', 'electrician', 'Electrician'),
        'skill_plumb' => array('skills', 'plumbing', 'Plumbing'),
        'task_verify' => array('task_types', 'field_verify', 'Field Verification'),
        'prog_health' => array('programme_categories', 'health_camp', 'Health Camp'),
        'ws_emp' => array('work_situations', 'employed', 'Employed'),
        'ws_seek' => array('work_situations', 'seeking_job', 'Seeking Job'),
        'dc_phone' => array('donor_contact_channels', 'phone', 'Phone'),
        'dc_wa' => array('donor_contact_channels', 'whatsapp', 'WhatsApp'),
    );
    $master_ids = array();
    $mstmt = $pdo->prepare(
        "INSERT INTO master_values (workspace_id, kind, code, label, active, settings)
         VALUES (?, ?, ?, ?, 1, '{}')"
    );
    foreach ($masters as $key => $m) {
        $mstmt->execute(array($ws_id, $m[0], $m[1], $m[2]));
        $master_ids[$key] = (int) $pdo->lastInsertId();
    }

    // Sample localized labels for 'Roads & Footpaths'
    $mlstmt = $pdo->prepare(
        "INSERT INTO master_labels (workspace_id, master_value_id, locale, label) VALUES (?, ?, ?, ?)"
    );
    $mlstmt->execute(array($ws_id, $master_ids['cat_roads'], 'hi', 'सड़कें और फुटपाथ'));
    $mlstmt->execute(array($ws_id, $master_ids['cat_roads'], 'mr', 'रस्ते आणि पदपथ'));
    $mlstmt->execute(array($ws_id, $master_ids['cat_roads'], 'kok', 'रस्ते आनी फुटपाथ'));

    // 4. Users & Role Grants (all share demo password: Password@123)
    $users = array(
        'admin' => array('Platform Admin', 'admin@panaji-demo.example', 'platform_admin', 'platform', null),
        'mla' => array('MLA Representative', 'mla@panaji-demo.example', 'representative', 'workspace', null),
        'supervisor' => array('Office Supervisor', 'supervisor@panaji-demo.example', 'office_supervisor', 'workspace', null),
        'officer' => array('Ward 1 Case Officer', 'officer@panaji-demo.example', 'case_officer', 'ward', $ward1),
        'field' => array('Field Coordinator', 'field@panaji-demo.example', 'field_coordinator', 'assigned', null),
        'citizen' => array('Asha Naik (Citizen)', 'citizen@panaji-demo.example', 'citizen', 'self', null),
    );
    $user_ids = array();
    $ustmt = $pdo->prepare(
        "INSERT INTO users (workspace_id, identity_subject, display_name, email, password_hash, locale, status)
         VALUES (?, ?, ?, ?, ?, 'en', 'active')"
    );
    foreach ($users as $key => $u) {
        $ustmt->execute(array($ws_id, 'local:' . $u[1], $u[0], $u[1], $demo_pass_hash));
        $user_ids[$key] = (int) $pdo->lastInsertId();
    }

    $rgstmt = $pdo->prepare(
        "INSERT INTO role_grants (workspace_id, user_id, role_code, ward_id, scope, approved_by_user_id, status)
         VALUES (?, ?, ?, ?, ?, ?, 'active')"
    );
    foreach ($users as $key => $u) {
        $rgstmt->execute(array($ws_id, $user_ids[$key], $u[2], $u[4], $u[3], $user_ids['admin']));
    }

    // 5. Sample Resident linked to Citizen user + Consent
    $pdo->prepare(
        "INSERT INTO residents
         (workspace_id, account_user_id, resident_ref, display_name, ward_id, polling_part_id,
          preferred_locale, status, owner_user_id, mobile, email, identity_status)
         VALUES (?, ?, 'RES-2026-DEMO01', 'Asha Naik', ?, ?, 'en', 'active', ?, '+919800000001', 'citizen@panaji-demo.example', 'verified')"
    )->execute(array($ws_id, $user_ids['citizen'], $ward1, $pp1, $user_ids['officer']));
    $res_id = (int) $pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO consents (workspace_id, resident_id, purpose, channel, decision, notice_version, source)
         VALUES (?, ?, 'service_contact', 'in_app', 'granted', 'v1.0', 'self')"
    )->execute(array($ws_id, $res_id));

    // 6. Sample Cases
    $cstmt = $pdo->prepare(
        "INSERT INTO cases
         (workspace_id, reference, title, category_id, ward_id, intake_id, landmark, preferred_channel,
          description, priority, resident_id, owner_user_id, status, follow_up_due_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'in_app', ?, ?, ?, ?, ?, ?)"
    );
    $cstmt->execute(array(
        $ws_id, 'REQ-2026-DEMO01', 'Pothole near Miramar Circle',
        $master_ids['cat_roads'], $ward1, $master_ids['in_citizen'], 'Near Miramar Beach Circle',
        'Large pothole causing traffic slowdowns during morning commute.', 'high',
        $res_id, $user_ids['officer'], 'assigned', gmdate('Y-m-d H:i:s', time() + 3 * 86400),
    ));
    $c1 = (int) $pdo->lastInsertId();
    $cstmt->execute(array(
        $ws_id, 'REQ-2026-DEMO02', 'Streetlight not working in Fontainhas lane',
        $master_ids['cat_lights'], $ward2, $master_ids['in_office'], 'Opposite St. Sebastian Chapel',
        'Two consecutive poles have been dark for 4 nights.', 'normal',
        null, null, 'received', null,
    ));
    $c2 = (int) $pdo->lastInsertId();

    $custmt = $pdo->prepare(
        "INSERT INTO case_updates (workspace_id, case_id, actor_user_id, event_type, from_status, to_status, visibility, note)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $custmt->execute(array($ws_id, $c1, $user_ids['citizen'], 'received', null, 'received', 'requester', 'Request received with reference REQ-2026-DEMO01.'));
    $custmt->execute(array($ws_id, $c1, $user_ids['supervisor'], 'assigned', 'received', 'assigned', 'requester', 'Assigned to Ward 1 Case Officer.'));
    $custmt->execute(array($ws_id, $c2, $user_ids['supervisor'], 'received', null, 'received', 'requester', 'Walk-in request logged at office.'));

    $pdo->commit();
    echo "Seed completed successfully (workspace_id=$ws_id)!\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "Seed failed: " . $e->getMessage() . "\n");
    exit(1);
}
