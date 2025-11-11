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
        if ($action === 'update_role') {
            $id = (int) ($_POST['id'] ?? 0);
            $role = $_POST['role'] ?? '';
            if ($id <= 0 || !in_array($role, ['user', 'admin'], true)) {
                $errors[] = 'Valid ID and role are required.';
            } else {
                $stmt = $pdo->prepare('UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id');
                $stmt->execute(['role' => $role, 'id' => $id]);
                $success = 'User role updated.';
            }
        } elseif ($action === 'reset_password') {
            $id = (int) ($_POST['id'] ?? 0);
            $password = $_POST['password'] ?? '';
            if ($id <= 0 || strlen($password) < 8) {
                $errors[] = 'Valid ID and password (min 8 characters) are required.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET password_hash = :password_hash, updated_at = NOW() WHERE id = :id');
                $stmt->execute(['password_hash' => $hash, 'id' => $id]);
                $success = 'User password reset.';
            }
        } elseif ($action === 'delete_user') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                $errors[] = 'Valid ID is required.';
            } elseif ($id === (int) current_user()['id']) {
                $errors[] = 'You cannot delete your own account.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $stmt->execute(['id' => $id]);
                $success = 'User deleted.';
            }
        }
    }
}

$users = $pdo->query('SELECT id, name, email, role, created_at, updated_at FROM users ORDER BY created_at DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section>
    <h2>User Management</h2>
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
                <th>Role</th>
                <th>Created</th>
                <th>Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= (int) $user['id'] ?></td>
                    <td><?= htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($user['role'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($user['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($user['updated_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <form method="post" class="actions">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                            <input type="hidden" name="action" value="update_role">
                            <select name="role" required>
                                <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                            <button type="submit" class="action">Update Role</button>
                        </form>
                        <form method="post" class="actions">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                            <input type="hidden" name="action" value="reset_password">
                            <input type="password" name="password" placeholder="New password" minlength="8" required>
                            <button type="submit" class="action">Reset Password</button>
                        </form>
                        <form method="post" class="actions" onsubmit="return confirm('Delete this user?');">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                            <input type="hidden" name="action" value="delete_user">
                            <button type="submit" class="action">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
