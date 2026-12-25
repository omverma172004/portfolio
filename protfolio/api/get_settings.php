<?php
declare(strict_types=1);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}
try {
    $pdo = require __DIR__ . '/../config/db.php';
    $statement = $pdo->prepare('SELECT email, phone, city, github, linkedin, instagram FROM settings WHERE id = ?');
    $statement->execute([1]);
    echo json_encode(['success' => true, 'data' => $statement->fetch() ?: null], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('Public settings unavailable: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Settings are unavailable.']);
}
