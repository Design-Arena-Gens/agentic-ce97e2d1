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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method Not Allowed'], 405);
}

$data = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($data)) {
    json_response(['error' => 'Invalid JSON body'], 400);
}

$name = trim((string) ($data['name'] ?? ''));
$email = filter_var($data['email'] ?? '', FILTER_VALIDATE_EMAIL);
$message = trim((string) ($data['message'] ?? ''));

if ($name === '' || !$email || $message === '') {
    json_response(['error' => 'Name, email, and message are required'], 422);
}

$stmt = db()->prepare('INSERT INTO contact_submissions (name, email, message) VALUES (:name, :email, :message)');
$stmt->execute([
    'name' => $name,
    'email' => $email,
    'message' => $message,
]);

json_response(['success' => true]);
