<?php
require_once dirname(__DIR__) . '/includes/auth.php';
logoutAdmin();
header('Location: index.php');
exit;
