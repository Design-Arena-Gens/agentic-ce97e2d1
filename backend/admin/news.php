<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!user_has_role('admin')) {
    header('Location: /backend/admin/index.php');
    exit;
}

$pdo = db();
$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['_token'] ?? null)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'create') {
            $title = trim($_POST['title'] ?? '');
            $slug = trim($_POST['slug'] ?? '');
            $summary = trim($_POST['summary'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $imagePath = trim($_POST['image_path'] ?? '');
            $publishedAt = $_POST['published_at'] ?? null;

            if ($title === '' || $slug === '' || $summary === '' || $content === '') {
                $errors[] = 'Title, slug, summary, and content are required.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO news (title, slug, summary, content, image_path, published_at) VALUES (:title, :slug, :summary, :content, :image_path, :published_at)');
                $stmt->execute([
                    'title' => $title,
                    'slug' => $slug,
                    'summary' => $summary,
                    'content' => $content,
                    'image_path' => $imagePath !== '' ? $imagePath : null,
                    'published_at' => $publishedAt !== '' ? $publishedAt : null,
                ]);
                $success = 'News article created.';
            }
        } elseif ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $slug = trim($_POST['slug'] ?? '');
            $summary = trim($_POST['summary'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $imagePath = trim($_POST['image_path'] ?? '');
            $publishedAt = $_POST['published_at'] ?? null;
            if ($id <= 0 || $title === '' || $slug === '' || $summary === '' || $content === '') {
                $errors[] = 'Valid ID, title, slug, summary, and content are required.';
            } else {
                $stmt = $pdo->prepare('UPDATE news SET title = :title, slug = :slug, summary = :summary, content = :content, image_path = :image_path, published_at = :published_at, updated_at = NOW() WHERE id = :id');
                $stmt->execute([
                    'id' => $id,
                    'title' => $title,
                    'slug' => $slug,
                    'summary' => $summary,
                    'content' => $content,
                    'image_path' => $imagePath !== '' ? $imagePath : null,
                    'published_at' => $publishedAt !== '' ? $publishedAt : null,
                ]);
                $success = 'News article updated.';
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                $errors[] = 'Valid ID is required.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM news WHERE id = :id');
                $stmt->execute(['id' => $id]);
                $success = 'News article deleted.';
            }
        }
    }
}

$articles = $pdo->query('SELECT id, title, slug, summary, image_path, published_at, created_at, updated_at FROM news ORDER BY published_at DESC, created_at DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section>
    <h2>News Articles</h2>
    <?php foreach ($errors as $error): ?>
        <p style="color: #b91c1c;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <p style="color: #047857;"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <h3>Create Article</h3>
    <form method="post">
        <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create">
        <label for="news-title">Title</label>
        <input type="text" id="news-title" name="title" required>
        <label for="news-slug">Slug</label>
        <input type="text" id="news-slug" name="slug" required>
        <label for="news-summary">Summary</label>
        <textarea id="news-summary" name="summary" rows="3" required></textarea>
        <label for="news-content">Content</label>
        <textarea id="news-content" name="content" rows="6" required></textarea>
        <label for="news-image">Image Path</label>
        <input type="text" id="news-image" name="image_path" placeholder="/backend/uploads/news/example.jpg">
        <label for="news-published">Published At</label>
        <input type="datetime-local" id="news-published" name="published_at">
        <button type="submit">Create</button>
    </form>

    <h3>Update Article</h3>
    <form method="post">
        <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="update">
        <label for="update-news-id">Article ID</label>
        <input type="number" id="update-news-id" name="id" min="1" required>
        <label for="update-news-title">Title</label>
        <input type="text" id="update-news-title" name="title" required>
        <label for="update-news-slug">Slug</label>
        <input type="text" id="update-news-slug" name="slug" required>
        <label for="update-news-summary">Summary</label>
        <textarea id="update-news-summary" name="summary" rows="3" required></textarea>
        <label for="update-news-content">Content</label>
        <textarea id="update-news-content" name="content" rows="6" required></textarea>
        <label for="update-news-image">Image Path</label>
        <input type="text" id="update-news-image" name="image_path" placeholder="/backend/uploads/news/example.jpg">
        <label for="update-news-published">Published At</label>
        <input type="datetime-local" id="update-news-published" name="published_at">
        <button type="submit">Update</button>
    </form>

    <h3>Articles</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Slug</th>
                <th>Summary</th>
                <th>Image</th>
                <th>Published</th>
                <th>Created</th>
                <th>Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($articles as $article): ?>
                <tr>
                    <td><?= (int) $article['id'] ?></td>
                    <td><?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($article['slug'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= nl2br(htmlspecialchars($article['summary'], ENT_QUOTES, 'UTF-8')) ?></td>
                    <td><?= htmlspecialchars($article['image_path'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($article['published_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($article['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($article['updated_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="actions">
                        <form method="post">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                            <button type="submit" class="action" onclick="return confirm('Delete this article?')">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
