<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_admin();
$pdo = admin_db();
$errors = [];
$edit = ['id' => '', 'name' => '', 'role' => '', 'review' => '', 'photo' => '', 'sort_order' => '0', 'is_published' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($action === 'delete') {
        if (!$id) {
            http_response_code(400);
            exit('Invalid testimonial.');
        }
        $stmt = $pdo->prepare('DELETE FROM testimonials WHERE id = ?');
        $stmt->execute([$id]);
        header('Location: testimonials.php');
        exit;
    }
    if ($action !== 'save') {
        http_response_code(400);
        exit('Invalid action.');
    }

    $submittedId = $_POST['id'] ?? '';
    if (!is_string($submittedId) || ($submittedId !== '' && !$id)) {
        http_response_code(400);
        exit('Invalid testimonial.');
    }
    $existingPhoto = '';
    if ($id) {
        $stmt = $pdo->prepare('SELECT photo FROM testimonials WHERE id = ?');
        $stmt->execute([$id]);
        $existingPhoto = $stmt->fetchColumn();
        if ($existingPhoto === false) {
            http_response_code(404);
            exit('Testimonial not found.');
        }
    }

    foreach (['name' => 150, 'role' => 200, 'review' => 5000] as $field => $max) {
        $raw = $_POST[$field] ?? null;
        $value = is_string($raw) ? trim($raw) : '';
        $length = preg_match_all('/./us', $value);
        if ($value === '' || $length === false || $length > $max) {
            $errors[] = ucfirst($field) . ' is required and must be at most ' . $max . ' characters.';
        }
        $edit[$field] = $value;
    }
    $order = filter_var($_POST['sort_order'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]);
    if ($order === false) {
        $errors[] = 'Display order must be a valid integer.';
    }
    $edit['id'] = $id ?: '';
    $edit['sort_order'] = is_string($_POST['sort_order'] ?? null) ? $_POST['sort_order'] : '0';
    $edit['is_published'] = isset($_POST['is_published']) ? 1 : 0;
    $edit['photo'] = $existingPhoto;

    $upload = $_FILES['photo'] ?? null;
    $tempFile = null;
    $extension = null;
    if ($upload && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !isset($upload['tmp_name'], $upload['size']) || !is_string($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name']) || $upload['size'] <= 0 || $upload['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Upload a valid image no larger than 2 MB.';
        } else {
            $info = @getimagesize($upload['tmp_name']);
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
            $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!$info || !isset($types[$mime]) || $info['mime'] !== $mime) {
                $errors[] = 'Photo must be a JPEG, PNG, or WebP image.';
            } else {
                $tempFile = $upload['tmp_name'];
                $extension = $types[$mime];
            }
        }
    }

    if (!$errors) {
        $newFile = null;
        if ($tempFile !== null) {
            $directory = dirname(__DIR__) . '/uploads/testimonials';
            if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
                $errors[] = 'Unable to create the upload directory.';
            } else {
                $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                $newFile = $directory . '/' . $filename;
                if (!move_uploaded_file($tempFile, $newFile)) {
                    $newFile = null;
                    $errors[] = 'Unable to save the photo.';
                } else {
                    $existingPhoto = 'uploads/testimonials/' . $filename;
                }
            }
        }
        if (!$errors) {
            try {
                if ($id) {
                    $stmt = $pdo->prepare('UPDATE testimonials SET name = ?, role = ?, review = ?, photo = ?, sort_order = ?, is_published = ? WHERE id = ?');
                    $stmt->execute([$edit['name'], $edit['role'], $edit['review'], $existingPhoto, $order, $edit['is_published'], $id]);
                } else {
                    $stmt = $pdo->prepare('INSERT INTO testimonials (name, role, review, photo, sort_order, is_published) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$edit['name'], $edit['role'], $edit['review'], $existingPhoto, $order, $edit['is_published']]);
                }
                header('Location: testimonials.php');
                exit;
            } catch (Throwable $exception) {
                if ($newFile !== null) {
                    @unlink($newFile);
                }
                error_log('Testimonial save failed: ' . $exception->getMessage());
                $errors[] = 'Unable to save the testimonial. Please try again.';
            }
        }
    }
} elseif (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id) {
        http_response_code(400);
        exit('Invalid testimonial.');
    }
    $stmt = $pdo->prepare('SELECT id, name, role, review, photo, sort_order, is_published FROM testimonials WHERE id = ?');
    $stmt->execute([$id]);
    $edit = $stmt->fetch();
    if (!$edit) {
        http_response_code(404);
        exit('Testimonial not found.');
    }
}

$items = $pdo->query('SELECT id, name, role, sort_order, is_published FROM testimonials ORDER BY sort_order, id')->fetchAll();
admin_header('Testimonials');
?>
    <h1>Testimonials</h1>
    <section class="panel">
      <h2><?= $edit['id'] ? 'Edit testimonial' : 'Add testimonial' ?></h2>
      <?php if ($errors): ?><div class="errors" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= e((string)$edit['id']) ?>">
        <label><span>Name</span> <input type="text" name="name" required maxlength="150" value="<?= e($edit['name']) ?>"></label>
        <label><span>Role</span> <input type="text" name="role" required maxlength="200" value="<?= e($edit['role']) ?>"></label>
        <label><span>Review</span> <textarea name="review" required maxlength="5000" rows="5"><?= e($edit['review']) ?></textarea></label>
        <label><span>Photo</span> <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <p>JPEG, PNG or WebP, up to 2 MB. <?= $edit['photo'] !== '' ? 'Leave empty to keep the current photo.' : 'Optional.' ?></p>
        <label><span>Display order</span> <input type="number" name="sort_order" value="<?= e((string)$edit['sort_order']) ?>" required></label>
        <label><input type="checkbox" name="is_published" value="1" <?= $edit['is_published'] ? 'checked' : '' ?>> Published</label>
        <button type="submit">Save testimonial</button>
        <?php if ($edit['id']): ?><a href="testimonials.php">Cancel</a><?php endif; ?>
      </form>
    </section>
    <section class="panel">
      <h2>All testimonials</h2>
      <?php if (!$items): ?><p>No testimonials yet.</p><?php endif; ?>
      <?php foreach ($items as $item): ?>
        <article class="list-row">
          <div><strong><?= e($item['name']) ?></strong><br><?= e($item['role']) ?> · <?= $item['is_published'] ? 'Published' : 'Hidden' ?></div>
          <div class="actions">
            <a href="testimonials.php?edit=<?= (int)$item['id'] ?>">Edit</a>
            <form method="post" onsubmit="return confirm('Delete this testimonial?')">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button type="submit">Delete</button>
            </form>
          </div>
        </article>
      <?php endforeach; ?>
    </section>
<?php admin_footer(); ?>

