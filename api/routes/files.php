<?php
// ============================================================================
// Routes: Private File Uploads & Downloads (Procedural Core PHP)
// ============================================================================

function get_upload_dir()
{
    $dir = __DIR__ . '/../storage/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    return $dir;
}

function get_allowed_mimes()
{
    return array(
        'image/jpeg', 'image/png', 'image/webp', 'application/pdf',
        'text/csv', 'text/plain',
    );
}

function handle_create_file()
{
    $auth = require_auth();
    require_permission($auth, 'file.upload');
    require_active_workspace($auth);

    $pdo = get_db();
    $allowed_mimes = get_allowed_mimes();

    // Support direct multipart/form-data upload
    if (isset($_FILES['file']) && is_array($_FILES['file'])) {
        $f = $_FILES['file'];
        $purpose = isset($_POST['purpose']) ? trim($_POST['purpose']) : 'case_evidence';
        if ($f['error'] !== UPLOAD_ERR_OK) {
            json_error(400, 'upload_failed', 'File upload failed with error code ' . (int) $f['error']);
        }
        $max_bytes = ($purpose === 'resume') ? (5 * 1024 * 1024) : (10 * 1024 * 1024);
        if ($f['size'] <= 0 || $f['size'] > $max_bytes) {
            json_error(422, 'invalid_file_size', 'File size exceeds allowed limit for this purpose.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $f['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, $allowed_mimes, true)) {
            json_error(422, 'invalid_mime', 'File type is not allowed. Permitted: JPEG, PNG, WebP, PDF, CSV, TXT.');
        }

        $id = generate_uuid();
        $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
        $safe_ext = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($ext));
        $object_key = bin2hex(random_bytes(16)) . ($safe_ext !== '' ? '.' . $safe_ext : '');
        $dest = get_upload_dir() . '/' . $object_key;
        if (!move_uploaded_file($f['tmp_name'], $dest)) {
            json_error(500, 'storage_error', 'Could not persist uploaded file.');
        }
        $digest = hash_file('sha256', $dest);

        $pdo->prepare(
            "INSERT INTO files (id, workspace_id, uploaded_by_user_id, object_key, original_name, mime_type, byte_count, purpose, digest, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'clean')"
        )->execute(array(
            $id, $auth['workspace_id'], $auth['user_id'], $object_key,
            substr(basename($f['name']), 0, 200), $mime, (int) $f['size'], substr($purpose, 0, 64), $digest,
        ));
        write_audit($pdo, $auth['workspace_id'], $auth['user_id'], 'file.upload', 'file', $id, 'success', array(
            'purpose' => $purpose, 'mime' => $mime, 'bytes' => (int) $f['size'],
        ));

        json_response(201, array(
            'id' => $id,
            'original_name' => substr(basename($f['name']), 0, 200),
            'mime_type' => $mime,
            'byte_count' => (int) $f['size'],
            'purpose' => $purpose,
            'status' => 'clean',
            'download_url' => '/api/v1/files/' . $id . '/download',
        ));
    }

    // Fallback: JSON metadata reservation (for signed/2-step upload clients)
    $input = get_json_input();
    $errors = array();
    $original_name = req_str($input, 'original_name', 200, $errors);
    $mime_type = req_enum($input, 'mime_type', $allowed_mimes, $errors);
    $byte_count = isset($input['byte_count']) ? (int) $input['byte_count'] : 0;
    $purpose = req_str($input, 'purpose', 64, $errors);
    if ($byte_count <= 0 || $byte_count > 10 * 1024 * 1024) {
        $errors['byte_count'] = 'byte_count must be between 1 and 10485760 bytes.';
    }
    if (!empty($errors)) {
        json_error(422, 'invalid_field', 'Validation failed.', $errors);
    }

    $id = generate_uuid();
    $object_key = bin2hex(random_bytes(16));
    $pdo->prepare(
        "INSERT INTO files (id, workspace_id, uploaded_by_user_id, object_key, original_name, mime_type, byte_count, purpose, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
    )->execute(array($id, $auth['workspace_id'], $auth['user_id'], $object_key, $original_name, $mime_type, $byte_count, $purpose));

    json_response(201, array(
        'id' => $id,
        'object_key' => $object_key,
        'status' => 'pending',
        'complete_url' => '/api/v1/files/' . $id . '/complete',
    ));
}

function handle_complete_file($id)
{
    $auth = require_auth();
    require_permission($auth, 'file.upload');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'File not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM files WHERE workspace_id = ? AND id = ? LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'File not found.');
    }

    $input = get_json_input();
    $digest = isset($input['digest']) && is_string($input['digest']) ? substr(trim($input['digest']), 0, 128) : $row['digest'];
    $pdo->prepare("UPDATE files SET status = 'clean', digest = ?, row_version = row_version + 1 WHERE workspace_id = ? AND id = ?")
        ->execute(array($digest, $auth['workspace_id'], $id));

    json_response(202, array('id' => $id, 'status' => 'clean'));
}

function handle_get_file($id)
{
    $auth = require_auth();
    require_permission($auth, 'file.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'File not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare(
        "SELECT id, original_name, mime_type, byte_count, purpose, digest, status, created_at
         FROM files WHERE workspace_id = ? AND id = ? LIMIT 1"
    );
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'File not found.');
    }
    $row['download_url'] = ($row['status'] === 'clean') ? '/api/v1/files/' . $id . '/download' : null;
    json_response(200, $row);
}

function handle_download_file($id)
{
    $auth = require_auth();
    require_permission($auth, 'file.read');
    if (!is_valid_uuid($id)) {
        json_error(404, 'not_found', 'File not found.');
    }

    $pdo = get_db();
    $stmt = $pdo->prepare("SELECT * FROM files WHERE workspace_id = ? AND id = ? AND status = 'clean' LIMIT 1");
    $stmt->execute(array($auth['workspace_id'], $id));
    $row = $stmt->fetch();
    if (!$row) {
        json_error(404, 'not_found', 'File not found or not yet clean.');
    }

    $path = get_upload_dir() . '/' . basename($row['object_key']);
    if (!is_file($path)) {
        json_error(404, 'not_found', 'Stored file binary not found.');
    }

    header('Content-Type: ' . $row['mime_type']);
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $row['original_name']) . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}
