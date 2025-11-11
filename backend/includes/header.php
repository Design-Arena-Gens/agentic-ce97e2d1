<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Core Official Admin</title>
    <link rel="stylesheet" href="/backend/assets/admin.css">
</head>
<body>
    <header class="admin-header">
        <h1>Core Official Admin</h1>
        <nav>
            <ul>
                <li><a href="/backend/admin/index.php">Dashboard</a></li>
                <li><a href="/backend/admin/ecosystem.php">Ecosystem</a></li>
                <li><a href="/backend/admin/products.php">Products</a></li>
                <li><a href="/backend/admin/news.php">News</a></li>
                <li><a href="/backend/admin/contacts.php">Contacts</a></li>
                <li><a href="/backend/admin/careers.php">Careers</a></li>
                <li><a href="/backend/admin/users.php">Users</a></li>
            </ul>
        </nav>
        <div class="admin-user">
            <?php if ($user): ?>
                <span><?= htmlspecialchars($user['name'] ?? $user['email'], ENT_QUOTES, 'UTF-8') ?></span>
                <form action="/backend/auth/logout.php" method="post">
                    <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit">Logout</button>
                </form>
            <?php endif; ?>
        </div>
    </header>
    <main class="admin-content">
