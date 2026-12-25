<?php
declare(strict_types=1);
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit;
}

try {
    $pdo = require __DIR__ . '/../config/db.php';
    $statement = $pdo->prepare(
        'SELECT id, name, role, review, photo
         FROM testimonials
         WHERE is_published = :published
         ORDER BY sort_order ASC, id ASC'
    );
    $statement->execute(['published' => 1]);
    $testimonials = $statement->fetchAll(PDO::FETCH_ASSOC);

    foreach ($testimonials as &$testimonial) {
        $testimonial['id'] = (int) $testimonial['id'];
    }
    unset($testimonial);

    echo json_encode(['success' => true, 'data' => $testimonials], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to load testimonials.']);
}
