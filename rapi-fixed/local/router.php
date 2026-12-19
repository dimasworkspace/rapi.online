<?php
// Router untuk `php -S`: buka http://localhost:8080
$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if ($path === '/' || $path === '') {
    header('Location: /rapi-v28.html');
    exit;
}
if ($path === '/api/index.php' || $path === '/api/') {
    require __DIR__ . '/api-local.php';
    return true;
}
if (preg_match('#^/(api|local|tests)(/|$)#', $path) || preg_match('#/\.#', $path) || preg_match('#\.(sql|md|py|sh|bat|sqlite)$#i', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}
return false;
