<?php
/* admin_dashboard.php — legacy redirect */
require_once __DIR__ . '/php/config.php';
boot_session();
header('Location: dashboard.php');
exit;
