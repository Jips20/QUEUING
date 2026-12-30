<?php
// Loaded by every page: secure session, database, CSRF and role checks.
date_default_timezone_set('Asia/Manila');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > 1800) { $_SESSION = []; session_regenerate_id(true); }
$_SESSION['seen'] = time();

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $c = require __DIR__.'/../config/database.php';
        try {
            $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES=>false,
                PDO::MYSQL_ATTR_INIT_COMMAND=>"SET time_zone='+08:00'"]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            exit('Cannot connect to the database. Start MySQL in XAMPP and check config/database.php.');
        }
    }
    return $pdo;
}
// Prepared statement helper: user input never goes into the SQL text.
function q(string $sql, array $args = []): PDOStatement { $s = db()->prepare($sql); $s->execute($args); return $s; }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }
function go(string $to): void { header("Location: $to"); exit; }

function csrf(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';
}
function check_csrf(): void {
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], post('csrf'))) {
        http_response_code(403); exit('Your form expired. Go back, reload the page and try again.');
    }
}
function log_activity(?int $user, string $action, string $detail = ''): void {
    q('INSERT INTO activity_logs (user_id,action,detail,ip) VALUES (?,?,?,?)', [$user,$action,$detail,$_SERVER['REMOTE_ADDR'] ?? '']);
}
// Returns the signed-in user. The account is re-checked in the database on every page.
function require_role(string ...$roles): array {
    $u = isset($_SESSION['uid']) ? q("SELECT * FROM users WHERE id=? AND status='active'", [$_SESSION['uid']])->fetch() : null;
    if (!$u) { unset($_SESSION['uid']); go(base().'index.php'); }
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('You do not have access to this page.'); }
    header('Cache-Control: no-store');
    return $u;
}
function base(): string { return basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin' ? '../' : ''; }
