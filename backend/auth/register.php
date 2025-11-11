<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['_token'] ?? null)) {
        $errors[] = 'Invalid CSRF token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $passwordConfirmation = $_POST['password_confirmation'] ?? '';

        if ($name === '' || !$email || $password === '' || $passwordConfirmation === '') {
            $errors[] = 'All fields are required.';
        } elseif ($password !== $passwordConfirmation) {
            $errors[] = 'Passwords do not match.';
        } else {
            $pdo = db();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = 'Email already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :password_hash, :role)');
                $insert->execute([
                    'name' => $name,
                    'email' => $email,
                    'password_hash' => $hash,
                    'role' => 'user',
                ]);
                $success = 'Registration successful. You can now log in.';
            }
        }
    }
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Core Official</title>
    <link rel="stylesheet" href="/backend/assets/admin.css">
</head>
<body>
    <main class="admin-content">
        <h1>Register</h1>
        <?php foreach ($errors as $error): ?>
            <p style="color: #b91c1c;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>
        <?php if ($success): ?>
            <p style="color: #047857;"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" action="">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <label for="name">Full Name</label>
            <input type="text" name="name" id="name" required>

            <label for="email">Email</label>
            <input type="email" name="email" id="email" required>

            <label for="password">Password</label>
            <input type="password" name="password" id="password" required minlength="8">

            <label for="password_confirmation">Confirm Password</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required minlength="8">

            <button type="submit">Register</button>
        </form>
        <p>Already registered? <a href="/backend/auth/login.php">Log in</a></p>
    </main>
</body>
</html>
