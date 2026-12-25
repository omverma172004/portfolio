<?php
declare(strict_types=1);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function respond(int $status, string $message, array $extra = []): never
{
    http_response_code($status);
    echo json_encode(['success' => $status >= 200 && $status < 300, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, 'Method not allowed.');
}
$contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
if ($contentType === 'application/json') {
    $body = file_get_contents('php://input', false, null, 0, 65537);
    if ($body === false || strlen($body) > 65536) respond(413, 'Request is too large.');
    try {
        $data = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        respond(400, 'Invalid JSON.');
    }
    if (!is_object($data)) respond(400, 'Invalid request.');
} elseif (in_array($contentType, ['application/x-www-form-urlencoded', 'multipart/form-data'], true)) {
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) respond(413, 'Request is too large.');
    $data = (object) $_POST;
} else {
    respond(415, 'Send JSON or form data.');
}

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
if (!session_start()) respond(500, 'Unable to start a secure session.');
$expected = $_SESSION['contact_csrf_token'] ?? null;
session_write_close();
if (!is_string($expected) || !is_string($data->csrf_token ?? null) || !hash_equals($expected, $data->csrf_token)) {
    respond(403, 'Your session expired. Please try again.');
}
$errors = [];
$values = [];
foreach (['name' => 100, 'email' => 254, 'message' => 5000] as $field => $maximum) {
    $input = $data->$field ?? null;
    if (!is_string($input)) {
        $errors[$field] = 'Please fill out this field.';
        continue;
    }
    $value = trim($input);
    $value = preg_replace($field === 'message' ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', '', $value);
    if ($value === null) {
        $errors[$field] = 'Enter valid text.';
        continue;
    }
    $length = preg_match_all('/./us', $value);
    if ($value === '' || $length === false || $length > $maximum || ($field === 'message' && $length < 10)) {
        $errors[$field] = $field === 'message' ? 'Message must be 10 to 5000 characters.' : 'Please enter valid text within ' . $maximum . ' characters.';
    } else {
        $values[$field] = $value;
    }
}
if (isset($values['email']) && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Enter a valid email address.';
}
$phone = $data->phone ?? '';
if (!is_string($phone) || strlen($phone) > 30) {
    $errors['phone'] = 'Enter a valid phone number.';
} else {
    $phone = trim($phone);
    if ($phone !== '') {
        $digits = preg_replace('/\D/', '', $phone);
        if (!preg_match('/^\+?[0-9 ()-]+$/', $phone) || strlen($digits) < 7 || strlen($digits) > 15) {
            $errors['phone'] = 'Phone must contain 7 to 15 digits.';
        } else {
            $phone = (str_starts_with($phone, '+') ? '+' : '') . $digits;
        }
    }
}
if ($errors) respond(422, 'Please check the highlighted fields.', ['fields' => $errors]);

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (!filter_var($ip, FILTER_VALIDATE_IP)) respond(400, 'Unable to identify the connection.');
try {
    $pdo = require __DIR__ . '/../config/db.php';
    $key = hash('sha256', $ip);
    $pdo->beginTransaction();
    $limit = $pdo->prepare('INSERT INTO contact_rate_limits (ip_hash, window_start, attempts) VALUES (?, NOW(), 1)
        ON DUPLICATE KEY UPDATE attempts = IF(window_start <= NOW() - INTERVAL 1 HOUR, 1, attempts + 1),
        window_start = IF(window_start <= NOW() - INTERVAL 1 HOUR, NOW(), window_start)');
    $limit->execute([$key]);
    $count = $pdo->prepare('SELECT attempts FROM contact_rate_limits WHERE ip_hash = ? FOR UPDATE');
    $count->execute([$key]);
    $attempts = (int) $count->fetchColumn();
    $pdo->commit();
    if ($attempts > 5) {
        header('Retry-After: 3600');
        respond(429, 'Too many messages. Please try again later.');
    }
    $insert = $pdo->prepare('INSERT INTO messages (name, email, phone, message) VALUES (:name, :email, :phone, :message)');
    $insert->execute(['name' => $values['name'], 'email' => $values['email'], 'phone' => $phone === '' ? null : $phone, 'message' => $values['message']]);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('Contact submission failed: ' . $error->getMessage());
    respond(500, 'Unable to send your message. Please try again later.');
}
respond(201, 'Thanks! Your message has been sent.');
