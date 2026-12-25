<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_admin();
$pdo = admin_db();

$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = $_POST['action'] ?? '';
    if (!$id || !in_array($action, ['read', 'delete'], true)) {
        http_response_code(400);
        exit('Invalid request.');
    }
    if ($action === 'read') {
        $statement = $pdo->prepare('UPDATE messages SET is_read = ? WHERE id = ?');
        $statement->execute([1, $id]);
    } else {
        $statement = $pdo->prepare('DELETE FROM messages WHERE id = ?');
        $statement->execute([$id]);
    }
    header('Location: messages.php?page=' . $page);
    exit;
}

$countStatement = $pdo->prepare('SELECT COUNT(*) FROM messages');
$countStatement->execute();
$total = (int) $countStatement->fetchColumn();
$pages = max(1, (int) ceil($total / 10));
$page = min($page, $pages);
$statement = $pdo->prepare('SELECT id, name, email, phone, message, created_at, is_read FROM messages ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset');
$statement->bindValue(':limit', 10, PDO::PARAM_INT);
$statement->bindValue(':offset', ($page - 1) * 10, PDO::PARAM_INT);
$statement->execute();
$messages = $statement->fetchAll();
admin_header('Messages');
?>
<h1>Messages</h1>
<p class="messages-intro"><?= e($total) ?> messages</p>
<?php if (!$messages): ?>
  <section class="panel"><p>No messages yet.</p></section>
<?php endif; ?>
<div class="message-list">
<?php foreach ($messages as $message): ?>
  <article class="message-card <?= $message['is_read'] ? '' : 'unread' ?>">
    <div class="message-card-top">
      <strong><?= e($message['name']) ?></strong>
      <?php if (!$message['is_read']): ?><span class="badge pending">Unread</span><?php endif; ?>
    </div>
    <p class="message-email"><?= e($message['email']) ?></p>
    <p class="message-preview"><?= e($message['message']) ?></p>
    <div class="message-card-bottom"><time><?= e($message['created_at']) ?></time>
      <button type="button" class="button message-open" data-dialog="message-<?= (int) $message['id'] ?>">Open message</button>
    </div>
  </article>
  <dialog class="message-dialog" id="message-<?= (int) $message['id'] ?>" aria-labelledby="message-title-<?= (int) $message['id'] ?>">
    <div class="dialog-header"><h2 id="message-title-<?= (int) $message['id'] ?>"><?= e($message['name']) ?></h2>
      <button type="button" class="dialog-close" aria-label="Close message">×</button></div>
    <p><?= e($message['email']) ?> · <time><?= e($message['created_at']) ?></time></p>
    <?php if (!empty($message['phone'])): ?><p>Phone: <?= e($message['phone']) ?></p><?php endif; ?>
    <p class="message-full"><?= e($message['message']) ?></p>
    <div class="dialog-actions">
      <?php if (!$message['is_read']): ?>
      <form method="post" action="messages.php?page=<?= $page ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $message['id'] ?>"><input type="hidden" name="action" value="read">
        <button type="submit">Mark as read</button>
      </form>
      <?php endif; ?>
      <?php if (filter_var($message['email'], FILTER_VALIDATE_EMAIL)): ?>
      <a class="button" href="mailto:<?= e(rawurlencode($message['email'])) ?>">Reply</a>
      <?php endif; ?>
      <form method="post" action="messages.php?page=<?= $page ?>" onsubmit="return confirm('Delete this message?')">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $message['id'] ?>"><input type="hidden" name="action" value="delete">
        <button class="danger-button" type="submit">Delete</button>
      </form>
    </div>
  </dialog>
<?php endforeach; ?>
</div>
<?php if ($pages > 1): ?>
<nav class="pagination" aria-label="Messages pages">
  <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>">Previous</a><?php endif; ?>
  <span>Page <?= $page ?> of <?= $pages ?></span>
  <?php if ($page < $pages): ?><a href="?page=<?= $page + 1 ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
<script src="messages.js" defer></script>
<?php admin_footer(); ?>
