<?php
declare(strict_types=1);
require __DIR__ . '/auth.php';
require_admin();

$count = null;
try {
    $statement = admin_db()->prepare('SELECT COUNT(*) FROM messages');
    $statement->execute();
    $count = (int) $statement->fetchColumn();
} catch (Throwable $error) {
    error_log('Admin dashboard: ' . $error->getMessage());
}
admin_header('Dashboard');
?>
<div>
  <h1>Dashboard</h1>
  <?php if ($count === null): ?>
    <p class="error" role="alert">Unable to load the message count. Check the database connection.</p>
  <?php else: ?>
    <div class="stat"><span>Messages received</span><strong><?= e($count) ?></strong></div>
  <?php endif; ?>
  <div class="dashboard-links">
    <a class="button" href="projects.php">Manage projects</a>
    <a class="button secondary" href="testimonials.php">Manage testimonials</a>
  </div>
</div>
<?php admin_footer(); ?>
