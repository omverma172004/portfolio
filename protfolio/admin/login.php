<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';

if (!empty($_SESSION['admin_id'])) {
    $_SESSION['last_activity'] = time();
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $lockedUntil = $_SESSION['login_locked_until'] ?? 0;
    if ($lockedUntil > time()) {
        http_response_code(429);
        $error = 'Too many attempts. Please try again in 15 minutes.';
    } elseif (!is_string($username) || !is_string($password) || strlen($username) > 100 || strlen($password) > 1024) {
        $error = 'Invalid username or password.';
    } else {
        try {
            $statement = admin_db()->prepare('SELECT id, password_hash FROM admins WHERE username = :username LIMIT 1');
            $statement->execute(['username' => trim($username)]);
            $admin = $statement->fetch();
            // Verify a fixed valid hash for missing accounts to avoid a fast username check.
            $hash = $admin['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
            if (password_verify($password, $hash) && $admin) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int) $admin['id'];
                unset($_SESSION['login_failures'], $_SESSION['login_locked_until']);
                $_SESSION['last_activity'] = time();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: index.php');
                exit;
            }
            $error = 'Invalid username or password.';
            $_SESSION['login_failures'] = ($_SESSION['login_failures'] ?? 0) + 1;
            if ($_SESSION['login_failures'] >= 5) {
                $_SESSION['login_locked_until'] = time() + 900;
                $_SESSION['login_failures'] = 0;
            }
        } catch (Throwable $exception) {
            error_log('Admin login failed: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'Sign-in is temporarily unavailable. Please try again.';
        }
    }
}

admin_header('Sign in');
?>
<section class="login-card">
  <h1>Admin login</h1>
  <?php if ($error !== ''): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" action="login.php">
    <?= csrf_field() ?>
    <label for="username">Username</label>
    <input id="username" name="username" autocomplete="username" maxlength="100" required>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" maxlength="1024" required>
    <button type="submit">Sign in</button>
  </form>
</section>
<?php admin_footer(); ?>
