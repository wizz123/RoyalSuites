<?php
/* index.php — redirect to login or dashboard */
require_once __DIR__ . '/php/config.php';
boot_session();
if (is_logged_in()) {
    header('Location: dashboard.php');
} else {
    header('Location: login.php');
}
exit;
