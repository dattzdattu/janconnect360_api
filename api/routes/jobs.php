<?php
// ============================================================================
// Routes: Jobs, Applications & Work Profiles (Procedural Core PHP)
// ============================================================================

function handle_list_jobs()
{
    $auth = require_auth();
    require_permission($auth, 'job.read');

    $pdo = get_db();
    $is_citizen = !has_permission($auth, 'job.write') && has_permission($auth, 'job.self');
    $sql = "SELECT j.*, w.ward_name, m.label AS employment_type_label
            FROM jobs j
            LEFT JOIN wards w ON w.workspace_id = j.workspace_id AND w.id = j.ward_id
            LEFT JOIN master_values m ON m.workspace_id = j.workspace_id AND m.id = j.employment_type_id
            WHERE j.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if ($is_citizen) {
        $sql .= " AND j.status = 'published'";
    } elseif (isset($_GET['status']) && $_GET['status'] !== '') {
        $sql .= " AND j.status = ?";
        $params[] = trim($_GET['status']);
    }
    if (isset($_GET['ward_id']) && is_valid_uuid($_GET['ward_id'])) {
        $sql .= " AND j.ward_id = ?";
        $params[] = $_GET['ward_id'];
    }
    if (isset($_GET['employment_type_id']) && is_valid_uuid($_GET['employment_type_id'])) {
        $sql .= " AND j.employment_type_id = ?";
        $params[] = $_GET['employment_type_id'];
    }
    $sql .= " ORDER BY j.created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_get_job($id)
{
    $auth = require_auth();
    require_permission($auth, 'job.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Job opportunity not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT j.*, w.ward_name, m.label AS employment_type_label
         FROM jobs j
         LEFT JOIN wards w ON w.workspace_id = j.workspace_id AND w.id = j.ward_id
         LEFT JOIN master_values m ON m.workspace_id = j.workspace_id AND m.id = j.employment_type_id
         WHERE j.workspace_id = ? AND j.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Job opportunity not found.');
    }
    json_response(200, $row, $row['row_version']);
}

function handle_create_job()
{
    $auth = require_auth();
    require_permission($auth, 'job.write');
    require_active_workspace($auth);

    $input = get_json_input();
    $errors = array();
    $title = req_str($input, 'title', 160, $errors);
    $employer = req_str($input, 'employer', 160, $errors);
    $employment_type_id = req_uuid($input, 'employment_type_id', $errors);
    $ward_id = req_uuid($input, 'ward_id', $errors);
    $deadline_on = req_str($input, 'deadline_on', 10, $errors);
    $openings = isset($input['openings']) ? (int) $input['openings'] : 0;
    if ($openings < 1) {
        $errors['openings'] = 'Openings must be at least 1.';
    }
    $pay_info = opt_str($input, 'pay_information', 200, $errors);
    $status = isset($input['status'])
        ? req_enum($input, 'status', array('draft', 'published', 'closed', 'archived'), $errors)
        : 'draft';
    if ($status === 'published' && $deadline_on !== '' && $deadline_on < gmdate('Y-m-d')) {
        $errors['deadline_on'] = 'Cannot publish a job whose deadline has already passed.';
    }
    $description = req_str($input, 'description', 8000, $errors);
    $requirements = req_str($input, 'requirements', 4000, $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "INSERT INTO jobs
             (workspace_id, title, employer, employment_type_id, ward_id, deadline_on, openings,
              pay_information, status, description, requirements)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute(array(
            $auth['workspace_id'], $title, $employer, $employment_type_id, $ward_id,
            $deadline_on, $openings, $pay_info, $status, $description, $requirements,
        ));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'job.create', 'job', $id, 'success', array('title' => $title));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid employment_type_id or ward_id.');
    }

    $stmt = $pdo->prepare(
        "SELECT j.*, w.ward_name, m.label AS employment_type_label
         FROM jobs j
         LEFT JOIN wards w ON w.workspace_id = j.workspace_id AND w.id = j.ward_id
         LEFT JOIN master_values m ON m.workspace_id = j.workspace_id AND m.id = j.employment_type_id
         WHERE j.workspace_id = ? AND j.id = ?"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_update_job($id)
{
    $auth = require_auth();
    require_permission($auth, 'job.write');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Job opportunity not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Job opportunity not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $title = array_key_exists('title', $input) ? req_str($input, 'title', 160, $errors) : $row['title'];
    $employer = array_key_exists('employer', $input) ? req_str($input, 'employer', 160, $errors) : $row['employer'];
    $employment_type_id = array_key_exists('employment_type_id', $input) ? req_uuid($input, 'employment_type_id', $errors) : $row['employment_type_id'];
    $ward_id = array_key_exists('ward_id', $input) ? req_uuid($input, 'ward_id', $errors) : $row['ward_id'];
    $deadline_on = array_key_exists('deadline_on', $input) ? req_str($input, 'deadline_on', 10, $errors) : $row['deadline_on'];
    $openings = array_key_exists('openings', $input) ? (int) $input['openings'] : (int) $row['openings'];
    if ($openings < 1) {
        $errors['openings'] = 'Openings must be at least 1.';
    }
    $pay_info = array_key_exists('pay_information', $input) ? opt_str($input, 'pay_information', 200, $errors) : $row['pay_information'];
    $status = array_key_exists('status', $input)
        ? req_enum($input, 'status', array('draft', 'published', 'closed', 'archived'), $errors)
        : $row['status'];
    if ($status === 'published' && $deadline_on !== '' && $deadline_on < gmdate('Y-m-d')) {
        $errors['deadline_on'] = 'Cannot publish a job whose deadline has already passed.';
    }
    $description = array_key_exists('description', $input) ? req_str($input, 'description', 8000, $errors) : $row['description'];
    $requirements = array_key_exists('requirements', $input) ? req_str($input, 'requirements', 4000, $errors) : $row['requirements'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "UPDATE jobs
             SET title = ?, employer = ?, employment_type_id = ?, ward_id = ?, deadline_on = ?,
                 openings = ?, pay_information = ?, status = ?, description = ?, requirements = ?,
                 row_version = row_version + 1
             WHERE workspace_id = ? AND id = ?"
        )->execute(array(
            $title, $employer, $employment_type_id, $ward_id, $deadline_on,
            $openings, $pay_info, $status, $description, $requirements, $auth['workspace_id'], $id
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'job.update', 'job', $id, 'success', array('status' => $status));
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid employment_type_id or ward_id.');
    }

    $gstmt = $pdo->prepare(
        "SELECT j.*, w.ward_name, m.label AS employment_type_label
         FROM jobs j
         LEFT JOIN wards w ON w.workspace_id = j.workspace_id AND w.id = j.ward_id
         LEFT JOIN master_values m ON m.workspace_id = j.workspace_id AND m.id = j.employment_type_id
         WHERE j.workspace_id = ? AND j.id = ? LIMIT 1"
    );
    $gstmt->execute(array($auth['workspace_id'], $id));
    $updated = $gstmt->fetch();
    json_response(200, $updated, $updated['row_version']);
}

function handle_publish_job($id)
{
    $auth = require_auth();
    require_permission($auth, 'job.publish');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Job opportunity not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $job = $stmt->fetch();
    if (!$job) {
        json_error(404, 'not_found', 'Job opportunity not found.');
    }
    check_row_version($job['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $status = req_enum($input, 'status', array('published', 'closed', 'archived'), $errors);
    if ($status === 'published' && $job['deadline_on'] < gmdate('Y-m-d')) {
        $errors['deadline_on'] = 'Cannot publish a job whose deadline has already passed.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare("UPDATE jobs SET status = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($status, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'job.publication', 'job', $id, 'success', array('status' => $status));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, $updated, $updated['row_version']);
}

function handle_apply_job($job_id)
{
    $auth = require_auth();
    require_permission($auth, 'job.self');
    require_active_workspace($auth);
    if ($auth['resident_id'] === null) {
        json_error(403, 'forbidden', 'No resident profile is linked to this account.');
    }
    if (!is_valid_uuid($job_id)) {
        json_error(404, 'not_found', 'Job opportunity not found.');
    }

    $input = get_json_input();
    $errors = array();
    $relevant_skills = req_str($input, 'relevant_skills', 2000, $errors);
    $experience = req_str($input, 'experience', 2000, $errors);
    $resume_file_id = opt_uuid($input, 'resume_file_id', $errors);
    $note = opt_str($input, 'note', 2000, $errors);
    $consent_id = req_uuid($input, 'consent_id', $errors);
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $jstmt = $pdo->prepare("SELECT id, status, deadline_on FROM jobs WHERE workspace_id = ? AND id = ? LIMIT 1");
    $jstmt->execute(array($auth['workspace_id'], $job_id));
    $job = $jstmt->fetch();
    if (!$job || $job['status'] !== 'published') {
        json_error(409, 'job_not_open', 'This job opportunity is not open for applications.');
    }
    if ($job['deadline_on'] < gmdate('Y-m-d')) {
        json_error(409, 'deadline_passed', 'The application deadline for this job has passed.');
    }

    $cstmt = $pdo->prepare(
        "SELECT id FROM consents
         WHERE workspace_id = ? AND id = ? AND resident_id = ? AND purpose = 'job_application' AND decision = 'granted'
         LIMIT 1"
    );
    $cstmt->execute(array($auth['workspace_id'], $consent_id, $auth['resident_id']));
    if (!$cstmt->fetch()) {
        json_error(422, 'consent_required', 'Active job_application consent is required.');
    }

    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            "INSERT INTO job_applications
             (workspace_id, job_id, resident_id, relevant_skills, experience, resume_file_id, note, consent_id, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'submitted')"
        )->execute(array(
            $auth['workspace_id'], $job_id, $auth['resident_id'],
            $relevant_skills, $experience, $resume_file_id, $note, $consent_id,
        ));
        $id = (int) $pdo->lastInsertId();
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'job_application.create', 'job_application', $id, 'success');
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() === '23000') {
            json_error(409, 'duplicate', 'You have already applied for this job opportunity.');
        }
        throw $e;
    }

    $stmt = $pdo->prepare("SELECT * FROM job_applications WHERE workspace_id = ? AND id = ?");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    json_response(201, $row, $row['row_version']);
}

function handle_list_job_applications()
{
    $auth = require_auth();
    if (!has_permission($auth, 'job.review') && !has_permission($auth, 'job.self')) {
        json_error(403, 'forbidden', 'Missing required permission.');
    }

    $is_citizen = !has_permission($auth, 'job.review') && has_permission($auth, 'job.self');
    $pdo = get_db();
    $sql = "SELECT ja.*, j.title AS job_title, j.employer,
                   r.display_name AS applicant_name, r.resident_ref,
                   u.display_name AS reviewer_name, f.original_name AS resume_file_name
            FROM job_applications ja
            INNER JOIN jobs j ON j.workspace_id = ja.workspace_id AND j.id = ja.job_id
            INNER JOIN residents r ON r.workspace_id = ja.workspace_id AND r.id = ja.resident_id
            LEFT JOIN users u ON u.id = ja.reviewer_user_id
            LEFT JOIN files f ON f.workspace_id = ja.workspace_id AND f.id = ja.resume_file_id
            WHERE ja.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if ($is_citizen) {
        if ($auth['resident_id'] === null) {
            json_response(200, array('items' => array(), 'next_cursor' => null));
        }
        $sql .= " AND ja.resident_id = ?";
        $params[] = $auth['resident_id'];
    } elseif (isset($_GET['job_id']) && is_valid_uuid($_GET['job_id'])) {
        $sql .= " AND ja.job_id = ?";
        $params[] = $_GET['job_id'];
    }
    $sql .= " ORDER BY ja.created_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}

function handle_get_job_application($id)
{
    $auth = require_auth();
    if (!has_permission($auth, 'job.review') && !has_permission($auth, 'job.self')) {
        json_error(403, 'forbidden', 'Missing required permission.');
    }
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Job application not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT ja.*, j.title AS job_title, j.employer,
                r.display_name AS applicant_name, r.resident_ref,
                u.display_name AS reviewer_name, f.original_name AS resume_file_name
         FROM job_applications ja
         INNER JOIN jobs j ON j.workspace_id = ja.workspace_id AND j.id = ja.job_id
         INNER JOIN residents r ON r.workspace_id = ja.workspace_id AND r.id = ja.resident_id
         LEFT JOIN users u ON u.id = ja.reviewer_user_id
         LEFT JOIN files f ON f.workspace_id = ja.workspace_id AND f.id = ja.resume_file_id
         WHERE ja.workspace_id = ? AND ja.id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Job application not found.');
    }
    json_response(200, $row, $row['row_version']);
}

function handle_transition_job_application($id)
{
    $auth = require_auth();
    require_permission($auth, 'job.transition');
    require_active_workspace($auth);
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'Job application not found.');
    }

    $expected_version = get_if_match_version(true);
    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM job_applications WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Job application not found.');
    }
    check_row_version($row['row_version'], $expected_version);

    $input = get_json_input();
    $errors = array();
    $status = req_enum($input, 'status', array('submitted', 'under_review', 'shortlisted', 'declined', 'selected', 'withdrawn'), $errors);
    $reviewer_user_id = isset($input['reviewer_user_id']) && $input['reviewer_user_id'] !== '' ? req_uuid($input, 'reviewer_user_id', $errors) : $auth['user_id'];
    $review_note = array_key_exists('review_note', $input) ? opt_str($input, 'review_note', 2000, $errors) : $row['review_note'];
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo->beginTransaction();
    $pdo->prepare(
        "UPDATE job_applications
         SET status = ?, reviewer_user_id = ?, review_note = ?, row_version = row_version + 1
         WHERE workspace_id = ? AND id = ?"
    )->execute(array($status, $reviewer_user_id, $review_note, $auth['workspace_id'], $id));
    write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'job_application.transition', 'job_application', $id, 'success', array(
        'from' => $row['status'], 'to' => $status,
    ));
    $stmt->execute(array($auth['workspace_id'], $id));
    $updated = $stmt->fetch();
    $pdo->commit();

    json_response(200, $updated, $updated['row_version']);
}

// ----------------------------------------------------------------------------
// Work & Business Profiles (/v1/me/work-profile, /v1/work-profiles)
// ----------------------------------------------------------------------------

function handle_get_my_work_profile()
{
    $auth = require_auth();
    require_permission($auth, 'profile.self');
    if ($auth['resident_id'] === null) {
        json_error(403, 'forbidden', 'No resident profile is linked to this account.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM work_profiles WHERE workspace_id = ? AND resident_id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $auth['resident_id']));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'Work profile not created yet.');
    }

    $sstmt = $pdo->prepare(
        "SELECT s.skill_id, m.label FROM work_profile_skills s
         INNER JOIN master_values m ON m.workspace_id = s.workspace_id AND m.id = s.skill_id
         WHERE s.workspace_id = ? AND s.work_profile_id = ?"
    );
    $sstmt->execute(array($auth['workspace_id'], $row['id']));
    $row['skills'] = $sstmt->fetchAll();
    $row['job_interest'] = (bool) $row['job_interest'];
    json_response(200, $row, $row['row_version']);
}

function handle_put_my_work_profile()
{
    $auth = require_auth();
    require_permission($auth, 'profile.self');
    require_active_workspace($auth);
    if ($auth['resident_id'] === null) {
        json_error(403, 'forbidden', 'No resident profile is linked to this account.');
    }

    $input = get_json_input();
    $errors = array();
    $work_situation_id = req_uuid($input, 'work_situation_id', $errors);
    $occupation = req_str($input, 'occupation', 160, $errors);
    $business_or_employer = opt_str($input, 'business_or_employer', 160, $errors);
    $industry_id = opt_uuid($input, 'industry_id', $errors);
    $experience = req_str($input, 'experience', 500, $errors);
    $skills_and_services = req_str($input, 'skills_and_services', 4000, $errors);
    $job_interest = isset($input['job_interest']) ? (int) (bool) $input['job_interest'] : 0;
    $consent_id = req_uuid($input, 'consent_id', $errors);
    $skill_ids = isset($input['skill_ids']) && is_array($input['skill_ids']) ? $input['skill_ids'] : array();
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $pdo = get_db();
    $cstmt = $pdo->prepare(
        "SELECT id FROM consents
         WHERE workspace_id = ? AND id = ? AND resident_id = ? AND purpose = 'work_profile' AND decision = 'granted'
         LIMIT 1"
    );
    $cstmt->execute(array($auth['workspace_id'], $consent_id, $auth['resident_id']));
    if (!$cstmt->fetch()) {
        json_error(422, 'consent_required', 'Active work_profile consent is required.');
    }

    $pdo->beginTransaction();
    try {
        $existing = $pdo->prepare("SELECT id FROM work_profiles WHERE workspace_id = ? AND resident_id = ? LIMIT 1");
        $existing->execute(array($auth['workspace_id'], $auth['resident_id']));
        $ex = $existing->fetch();

        if ($ex) {
            $wp_id = $ex['id'];
            $pdo->prepare(
                "UPDATE work_profiles
                 SET work_situation_id = ?, occupation = ?, business_or_employer = ?, industry_id = ?,
                     experience = ?, skills_and_services = ?, job_interest = ?, consent_id = ?, row_version = row_version + 1
                 WHERE workspace_id = ? AND id = ?"
            )->execute(array(
                $work_situation_id, $occupation, $business_or_employer, $industry_id,
                $experience, $skills_and_services, $job_interest, $consent_id, $auth['workspace_id'], $wp_id,
            ));
        } else {
            $wp_id = generate_uuid();
            $pdo->prepare(
                "INSERT INTO work_profiles
                 (id, workspace_id, resident_id, work_situation_id, occupation, business_or_employer,
                  industry_id, experience, skills_and_services, job_interest, consent_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute(array(
                $wp_id, $auth['workspace_id'], $auth['resident_id'], $work_situation_id, $occupation,
                $business_or_employer, $industry_id, $experience, $skills_and_services, $job_interest, $consent_id,
            ));
        }

        // Replace selected skill links atomically
        $pdo->prepare("DELETE FROM work_profile_skills WHERE workspace_id = ? AND work_profile_id = ?")
            ->execute(array($auth['workspace_id'], $wp_id));
        $skstmt = $pdo->prepare(
            "INSERT IGNORE INTO work_profile_skills (id, workspace_id, work_profile_id, skill_id) VALUES (?, ?, ?, ?)"
        );
        foreach ($skill_ids as $sid) {
            if (is_valid_uuid($sid)) {
                $skstmt->execute(array(generate_uuid(), $auth['workspace_id'], $wp_id, strtolower($sid)));
            }
        }

        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'work_profile.upsert', 'work_profile', $wp_id, 'success');
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        json_error(422, 'wrong_scope', 'Invalid work_situation_id, industry_id, or skill_ids.');
    }

    handle_get_my_work_profile();
}

function handle_list_work_profiles()
{
    $auth = require_auth();
    require_permission($auth, 'profile.read');

    $pdo = get_db();
    $sql = "SELECT wp.*, r.display_name AS resident_name, r.ward_id, w.ward_name,
                   ms.label AS work_situation_label, mi.label AS industry_label
            FROM work_profiles wp
            INNER JOIN residents r ON r.workspace_id = wp.workspace_id AND r.id = wp.resident_id
            LEFT JOIN wards w ON w.workspace_id = r.workspace_id AND w.id = r.ward_id
            LEFT JOIN master_values ms ON ms.workspace_id = wp.workspace_id AND ms.id = wp.work_situation_id
            LEFT JOIN master_values mi ON mi.workspace_id = wp.workspace_id AND mi.id = wp.industry_id
            WHERE wp.workspace_id = ?";
    $params = array($auth['workspace_id']);

    if (isset($_GET['industry_id']) && is_valid_uuid($_GET['industry_id'])) {
        $sql .= " AND wp.industry_id = ?";
        $params[] = $_GET['industry_id'];
    }
    if (isset($_GET['work_situation_id']) && is_valid_uuid($_GET['work_situation_id'])) {
        $sql .= " AND wp.work_situation_id = ?";
        $params[] = $_GET['work_situation_id'];
    }
    if (isset($_GET['ward_id']) && is_valid_uuid($_GET['ward_id'])) {
        $sql .= " AND r.ward_id = ?";
        $params[] = $_GET['ward_id'];
    }
    $sql .= " ORDER BY wp.updated_at DESC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(200, array('items' => $stmt->fetchAll(), 'next_cursor' => null));
}
