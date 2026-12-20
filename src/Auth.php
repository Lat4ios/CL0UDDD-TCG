<?php
namespace App;
final class Auth {
 public static function start(): void { if (session_status() !== PHP_SESSION_ACTIVE) { session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Lax']); session_start(); } }
 public static function requireAdmin(): void { self::start(); if (empty($_SESSION['admin_id'])) { header('Location: /admin/login'); exit; } }
 public static function csrf(): string { self::start(); $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
 public static function verifyCsrf(): void { self::start(); if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Invalid request token'); } }
}
