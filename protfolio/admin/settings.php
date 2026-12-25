<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_admin();
$pdo = admin_db();
$errors = [];
$notice = isset($_GET['saved']) ? 'Changes saved.' : '';
$fields = ['email', 'phone', 'city', 'github', 'linkedin', 'instagram'];
$statement = $pdo->prepare('SELECT email, phone, city, github, linkedin, instagram FROM settings WHERE id = ?');
$statement->execute([1]);
$settings = $statement->fetch() ?: array_fill_keys($fields, '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        foreach ($fields as $field) {
            $input = $_POST[$field] ?? '';
            $settings[$field] = is_string($input) ? trim($input) : '';
        }
        foreach (['email' => 254, 'phone' => 50, 'city' => 150, 'github' => 500, 'linkedin' => 500, 'instagram' => 500] as $field => $limit) {
            $length = preg_match_all('/./us', $settings[$field]);
            if ($length === false || $length > $limit) $errors[] = ucfirst($field) . ' exceeds its allowed length.';
        }
        if ($settings['email'] !== '' && !filter_var($settings['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        foreach (['github', 'linkedin', 'instagram'] as $field) {
            $url = $settings[$field];
            if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))) {
                $errors[] = ucfirst($field) . ' must be a valid HTTP or HTTPS URL.';
            }
        }
        if (!$errors) {
            $statement = $pdo->prepare('INSERT INTO settings (id, email, phone, city, github, linkedin, instagram) VALUES (1, :email, :phone, :city, :github, :linkedin, :instagram) ON DUPLICATE KEY UPDATE email=VALUES(email), phone=VALUES(phone), city=VALUES(city), github=VALUES(github), linkedin=VALUES(linkedin), instagram=VALUES(instagram)');
            $statement->execute($settings);
            header('Location: settings.php?saved=1');
            exit;
        }
    } elseif ($action === 'password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!is_string($old) || !is_string($new) || !is_string($confirm) || strlen($new) < 12 || strlen($new) > 72 || $new !== $confirm) {
            $errors[] = 'Enter a matching new password between 12 and 72 bytes.';
        } else {
            $statement = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
            $statement->execute([$_SESSION['admin_id']]);
            $hash = $statement->fetchColumn();
            if (!is_string($hash) || !password_verify($old, $hash)) {
                $errors[] = 'Current password is incorrect.';
            } else {
                $statement = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ? AND password_hash = ?');
                $statement->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id'], $hash]);
                if ($statement->rowCount() !== 1) {
                    $errors[] = 'The password was changed in another session. Please try again.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    header('Location: settings.php?saved=1');
                    exit;
                }
            }
        }
    } elseif ($action === 'resume') {
        $file = $_FILES['resume'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name']) || ($file['size'] ?? 0) < 1 || $file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Choose a PDF file of at most 5 MB.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $handle = fopen($file['tmp_name'], 'rb');
            $signature = $handle ? fread($handle, 5) : false;
            if ($handle) fclose($handle);
            if ($mime !== 'application/pdf' || $signature !== '%PDF-') {
                $errors[] = 'The uploaded file must be a valid PDF.';
            } else {
                $destination = dirname(__DIR__) . '/assets/resume.pdf';
                $temporary = dirname($destination) . '/.resume-' . bin2hex(random_bytes(16)) . '.tmp';
                if (!move_uploaded_file($file['tmp_name'], $temporary)) {
                    $errors[] = 'Could not save the uploaded file.';
                } elseif (!rename($temporary, $destination)) {
                    unlink($temporary);
                    $errors[] = 'Could not replace the resume. The previous file has been kept.';
                } else {
                    header('Location: settings.php?saved=1');
                    exit;
                }
            }
        }
    } else {
        http_response_code(400);
        exit('Invalid request.');
    }
}
admin_header('Settings');
?>
<h1>Settings</h1>
<?php if ($notice): ?><p class="success" role="status"><?= e($notice) ?></p><?php endif; ?>
<?php if ($errors): ?><div class="errors" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<section class="panel">
  <h2>Resume</h2>
  <p>Upload a PDF up to 5 MB. This replaces the current resume.</p>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="resume">
    <label for="resume">Resume PDF</label><input id="resume" name="resume" type="file" accept=".pdf,application/pdf" required>
    <button type="submit">Upload resume</button>
  </form>
</section>

<section class="panel">
  <h2>Contact &amp; social links</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <?php foreach (['email' => 'Email', 'phone' => 'Phone', 'city' => 'City', 'github' => 'GitHub', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram'] as $field => $label): ?>
      <label for="<?= e($field) ?>"><?= e($label) ?></label>
      <input id="<?= e($field) ?>" name="<?= e($field) ?>" type="<?= $field === 'email' ? 'email' : (in_array($field, ['github','linkedin','instagram'], true) ? 'url' : 'text') ?>" value="<?= e($settings[$field]) ?>">
    <?php endforeach; ?>
    <button type="submit">Save contact details</button>
  </form>
</section>

<section class="panel">
  <h2>Change password</h2>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <label for="old-password">Current password</label><input type="password" id="old-password" name="old_password" autocomplete="current-password" required>
    <label for="new-password">New password</label><input type="password" id="new-password" name="new_password" autocomplete="new-password" minlength="12" maxlength="72" required>
    <label for="confirm-password">Confirm new password</label><input type="password" id="confirm-password" name="confirm_password" autocomplete="new-password" minlength="12" maxlength="72" required>
    <button type="submit">Change password</button>
  </form>
</section>
<?php admin_footer(); ?>
