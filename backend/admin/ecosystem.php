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
            $description = trim($_POST['description'] ?? '');
            if ($title === '' || $description === '') {
                $errors[] = 'Title and description are required.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO ecosystems (title, description) VALUES (:title, :description)');
                $stmt->execute(['title' => $title, 'description' => $description]);
                $success = 'Ecosystem entry created.';
            }
        } elseif ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if ($id <= 0 || $title === '' || $description === '') {
                $errors[] = 'Valid ID, title, and description are required.';
            } else {
                $stmt = $pdo->prepare('UPDATE ecosystems SET title = :title, description = :description, updated_at = NOW() WHERE id = :id');
                $stmt->execute(['title' => $title, 'description' => $description, 'id' => $id]);
                $success = 'Ecosystem entry updated.';
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                $errors[] = 'Valid ID is required.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM ecosystems WHERE id = :id');
                $stmt->execute(['id' => $id]);
                $success = 'Ecosystem entry deleted.';
            }
        }
    }
}

$ecosystems = $pdo->query('SELECT id, title, description, created_at, updated_at FROM ecosystems ORDER BY created_at DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section>
    <h2>Ecosystem Entries</h2>
    <?php foreach ($errors as $error): ?>
        <p style="color: #b91c1c;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <p style="color: #047857;"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <h3>Create New Entry</h3>
    <form method="post">
        <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" required>
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4" required></textarea>
        <button type="submit">Create</button>
    </form>

    <h3>Update Entry</h3>
    <form method="post">
        <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="update">
        <label for="update-id">Entry ID</label>
        <input type="number" id="update-id" name="id" min="1" required>
        <label for="update-title">Title</label>
        <input type="text" id="update-title" name="title" required>
        <label for="update-description">Description</label>
        <textarea id="update-description" name="description" rows="4" required></textarea>
        <button type="submit">Update</button>
    </form>

    <h3>Existing Entries</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Description</th>
                <th>Created</th>
                <th>Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ecosystems as $item): ?>
                <tr>
                    <td><?= (int) $item['id'] ?></td>
                    <td><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= nl2br(htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8')) ?></td>
                    <td><?= htmlspecialchars($item['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($item['updated_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="actions">
                        <form method="post">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <button type="submit" class="action" onclick="return confirm('Delete this entry?')">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
