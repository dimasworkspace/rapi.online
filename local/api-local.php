<?php
// Menjalankan api/index.php apa adanya, hanya dengan 4 penyesuaian lokal:
// config SQLite, driver SQLite, http:// diizinkan, dan email ditulis ke local/outbox/.
require_once __DIR__ . '/sqlite_pdo.php';

function rapi_local_mail($to, $subject, $message, $headers = ''): bool
{
    $dir = __DIR__ . '/outbox';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.txt';
    file_put_contents($file, "Kepada: $to\nSubjek: $subject\n\n$message\n");
    return true;
}

$src = file_get_contents(dirname(__DIR__) . '/api/index.php');
$edits = [
    "__DIR__ . '/config.php'" => var_export(__DIR__ . '/config.local.php', true),
    'new PDO(' => 'new RapiSqlitePDO(',
    "stripos(\$config['app_url'], 'https://') !== 0" => 'false',
    'return mail(' => 'return rapi_local_mail(',
];
foreach ($edits as $from => $to) {
    if (strpos($src, $from) === false) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'local_shim_outdated', 'message' => 'api/index.php berubah; sesuaikan local/api-local.php. Bagian: ' . $from]);
        exit;
    }
    $src = str_replace($from, $to, $src);
}
$cache = __DIR__ . '/.cache';
if (!is_dir($cache)) {
    mkdir($cache, 0775, true);
}
$target = $cache . '/api.php';
file_put_contents($target, $src);
require $target;
