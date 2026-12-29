<?php
// ============================================================================
// InfiJanConnect360 — Configuration & Database Connection (Procedural Core PHP)
// ============================================================================

function load_env_file($path)
{
    if (!is_file($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        if (strlen($val) >= 2 && (($val[0] === '"' && $val[strlen($val) - 1] === '"') || ($val[0] === "'" && $val[strlen($val) - 1] === "'"))) {
            $val = substr($val, 1, -1);
        }
        if (!isset($_ENV[$key])) {
            $_ENV[$key] = $val;
        }
    }
}

load_env_file(__DIR__ . '/../.env');

function env_val($key, $default = '')
{
    if (isset($_ENV[$key])) {
        return $_ENV[$key];
    }
    $g = getenv($key);
    return ($g !== false) ? $g : $default;
}

function get_enabled_locales()
{
    $raw = env_val('ENABLED_LOCALES', 'en,hi,mr,kok,kn,tcy');
    $parts = array_map('trim', explode(',', $raw));
    return array_values(array_filter($parts));
}

function get_default_locale()
{
    return env_val('DEFAULT_LOCALE', 'en');
}

function get_db()
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $host = env_val('DB_HOST', '127.0.0.1');
    $port = env_val('DB_PORT', '3306');
    $name = env_val('DB_NAME', 'janconnect360');
    $user = env_val('DB_USER', 'root');
    $pass = env_val('DB_PASS', '');
    $charset = env_val('DB_CHARSET', 'utf8mb4');

    $dsn = "mysql:host=$host;port=$port;dbname=$name;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
    ));

    return $pdo;
}

function now_utc()
{
    return gmdate('Y-m-d H:i:s');
}

function to_iso_utc($db_datetime)
{
    if ($db_datetime === null || $db_datetime === '') {
        return null;
    }
    $ts = strtotime($db_datetime . ' UTC');
    return ($ts !== false) ? gmdate('Y-m-d\TH:i:s\Z', $ts) : null;
}

date_default_timezone_set(env_val('APP_TIMEZONE', 'Asia/Kolkata'));
