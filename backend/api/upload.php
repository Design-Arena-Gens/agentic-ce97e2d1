<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_authentication();
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method Not Allowed'], 405);
}

if (!validate_csrf_token($_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null))) {
    json_response(['error' => 'Invalid CSRF token'], 419);
}

$type = $_POST['type'] ?? '';
$directories = [
    'news' => BASE_PATH . '/uploads/news/',
    'products' => BASE_PATH . '/uploads/products/',
];

if (!isset($directories[$type])) {
    json_response(['error' => 'Unsupported upload type'], 422);
}

if (!isset($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    json_response(['error' => 'No file uploaded'], 422);
}

$file = $_FILES['file'];
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

$mime = mime_content_type($file['tmp_name']);
$extension = $allowed[$mime] ?? null;
if (!$extension) {
    json_response(['error' => 'Unsupported file type'], 422);
}

$filename = $type . '_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
$destination = $directories[$type] . $filename;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    json_response(['error' => 'Unable to save file'], 500);
}

$publicPath = '/backend/uploads/' . $type . '/' . $filename;

json_response(['success' => true, 'path' => $publicPath]);
