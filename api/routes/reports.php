<?php
// ============================================================================
// Routes: Dashboards & Operational Reports (Procedural Core PHP)
// ============================================================================

function handle_get_dashboard($surface)
{
    $auth = require_auth();
    $pdo = get_db();
    $ws = $auth['workspace_id'];

    if ($surface === 'citizen') {
        $my_cases = 0;
        $my_appts = 0;
        if ($auth['resident_id'] !== null) {
            $s1 = $pdo->prepare("SELECT COUNT(*) AS c FROM cases WHERE workspace_id = ? AND resident_id = ?");
            $s1->execute(array($ws, $auth['resident_id']));
            $my_cases = (int) $s1->fetch()['c'];

            $s2 = $pdo->prepare("SELECT COUNT(*) AS c FROM appointments WHERE workspace_id = ? AND resident_id = ?");
            $s2->execute(array($ws, $auth['resident_id']));
            $my_appts = (int) $s2->fetch()['c'];
        }
        json_response(200, array(
            'surface' => 'citizen',
            'cards' => array(
                'my_requests' => $my_cases,
                'my_appointments' => $my_appts,
            ),
        ));
    }

    require_permission($auth, 'dashboard.read');

    $cases_total = (int) $pdo->query("SELECT COUNT(*) AS c FROM cases WHERE workspace_id = " . $pdo->quote($ws))->fetch()['c'];
    $cases_open = (int) $pdo->query("SELECT COUNT(*) AS c FROM cases WHERE workspace_id = " . $pdo->quote($ws) . " AND status NOT IN ('resolved','closed','rejected')")->fetch()['c'];
    $cases_overdue = (int) $pdo->query("SELECT COUNT(*) AS c FROM cases WHERE workspace_id = " . $pdo->quote($ws) . " AND status NOT IN ('resolved','closed','rejected') AND follow_up_due_at IS NOT NULL AND follow_up_due_at < UTC_TIMESTAMP()")->fetch()['c'];
    $projects_total = (int) $pdo->query("SELECT COUNT(*) AS c FROM projects WHERE workspace_id = " . $pdo->quote($ws))->fetch()['c'];
    $programmes_total = (int) $pdo->query("SELECT COUNT(*) AS c FROM programmes WHERE workspace_id = " . $pdo->quote($ws))->fetch()['c'];
    $visits_pending = (int) $pdo->query("SELECT COUNT(*) AS c FROM field_visits WHERE workspace_id = " . $pdo->quote($ws) . " AND status IN ('planned','submitted')")->fetch()['c'];

    json_response(200, array(
        'surface' => $surface,
        'as_of_utc' => gmdate('Y-m-d\TH:i:s\Z'),
        'cards' => array(
            'cases_total' => $cases_total,
            'cases_open' => $cases_open,
            'cases_overdue' => $cases_overdue,
            'visits_pending' => $visits_pending,
            'projects_total' => $projects_total,
            'programmes_total' => $programmes_total,
        ),
    ));
}

function handle_get_report($code)
{
    $auth = require_auth();
    require_permission($auth, 'report.read');
    $pdo = get_db();
    $ws = $auth['workspace_id'];

    if ($code === 'sla') {
        $stmt = $pdo->prepare(
            "SELECT w.ward_name,
                    COUNT(c.id) AS total_cases,
                    SUM(CASE WHEN c.status NOT IN ('resolved','closed','rejected') THEN 1 ELSE 0 END) AS open_cases,
                    SUM(CASE WHEN c.status NOT IN ('resolved','closed','rejected') AND c.follow_up_due_at IS NOT NULL AND c.follow_up_due_at < UTC_TIMESTAMP() THEN 1 ELSE 0 END) AS overdue_cases
             FROM wards w
             LEFT JOIN cases c ON c.workspace_id = w.workspace_id AND c.ward_id = w.id
             WHERE w.workspace_id = ?
             GROUP BY w.id, w.ward_name
             ORDER BY w.ward_name ASC"
        );
        $stmt->execute(array($ws));
        json_response(200, array('report' => 'sla', 'as_of_utc' => gmdate('Y-m-d\TH:i:s\Z'), 'rows' => $stmt->fetchAll()));
    }

    if ($code === 'department-workload') {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(m.label, 'Unassigned') AS department,
                    COUNT(c.id) AS total_cases,
                    SUM(CASE WHEN c.status IN ('resolved','closed') THEN 1 ELSE 0 END) AS resolved_cases,
                    SUM(CASE WHEN c.status NOT IN ('resolved','closed','rejected') THEN 1 ELSE 0 END) AS open_cases
             FROM cases c
             LEFT JOIN master_values m ON m.workspace_id = c.workspace_id AND m.id = c.department_id
             WHERE c.workspace_id = ?
             GROUP BY m.label
             ORDER BY total_cases DESC"
        );
        $stmt->execute(array($ws));
        json_response(200, array('report' => 'department-workload', 'as_of_utc' => gmdate('Y-m-d\TH:i:s\Z'), 'rows' => $stmt->fetchAll()));
    }

    if ($code === 'development-funding') {
        $stmt = $pdo->prepare(
            "SELECT w.ward_name,
                    COUNT(p.id) AS works_count,
                    COALESCE(SUM(p.approved_budget), 0) AS total_budget,
                    COALESCE(SUM(p.recorded_spend), 0) AS total_spend,
                    COALESCE(AVG(p.completion_pct), 0) AS avg_completion_pct
             FROM wards w
             LEFT JOIN projects p ON p.workspace_id = w.workspace_id AND p.ward_id = w.id
             WHERE w.workspace_id = ?
             GROUP BY w.id, w.ward_name
             ORDER BY w.ward_name ASC"
        );
        $stmt->execute(array($ws));
        json_response(200, array('report' => 'development-funding', 'as_of_utc' => gmdate('Y-m-d\TH:i:s\Z'), 'rows' => $stmt->fetchAll()));
    }

    if ($code === 'programme-reach') {
        $stmt = $pdo->prepare(
            "SELECT status, COUNT(*) AS programmes,
                    COALESCE(SUM(capacity), 0) AS total_capacity,
                    COALESCE(SUM(registration_count), 0) AS total_registrations,
                    COALESCE(SUM(attendance_count), 0) AS total_attendance
             FROM programmes
             WHERE workspace_id = ?
             GROUP BY status"
        );
        $stmt->execute(array($ws));
        json_response(200, array('report' => 'programme-reach', 'as_of_utc' => gmdate('Y-m-d\TH:i:s\Z'), 'rows' => $stmt->fetchAll()));
    }

    json_error(404, 'not_found', "Unknown report code: $code");
}
