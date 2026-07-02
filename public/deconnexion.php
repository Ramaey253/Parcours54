<?php
define('PA_APP', true);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/auth.php';
auth_logout();
header('Location: ' . BASE_URL . '/index.php');
exit;
