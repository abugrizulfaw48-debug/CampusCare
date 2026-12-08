<?php
require_once __DIR__ . '/../config.php';
if (PHP_SAPI !== 'cli') session_start();
date_default_timezone_set('Africa/Accra');

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function flash($m = null) {
    if ($m !== null) { $_SESSION['flash'][] = $m; return; }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_field() {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form. Go back, refresh the page and try again.');
    }
}

function redirect($url) { header('Location: ' . $url); exit; }

function require_staff() {
    if (empty($_SESSION['staff_id'])) redirect(BASE . '/staff/login.php');
}

require_once __DIR__ . '/queue.php';
require_once __DIR__ . '/sms.php';
require_once __DIR__ . '/layout.php';
