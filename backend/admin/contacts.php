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
        if ($id <= 0 || !in_array($status, ['new', 'in_review', 'resolved'], true)) {
            $errors[] = 'Valid ID and status are required.';
        } else {
            $stmt = $pdo->prepare('UPDATE contact_submissions SET status = :status, updated_at = NOW() WHERE id = :id');
            $stmt->execute(['status' => $status, 'id' => $id]);
            $success = 'Contact submission updated.';
        }
    }
}

$contacts = $pdo->query('SELECT id, name, email, message, status, created_at, updated_at FROM contact_submissions ORDER BY created_at DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section>
    <h2>Contact Submissions</h2>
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
                <th>Message</th>
                <th>Status</th>
                <th>Submitted</th>
                <th>Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contacts as $contact): ?>
                <tr>
                    <td><?= (int) $contact['id'] ?></td>
                    <td><?= htmlspecialchars($contact['name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($contact['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= nl2br(htmlspecialchars($contact['message'], ENT_QUOTES, 'UTF-8')) ?></td>
                    <td><?= htmlspecialchars($contact['status'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($contact['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($contact['updated_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <form method="post" class="actions">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id" value="<?= (int) $contact['id'] ?>">
                            <select name="status" required>
                                <option value="new" <?= $contact['status'] === 'new' ? 'selected' : '' ?>>New</option>
                                <option value="in_review" <?= $contact['status'] === 'in_review' ? 'selected' : '' ?>>In Review</option>
                                <option value="resolved" <?= $contact['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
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
