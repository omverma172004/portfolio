<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_admin();
$pdo = admin_db();

$id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
$values = ['title' => '', 'description' => '', 'image_alt' => '', 'tech_tags' => '', 'live_url' => '',
    'github_url' => '', 'sort_order' => '0', 'is_published' => 1, 'image' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $postedId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    if ($action === 'delete' && $postedId) {
        $statement = $pdo->prepare('DELETE FROM projects WHERE id = ?');
        $statement->execute([$postedId]);
        header('Location: projects.php');
        exit;
    }
    if ($action !== 'save') {
        http_response_code(400);
        exit('Invalid request.');
    }
    $id = $postedId;
    $existing = null;
    if ($id) {
        $statement = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
        $statement->execute([$id]);
        $existing = $statement->fetch();
        if (!$existing) {
            http_response_code(404);
            exit('Project not found.');
        }
    }
    foreach (['title', 'description', 'image_alt', 'tech_tags', 'live_url', 'github_url', 'sort_order'] as $key) {
        $values[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }
    $values['is_published'] = isset($_POST['is_published']) ? 1 : 0;
    $values['image'] = $existing['image'] ?? '';

    foreach (['title' => 200, 'description' => 10000, 'image_alt' => 255, 'tech_tags' => 2000] as $key => $limit) {
        $length = preg_match_all('/./us', $values[$key]);
        if (($key === 'title' || $key === 'description') && $values[$key] === '') {
            $errors[] = ucfirst(str_replace('_', ' ', $key)) . ' is required.';
        } elseif ($length === false || $length > $limit) {
            $errors[] = ucfirst(str_replace('_', ' ', $key)) . ' must be valid text within ' . $limit . ' characters.';
        }
    }
    foreach (['live_url', 'github_url'] as $key) {
        $url = $values[$key];
        if ($url !== '' && (strlen($url) > 500 || !filter_var($url, FILTER_VALIDATE_URL)
            || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))) {
            $errors[] = 'Enter a valid HTTP or HTTPS ' . str_replace('_', ' ', $key) . '.';
        }
    }
    $sortOrder = filter_var($values['sort_order'], FILTER_VALIDATE_INT,
        ['options' => ['min_range' => -2147483648, 'max_range' => 2147483647]]);
    if ($sortOrder === false) $errors[] = 'Sort order must be a whole number.';
    $tags = array_values(array_filter(array_map('trim', explode(',', $values['tech_tags'])), 'strlen'));
    $tagsJson = json_encode($tags, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    $upload = $_FILES['image'] ?? null;
    $uploadMime = null;
    $extension = null;
    if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 2 * 1024 * 1024 || $upload['size'] < 1
            || !is_uploaded_file($upload['tmp_name'])) {
            $errors[] = 'The image must upload successfully and be no larger than 2 MB.';
        } else {
            $uploadMime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
            $imageInfo = @getimagesize($upload['tmp_name']);
            if (!isset($types[$uploadMime]) || !$imageInfo || ($imageInfo['mime'] ?? '') !== $uploadMime) {
                $errors[] = 'Choose a valid JPG, PNG, or WebP image.';
            } else {
                $extension = $types[$uploadMime];
            }
        }
    }

    if (!$errors) {
        $newFile = null;
        if ($extension) {
            $folder = dirname(__DIR__) . '/uploads/projects';
            if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
                $errors[] = 'The upload directory is unavailable.';
            } else {
                $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                $newFile = $folder . '/' . $filename;
                if (!move_uploaded_file($upload['tmp_name'], $newFile)) {
                    $newFile = null;
                    $errors[] = 'Unable to save the uploaded image.';
                } else {
                    $values['image'] = './uploads/projects/' . $filename;
                }
            }
        }
        if (!$errors) {
            $params = [
                'title' => $values['title'], 'description' => $values['description'],
                'image' => $values['image'], 'image_alt' => $values['image_alt'], 'tech_tags' => $tagsJson,
                'live_url' => $values['live_url'], 'github_url' => $values['github_url'],
                'sort_order' => $sortOrder, 'is_published' => $values['is_published'],
            ];
            try {
                if ($id) {
                    $params['id'] = $id;
                    $statement = $pdo->prepare('UPDATE projects SET title=:title, description=:description, image=:image,
                        image_alt=:image_alt, tech_tags=:tech_tags, live_url=:live_url, github_url=:github_url,
                        sort_order=:sort_order, is_published=:is_published WHERE id=:id');
                } else {
                    $statement = $pdo->prepare('INSERT INTO projects
                        (title, description, image, image_alt, tech_tags, live_url, github_url, sort_order, is_published)
                        VALUES (:title, :description, :image, :image_alt, :tech_tags, :live_url, :github_url, :sort_order, :is_published)');
                }
                $statement->execute($params);
                header('Location: projects.php');
                exit;
            } catch (PDOException $exception) {
                if ($newFile) unlink($newFile);
                error_log('Project save failed: ' . $exception->getMessage());
                $errors[] = 'Unable to save the project. Please try again.';
            }
        }
    }
} elseif ($id) {
    $statement = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
    $statement->execute([$id]);
    $project = $statement->fetch();
    if (!$project) {
        http_response_code(404);
        exit('Project not found.');
    }
    $values = $project;
    $tags = json_decode($project['tech_tags'], true);
    $values['tech_tags'] = is_array($tags) ? implode(', ', $tags) : '';
}

$statement = $pdo->prepare('SELECT id, title, is_published FROM projects ORDER BY sort_order, id');
$statement->execute();
$projects = $statement->fetchAll();
admin_header('Projects');
?>
<h1>Projects</h1>
<?php if ($errors): ?>
<div class="alert" role="alert"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<section class="panel">
  <h2><?= $id ? 'Edit project' : 'Add project' ?></h2>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <?php if ($id): ?><input type="hidden" name="id" value="<?= e((string) $id) ?>"><?php endif; ?>
    <label for="title">Title</label>
    <input id="title" name="title" required maxlength="200" value="<?= e($values['title']) ?>">
    <label for="description">Description</label>
    <textarea id="description" name="description" required maxlength="10000" rows="4"><?= e($values['description']) ?></textarea>
    <label for="image">Project image</label>
    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
    <small>JPG, PNG or WebP, up to 2 MB. <?= $values['image'] ? 'Leave blank to keep the current image.' : 'Optional.' ?></small>
    <label for="image_alt">Image description</label>
    <input id="image_alt" name="image_alt" maxlength="255" value="<?= e($values['image_alt']) ?>">
    <label for="tech_tags">Technologies, separated by commas</label>
    <input id="tech_tags" name="tech_tags" maxlength="2000" value="<?= e($values['tech_tags']) ?>">
    <label for="live_url">Live project URL</label>
    <input id="live_url" name="live_url" type="url" maxlength="500" value="<?= e($values['live_url']) ?>">
    <label for="github_url">GitHub URL</label>
    <input id="github_url" name="github_url" type="url" maxlength="500" value="<?= e($values['github_url']) ?>">
    <label for="sort_order">Sort order</label>
    <input id="sort_order" name="sort_order" type="number" min="-2147483648" max="2147483647" value="<?= e((string) $values['sort_order']) ?>" required>
    <label class="check"><input type="checkbox" name="is_published" value="1" <?= $values['is_published'] ? 'checked' : '' ?>> Published</label>
    <button type="submit">Save project</button>
    <?php if ($id): ?><a href="projects.php">Cancel</a><?php endif; ?>
  </form>
</section>
<section class="panel">
  <h2>All projects</h2>
  <?php if (!$projects): ?><p>No projects yet.</p><?php endif; ?>
  <?php foreach ($projects as $project): ?>
  <div class="list-row">
    <span><?= e($project['title']) ?> · <?= $project['is_published'] ? 'Published' : 'Draft' ?></span>
    <a href="projects.php?edit=<?= e((string) $project['id']) ?>">Edit</a>
    <form method="post" onsubmit="return confirm('Delete this project?')">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e((string) $project['id']) ?>">
      <button type="submit">Delete</button>
    </form>
  </div>
  <?php endforeach; ?>
</section>
<?php admin_footer(); ?>
