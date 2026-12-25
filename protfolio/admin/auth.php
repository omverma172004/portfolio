<?php
declare(strict_types=1);
ini_set('display_errors', '0');

// Keep the admin session separate from the public contact-form session.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('PORTFOLIO_ADMIN');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Strict',
    'path' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/',
]);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

if (isset($_SESSION['admin_id']) && (!isset($_SESSION['last_activity']) || time() - $_SESSION['last_activity'] > 1800)) {
    unset($_SESSION['admin_id'], $_SESSION['last_activity']);
    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function admin_db(): PDO
{
    static $connection = null;
    if ($connection === null) {
        $connection = require __DIR__ . '/../config/db.php';
    }
    return $connection;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? null;
    if (!is_string($token) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid or expired form token. Reload the page and try again.');
    }
}

function admin_header(string $title): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' | Portfolio Admin</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="admin.css"><script src="admin-ui.js" defer></script></head><body data-page="' . e($title) . '">';
    if (!empty($_SESSION['admin_id'])) {
        $unread = null;
        try {
            $statement = admin_db()->prepare('SELECT COUNT(*) FROM messages WHERE is_read = ?');
            $statement->execute([0]);
            $unread = (int) $statement->fetchColumn();
        } catch (Throwable $error) {
            error_log('Unread message count unavailable: ' . $error->getMessage());
        }
        echo '<details class="admin-drawer" open><summary class="drawer-toggle" aria-label="Toggle navigation">☰</summary><aside class="admin-sidebar"><a class="brand" href="index.php">OV<span>ADMIN</span></a>';
        echo '<nav aria-label="Admin navigation"><a data-nav="Dashboard" href="index.php"><span aria-hidden="true">◫</span> Dashboard</a><a data-nav="Projects" href="projects.php"><span aria-hidden="true">◇</span> Projects</a><a data-nav="Testimonials" href="testimonials.php"><span aria-hidden="true">☆</span> Reviews</a>';
        echo '<a data-nav="Messages" href="messages.php"><span aria-hidden="true">✉</span> Messages';
        if ($unread !== null) echo '<span class="unread-count" aria-label="' . e($unread) . ' unread messages">' . e($unread) . '</span>';
        echo '</a><a data-nav="Settings" href="settings.php"><span aria-hidden="true">⚙</span> Settings</a>';
        echo '<form method="post" action="logout.php">' . csrf_field() . '<button type="submit">Log out</button></form></nav>';
        echo '</aside></details><header class="admin-topbar"><span>' . e($title) . '</span><span>Welcome, Om</span></header>';
    }
    echo '<main class="container">';
}

function admin_footer(): void
{
    echo '</main></body></html>';
}
