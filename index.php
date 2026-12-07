<?php
require_once __DIR__ . '/config/auth.php';
header('Location: ' . (is_logged_in() ? 'dashboard.php' : 'login.php'));
exit;
