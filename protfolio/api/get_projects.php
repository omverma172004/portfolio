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
        'SELECT id, title, description, image, image_alt, tech_tags, live_url, github_url
         FROM projects
         WHERE is_published = :published
         ORDER BY sort_order ASC, id ASC'
    );
    $statement->execute(['published' => 1]);
    $projects = $statement->fetchAll(PDO::FETCH_ASSOC);

    foreach ($projects as &$project) {
        $project['id'] = (int) $project['id'];
        $project['tech_tags'] = json_decode($project['tech_tags'], true, 512, JSON_THROW_ON_ERROR);
    }
    unset($project);

    echo json_encode(['success' => true, 'data' => $projects], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Unable to load projects.']);
}
