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
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = $_POST['price'] ?? '';
            $imagePath = trim($_POST['image_path'] ?? '');

            if ($name === '' || $description === '' || $price === '') {
                $errors[] = 'Name, description, and price are required.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO products (name, description, price, image_path) VALUES (:name, :description, :price, :image_path)');
                $stmt->execute([
                    'name' => $name,
                    'description' => $description,
                    'price' => (float) $price,
                    'image_path' => $imagePath !== '' ? $imagePath : null,
                ]);
                $success = 'Product created.';
            }
        } elseif ($action === 'update') {
            $id = (int) ($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $price = $_POST['price'] ?? '';
            $imagePath = trim($_POST['image_path'] ?? '');
            if ($id <= 0 || $name === '' || $description === '' || $price === '') {
                $errors[] = 'Valid ID, name, description, and price are required.';
            } else {
                $stmt = $pdo->prepare('UPDATE products SET name = :name, description = :description, price = :price, image_path = :image_path, updated_at = NOW() WHERE id = :id');
                $stmt->execute([
                    'id' => $id,
                    'name' => $name,
                    'description' => $description,
                    'price' => (float) $price,
                    'image_path' => $imagePath !== '' ? $imagePath : null,
                ]);
                $success = 'Product updated.';
            }
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id <= 0) {
                $errors[] = 'Valid ID is required.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
                $stmt->execute(['id' => $id]);
                $success = 'Product deleted.';
            }
        }
    }
}

$products = $pdo->query('SELECT id, name, description, price, image_path, created_at, updated_at FROM products ORDER BY created_at DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section>
    <h2>Products</h2>
    <?php foreach ($errors as $error): ?>
        <p style="color: #b91c1c;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>
    <?php if ($success): ?>
        <p style="color: #047857;"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <h3>Create Product</h3>
    <form method="post">
        <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create">
        <label for="product-name">Name</label>
        <input type="text" id="product-name" name="name" required>
        <label for="product-description">Description</label>
        <textarea id="product-description" name="description" rows="4" required></textarea>
        <label for="product-price">Price</label>
        <input type="number" step="0.01" id="product-price" name="price" required>
        <label for="product-image">Image Path</label>
        <input type="text" id="product-image" name="image_path" placeholder="/backend/uploads/products/example.jpg">
        <button type="submit">Create</button>
    </form>

    <h3>Update Product</h3>
    <form method="post">
        <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="update">
        <label for="update-product-id">Product ID</label>
        <input type="number" id="update-product-id" name="id" min="1" required>
        <label for="update-product-name">Name</label>
        <input type="text" id="update-product-name" name="name" required>
        <label for="update-product-description">Description</label>
        <textarea id="update-product-description" name="description" rows="4" required></textarea>
        <label for="update-product-price">Price</label>
        <input type="number" step="0.01" id="update-product-price" name="price" required>
        <label for="update-product-image">Image Path</label>
        <input type="text" id="update-product-image" name="image_path" placeholder="/backend/uploads/products/example.jpg">
        <button type="submit">Update</button>
    </form>

    <h3>All Products</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Description</th>
                <th>Price</th>
                <th>Image</th>
                <th>Created</th>
                <th>Updated</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><?= (int) $product['id'] ?></td>
                    <td><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= nl2br(htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8')) ?></td>
                    <td><?= number_format((float) $product['price'], 2) ?></td>
                    <td><?= htmlspecialchars($product['image_path'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($product['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($product['updated_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="actions">
                        <form method="post">
                            <input type="hidden" name="_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                            <button type="submit" class="action" onclick="return confirm('Delete this product?')">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
