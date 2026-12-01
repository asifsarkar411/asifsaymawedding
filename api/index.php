<?php
/**
 * Vercel Serverless Front Controller
 * Routes / , /invite/{token}, /rsvp_submit.php, and /admin/*.php
 * to the corresponding project PHP files while preserving Hostinger compatibility.
 */

$rootDir = dirname(__DIR__);
$route   = ltrim((string)($_GET['route'] ?? 'index.php'), '/');

// Whitelist allowed PHP entrypoints
$allowedExact = ['index.php', 'rsvp_submit.php'];
$isAdminFile  = (bool)preg_match('#^admin/[A-Za-z0-9_-]+\.php$#', $route);

if (!in_array($route, $allowedExact, true) && !$isAdminFile) {
    http_response_code(404);
    exit('Not Found');
}

$targetFile = realpath($rootDir . '/' . $route);
if ($targetFile === false || strpos($targetFile, realpath($rootDir)) !== 0 || !is_file($targetFile)) {
    http_response_code(404);
    exit('Not Found');
}

// Normalize SCRIPT_NAME and PHP_SELF so BASE_URL and active nav highlighting work identically
$_SERVER['SCRIPT_NAME'] = '/' . $route;
$_SERVER['PHP_SELF']    = '/' . $route;
unset($_GET['route']);

chdir(dirname($targetFile));
require $targetFile;
