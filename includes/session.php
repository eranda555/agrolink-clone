<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

ini_set('session.use_strict_mode', '1');
session_name('AGROLINKSESSION');
$cookieRoot=dirname($_SERVER['SCRIPT_NAME']);
if (basename($cookieRoot)==='api') $cookieRoot=dirname($cookieRoot);
session_set_cookie_params([
    'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'path' => rtrim($cookieRoot, '/\\') . '/',
]);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
// Clear private session data before routing an expired workspace visit.
$apiRequest=basename(dirname($_SERVER['SCRIPT_NAME']))==='api';
if (isset($_SESSION['user_id']) && time()-($_SESSION['last_seen'] ?? 0)>1800) {
    $_SESSION=[];
    session_regenerate_id(true);
    $_SESSION['expired']=true;
}
$route=basename($_SERVER['SCRIPT_NAME']);
if (!empty($_SESSION['expired']) && !$apiRequest && !in_array($route,
    ['index.php','marketplace.php','product.php','login.php','register.php','forgot_password.php','reset_password.php','avatar.php','logout.php'],true)) {
    unset($_SESSION['expired']);
    if ($route!=='session_expired.php') {
        header('Location: session_expired.php',true,303);
        exit;
    }
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function verifyForm(): void
{
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('This form expired. Reload the page and try again.');
    }
}

function currentUser(): ?array
{
    if (!isset($_SESSION['user_id']) || time() - ($_SESSION['last_seen'] ?? 0) > 1800) {
        unset($_SESSION['user_id']);
        return null;
    }
    $query = database()->prepare("SELECT user_id, full_name, role FROM users
        WHERE user_id = ? AND account_status = 'active'");
    $query->execute([$_SESSION['user_id']]);
    $user = $query->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    $_SESSION['last_seen'] = time();
    return $user;
}
