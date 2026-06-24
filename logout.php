<?php
/* logout.php */
require_once __DIR__ . '/php/config.php';
boot_session();

if (isset($_SESSION['admin'])) {
    try {
        db()->prepare("INSERT INTO audit_logs (admin_id,action,ip_address) VALUES (?,?,?)")
             ->execute([$_SESSION['admin']['id'], 'logout', $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Exception $e) {}
}

logout_guest();

$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
