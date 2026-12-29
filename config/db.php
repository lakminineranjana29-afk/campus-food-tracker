<?php
// Database connection + session/security helpers
date_default_timezone_set('Asia/Colombo');
session_start();

// Connection settings. 127.0.0.1 avoids the "localhost" socket problems seen on some XAMPP/Windows setups.
// If your MySQL uses a different port or password, edit the values below
// (XAMPP default: port 3306, user root, empty password; MAMP default: port 8889, password root).
const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'campus_food';
const DB_USER = 'root';
const DB_PASS = '';

// Food-safety rules (see docs/system-rules.md)
const MAX_SAFE_HOURS    = 10;    // eat-by time may be at most 10h after preparation
const PICKUP_BUFFER_MIN = 30;   // pickup must close >= 30 min before eat-by time
const ALLERGENS = ['Peanuts','Tree nuts','Milk','Eggs','Gluten','Soy','Fish','Shellfish','Sesame'];

function db_fail(string $msg): void {
    http_response_code(500);
    if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $msg]);
    } else {
        echo '<!doctype html><meta charset="utf-8"><title>Database error</title>'
           . '<body style="font-family:sans-serif;max-width:640px;margin:40px auto;padding:0 16px">'
           . '<h2>Database connection problem</h2><p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p>'
           . '<p>Run <a href="check_db.php">check_db.php</a> to see exactly what is wrong.</p></body>';
    }
    exit;
}

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        if (!extension_loaded('pdo_mysql')) {
            db_fail('The PHP extension pdo_mysql is not enabled. In XAMPP open php.ini, remove the ";" before extension=pdo_mysql, then restart Apache.');
        }
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec("SET time_zone = '+05:30'");
        } catch (PDOException $ex) {
            $c = (int)$ex->getCode();
            if ($c === 1049)      $hint = 'Database "' . DB_NAME . '" does not exist. Import sql/schema.sql in phpMyAdmin (Import tab).';
            elseif ($c === 1045)  $hint = 'Wrong MySQL username or password. Fix DB_USER / DB_PASS in config/db.php.';
            elseif ($c === 2002)  $hint = 'MySQL is not running or the port is wrong. Start MySQL in the XAMPP Control Panel and check DB_PORT in config/db.php.';
            else                  $hint = 'Could not connect: ' . $ex->getMessage();
            db_fail($hint);
        }
    }
    return $pdo;
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(array $roles = []): array {
    $u = user();
    if (!$u || ($roles && !in_array($u['role'], $roles))) { header('Location: login.php'); exit; }
    return $u;
}
function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'POST only'], 405);
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) json_out(['error' => 'Session expired. Refresh the page.'], 403);
}
// Pickup window over = listing closed; unclaimed reservations become no-shows
function expire_old(): void {
    $p = db();
    $p->exec("UPDATE listings SET status='expired' WHERE status='active' AND pickup_end < NOW()");
    $p->exec("UPDATE reservations r JOIN listings l ON l.id=r.listing_id SET r.status='no_show' WHERE r.status='reserved' AND l.pickup_end < NOW()");
}
