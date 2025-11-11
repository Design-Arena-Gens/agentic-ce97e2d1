<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';
if (!user_has_role('admin')) {
    header('Location: /backend/auth/login.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';

$pdo = db();

$counts = [
    'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'products' => (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'ecosystems' => (int) $pdo->query('SELECT COUNT(*) FROM ecosystems')->fetchColumn(),
    'news' => (int) $pdo->query('SELECT COUNT(*) FROM news')->fetchColumn(),
    'contacts' => (int) $pdo->query('SELECT COUNT(*) FROM contact_submissions WHERE status = "new"')->fetchColumn(),
    'careers' => (int) $pdo->query('SELECT COUNT(*) FROM career_applications WHERE status = "new"')->fetchColumn(),
];
?>
<section>
    <h2>Overview</h2>
    <div class="dashboard-cards">
        <?php foreach ($counts as $label => $value): ?>
            <div class="dashboard-card">
                <strong><?= ucfirst($label) ?></strong>
                <span><?= $value ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
