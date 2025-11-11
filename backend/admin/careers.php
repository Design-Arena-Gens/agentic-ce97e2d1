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
        $id = (int) ($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if ($id <= 0 || !in_array($status, ['new', 'in_review', 'accepted', 'rejected'], true)) {
            $errors[] = 'Valid ID and status are required.';
        } else {
            $stmt = $pdo->prepare('UPDATE career_applications SET status = :status, updated_at = NOW() WHERE id = :id');
            $stmt->execute(['status' => $status, 'id' => $id]);
            $success = 'Career application updated.';
        }
    }
}

$applications = $pdo->query('SELECT id, name, email, phone, position, cv_path, cover_letter, status, created_at, updated_at FROM career_applications ORDER BY created_at DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section>
    <h2>Career Applications</h2>
    <?php foreach ($errors as $error): ?>
        <p style="color: #b91c1c;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <p style="color: #047857;"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Position</th>
                <th>CV</th>
                <th>Cover Letter</th>
                <th>Status</th>
                <th>Submitted</th>
                <th>Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($applications as $application): ?>
                <tr>
                    <td><?= (int) $application['id'] ?></td>
                    <td><?= htmlspecialchars($application['name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($application['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($application['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($application['position'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?php if ($application['cv_path']): ?>
                            <a href="<?= htmlspecialchars($application['cv_path'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Download</a>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                    <td><?= nl2br(htmlspecialchars($application['cover_letter'] ?? '', ENT_QUOTES, 'UTF-8')) ?></td>
                    <td><?= htmlspecialchars($application['status'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($application['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($application['updated_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <form method="post" class="actions">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id" value="<?= (int) $application['id'] ?>">
                            <select name="status" required>
                                <option value="new" <?= $application['status'] === 'new' ? 'selected' : '' ?>>New</option>
                                <option value="in_review" <?= $application['status'] === 'in_review' ? 'selected' : '' ?>>In Review</option>
                                <option value="accepted" <?= $application['status'] === 'accepted' ? 'selected' : '' ?>>Accepted</option>
                                <option value="rejected" <?= $application['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                            <button type="submit" class="action">Update</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
