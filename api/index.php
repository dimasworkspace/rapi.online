<?php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function respond(array $body, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(string $code, string $message, int $status): void
{
    respond(['error' => $code, 'message' => $message], $status);
}

function bodyJson(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || strlen($raw) > 3 * 1024 * 1024) {
        fail('request_too_large', 'Permintaan terlalu besar.', 413);
    }
    try {
        $body = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        fail('invalid_json', 'Format permintaan tidak valid.', 400);
    }
    if (!is_array($body)) {
        fail('invalid_json', 'Format permintaan tidak valid.', 400);
    }
    return $body;
}

function requireCsrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!isset($_SESSION['csrf']) || !is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        fail('csrf_invalid', 'Sesi keamanan kedaluwarsa. Muat ulang halaman lalu coba lagi.', 403);
    }
}

function requireUser(PDO $db): array
{
    $id = $_SESSION['user_id'] ?? null;
    $version = $_SESSION['auth_version'] ?? null;
    if (!$id || !$version) {
        fail('unauthorized', 'Silakan masuk ke akun Rapi.', 401);
    }
    $query = $db->prepare('SELECT id, email, auth_version FROM users WHERE id = ?');
    $query->execute([$id]);
    $user = $query->fetch(PDO::FETCH_ASSOC);
    if (!$user || (int)$user['auth_version'] !== (int)$version) {
        $_SESSION = [];
        session_regenerate_id(true);
        fail('unauthorized', 'Sesi akun berakhir. Silakan masuk kembali.', 401);
    }
    return $user;
}

function rateAllowed(PDO $db, array $config, string $action, string $identifier, int $limit, int $seconds): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $bucket = hash_hmac('sha256', $action . '|' . $ip . '|' . strtolower($identifier), $config['rate_key']);
    $db->beginTransaction();
    try {
        $insert = $db->prepare('INSERT IGNORE INTO api_rate_limits (bucket, attempts, window_start) VALUES (?, 0, UTC_TIMESTAMP())');
        $insert->execute([$bucket]);
        $query = $db->prepare('SELECT attempts, TIMESTAMPDIFF(SECOND, window_start, UTC_TIMESTAMP()) AS elapsed FROM api_rate_limits WHERE bucket = ? FOR UPDATE');
        $query->execute([$bucket]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if (!$row || (int)$row['elapsed'] >= $seconds) {
            $update = $db->prepare('UPDATE api_rate_limits SET attempts = 1, window_start = UTC_TIMESTAMP() WHERE bucket = ?');
            $update->execute([$bucket]);
            $db->commit();
            return true;
        }
        if ((int)$row['attempts'] >= $limit) {
            $db->commit();
            return false;
        }
        $update = $db->prepare('UPDATE api_rate_limits SET attempts = attempts + 1 WHERE bucket = ?');
        $update->execute([$bucket]);
        $db->commit();
        return true;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

function validState($state): bool
{
    if (!is_array($state) || ($state['ver'] ?? null) !== 2 || !isset($state['books']) || !is_array($state['books']) || count($state['books']) < 1 || count($state['books']) > 30) {
        return false;
    }
    $ids = [];
    foreach ($state['books'] as $book) {
        if (!is_array($book) || !isset($book['id'], $book['data']) || !is_string($book['id']) || !is_array($book['data']) || !isset($book['data']['tx']) || !is_array($book['data']['tx'])) {
            return false;
        }
        $ids[] = $book['id'];
        if (count($book['data']['tx']) > 50000) {
            return false;
        }
    }
    return isset($state['cur']) && in_array((string)$state['cur'], $ids, true);
}

function sendResetEmail(array $config, string $email, string $token): bool
{
    if (!filter_var($config['mail_from'], FILTER_VALIDATE_EMAIL) || !filter_var($config['app_url'], FILTER_VALIDATE_URL) || stripos($config['app_url'], 'https://') !== 0) {
        error_log('Rapi password reset email rejected: app_url or mail_from configuration is invalid.');
        return false;
    }
    $url = $config['app_url'] . (strpos($config['app_url'], '?') === false ? '?' : '&') . 'reset=' . rawurlencode($token);
    $subject = 'Atur ulang password Rapi';
    $message = "Kami menerima permintaan untuk mengatur ulang password akun Rapi.\n\nBuka tautan ini dalam satu jam:\n" . $url . "\n\nJika kamu tidak meminta pengaturan ulang, abaikan email ini.";
    $headers = "From: Rapi <" . $config['mail_from'] . ">\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "X-Mailer: Rapi";
    return mail($email, $subject, $message, $headers);
}

$configPath = __DIR__ . '/config.php';
if (!is_file($configPath)) {
    fail('server_not_configured', 'Backend belum dikonfigurasi. Admin perlu menyiapkan api/config.php.', 503);
}
$config = require $configPath;
if (!is_array($config) || empty($config['dsn']) || empty($config['db_user']) || empty($config['rate_key']) || strpos($config['rate_key'], 'REPLACE_WITH_') === 0) {
    fail('server_not_configured', 'Konfigurasi backend belum lengkap.', 503);
}

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
$secureCookie = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
session_name('RAPISESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

try {
    $db = new PDO($config['dsn'], $config['db_user'], $config['db_password'] ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $error) {
    error_log('Rapi database connection failed: ' . $error->getMessage());
    fail('database_unavailable', 'Database belum tersedia. Periksa konfigurasi MySQL di server.', 503);
}

$action = (string)($_GET['action'] ?? '');
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($action === 'csrf' && $method === 'GET') {
    respond(['csrf' => $_SESSION['csrf']]);
}

if ($action === 'me' && $method === 'GET') {
    if (empty($_SESSION['user_id'])) {
        respond(['user' => null, 'csrf' => $_SESSION['csrf']]);
    }
    try {
        $user = requireUser($db);
        respond(['user' => ['id' => (string)$user['id'], 'email' => $user['email']], 'csrf' => $_SESSION['csrf']]);
    } catch (Throwable $error) {
        error_log('Rapi session lookup failed: ' . $error->getMessage());
        fail('server_error', 'Akun belum dapat diperiksa. Coba lagi.', 500);
    }
}

if ($method !== 'POST') {
    fail('method_not_allowed', 'Metode permintaan tidak didukung.', 405);
}
requireCsrf();
$input = bodyJson();

if ($action === 'register') {
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $password = (string)($input['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || strlen($password) < 12 || strlen($password) > 72) {
        fail('invalid_registration', 'Masukkan email yang valid dan password 12–72 karakter.', 422);
    }
    try {
        if (!rateAllowed($db, $config, 'register-ip', '', 20, 3600) || !rateAllowed($db, $config, 'register', $email, 5, 3600)) {
            fail('rate_limited', 'Terlalu banyak percobaan. Coba lagi satu jam lagi.', 429);
        }
        $insert = $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
        $insert->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
        $id = (int)$db->lastInsertId();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
        $_SESSION['auth_version'] = 1;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        respond(['user' => ['id' => (string)$id, 'email' => $email], 'csrf' => $_SESSION['csrf']]);
    } catch (Throwable $error) {
        if ($error instanceof PDOException && $error->getCode() === '23000') {
            fail('email_exists', 'Email tersebut sudah terdaftar. Silakan masuk.', 409);
        }
        error_log('Rapi registration failed: ' . $error->getMessage());
        fail('server_error', 'Akun belum dapat dibuat. Coba lagi.', 500);
    }
}

if ($action === 'login') {
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $password = (string)($input['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) > 72) {
        fail('invalid_credentials', 'Email atau password salah.', 401);
    }
    try {
        if (!rateAllowed($db, $config, 'login-ip', '', 40, 900) || !rateAllowed($db, $config, 'login', $email, 8, 900)) {
            fail('rate_limited', 'Terlalu banyak percobaan. Coba lagi 15 menit lagi.', 429);
        }
        $query = $db->prepare('SELECT id, email, password_hash, auth_version FROM users WHERE email = ?');
        $query->execute([$email]);
        $user = $query->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            fail('invalid_credentials', 'Email atau password salah.', 401);
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $update = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $update->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['auth_version'] = (int)$user['auth_version'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        respond(['user' => ['id' => (string)$user['id'], 'email' => $user['email']], 'csrf' => $_SESSION['csrf']]);
    } catch (Throwable $error) {
        if ($error instanceof PDOException) {
            error_log('Rapi login failed: ' . $error->getMessage());
        }
        fail('server_error', 'Login belum dapat diproses. Coba lagi.', 500);
    }
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], '', $params['secure'], $params['httponly']);
    }
    session_destroy();
    respond(['ok' => true]);
}

if ($action === 'request-reset') {
    $email = strtolower(trim((string)($input['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        fail('invalid_email', 'Masukkan alamat email yang valid.', 422);
    }
    try {
        if (!rateAllowed($db, $config, 'reset-ip', '', 10, 3600) || !rateAllowed($db, $config, 'reset', $email, 3, 3600)) {
            fail('rate_limited', 'Terlalu banyak permintaan. Coba lagi satu jam lagi.', 429);
        }
        $query = $db->prepare('SELECT id FROM users WHERE email = ?');
        $query->execute([$email]);
        $user = $query->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $save = $db->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR)) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at), created_at = UTC_TIMESTAMP()');
            $save->execute([$user['id'], $hash]);
            if (!sendResetEmail($config, $email, $token)) {
                error_log('Rapi password reset email could not be sent.');
            }
        }
        respond(['ok' => true, 'message' => 'Jika email terdaftar, tautan pemulihan akan dikirim. Periksa kotak masuk dan folder spam.']);
    } catch (Throwable $error) {
        error_log('Rapi password reset request failed: ' . $error->getMessage());
        fail('server_error', 'Permintaan pemulihan belum dapat diproses. Coba lagi.', 500);
    }
}

if ($action === 'reset-password') {
    $token = (string)($input['token'] ?? '');
    $password = (string)($input['password'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $token) || strlen($password) < 12 || strlen($password) > 72) {
        fail('invalid_reset', 'Tautan tidak valid atau password belum memenuhi syarat.', 422);
    }
    try {
        $db->beginTransaction();
        $query = $db->prepare('SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
        $query->execute([hash('sha256', $token)]);
        $reset = $query->fetch();
        if (!$reset) {
            $db->rollBack();
            fail('invalid_reset', 'Tautan pemulihan tidak valid atau sudah kedaluwarsa.', 400);
        }
        $update = $db->prepare('UPDATE users SET password_hash = ?, auth_version = auth_version + 1 WHERE id = ?');
        $update->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);
        $delete = $db->prepare('DELETE FROM password_resets WHERE user_id = ?');
        $delete->execute([$reset['user_id']]);
        $db->commit();
        respond(['ok' => true, 'message' => 'Password berhasil diubah. Silakan masuk kembali.']);
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Rapi password reset failed: ' . $error->getMessage());
        fail('server_error', 'Password belum dapat diubah. Coba lagi.', 500);
    }
}

if ($action === 'load' && $method === 'POST') {
    try {
        $user = requireUser($db);
        $query = $db->prepare('SELECT payload, revision FROM app_states WHERE user_id = ?');
        $query->execute([$user['id']]);
        $row = $query->fetch();
        respond(['state' => $row ? json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR) : null, 'revision' => $row ? (int)$row['revision'] : 0]);
    } catch (Throwable $error) {
        error_log('Rapi state load failed: ' . $error->getMessage());
        fail('server_error', 'Catatan akun belum dapat dimuat. Coba lagi.', 500);
    }
}

if ($action === 'save' && $method === 'POST') {
    try {
        $user = requireUser($db);
        $state = $input['state'] ?? null;
        $expectedRevision = filter_var($input['revision'] ?? null, FILTER_VALIDATE_INT);
        if (!validState($state) || $expectedRevision === false || $expectedRevision === null || $expectedRevision < 0) {
            fail('invalid_state', 'Data catatan tidak valid.', 422);
        }
        $payload = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (strlen($payload) > 2 * 1024 * 1024) {
            fail('state_too_large', 'Data melebihi batas ukuran yang didukung.', 413);
        }
        $db->beginTransaction();
        $query = $db->prepare('SELECT revision FROM app_states WHERE user_id = ? FOR UPDATE');
        $query->execute([$user['id']]);
        $row = $query->fetch();
        $currentRevision = $row ? (int)$row['revision'] : 0;
        if ($currentRevision !== $expectedRevision) {
            $db->rollBack();
            fail('sync_conflict', 'Catatan berubah di perangkat lain. Muat ulang data terbaru sebelum menyimpan lagi.', 409);
        }
        if ($row) {
            $save = $db->prepare('UPDATE app_states SET payload = ?, revision = revision + 1, updated_at = UTC_TIMESTAMP() WHERE user_id = ?');
            $save->execute([$payload, $user['id']]);
        } else {
            $save = $db->prepare('INSERT INTO app_states (user_id, payload, revision, updated_at) VALUES (?, ?, 1, UTC_TIMESTAMP())');
            $save->execute([$user['id'], $payload]);
        }
        $db->commit();
        respond(['ok' => true, 'revision' => $currentRevision + 1]);
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($error instanceof PDOException && $error->getCode() === '23000') {
            fail('sync_conflict', 'Catatan berubah di perangkat lain. Muat ulang data terbaru sebelum menyimpan lagi.', 409);
        }
        if ($error instanceof JsonException || $error instanceof PDOException) {
            error_log('Rapi state save failed: ' . $error->getMessage());
        }
        fail('server_error', 'Catatan belum berhasil disimpan ke akun.', 500);
    }
}

if ($action === 'load' || $action === 'save') {
    fail('method_not_allowed', 'Metode permintaan tidak didukung.', 405);
}

fail('not_found', 'Permintaan API tidak dikenali.', 404);
