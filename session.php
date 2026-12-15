<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Lax'
    ]);
    session_start();
}
function requireAdmin(): void {
    if (empty($_SESSION['admin_id'])) { header('Location: masuk.php'); exit; }
}
function requirePetugas(): void { if (empty($_SESSION['petugas_id'])) { header('Location: petugas-masuk.php'); exit; } }
function requireWarga(): void {
    if (empty($_SESSION['warga_id'])) { header('Location: auth-page.php'); exit; }
}
function logoutSession(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires'=>time()-42000,'path'=>$p['path'] ?: '/', 'domain'=>$p['domain'] ?? '', 'secure'=>$p['secure'], 'httponly'=>$p['httponly'], 'samesite'=>$p['samesite'] ?? 'Lax']);
    }
    session_destroy();
}
