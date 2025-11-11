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

$isMultipart = isset($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'multipart/form-data');
$cvPath = null;

if ($isMultipart) {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $position = trim((string) ($_POST['position'] ?? ''));
    $coverLetter = trim((string) ($_POST['cover_letter'] ?? ''));
    $file = $_FILES['cv_file'] ?? null;
} else {
    $payload = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($payload)) {
        json_response(['error' => 'Invalid payload'], 400);
    }
    $name = trim((string) ($payload['name'] ?? ''));
    $email = filter_var($payload['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $phone = trim((string) ($payload['phone'] ?? ''));
    $position = trim((string) ($payload['position'] ?? ''));
    $coverLetter = trim((string) ($payload['cover_letter'] ?? ''));
    $file = null;
    if (!empty($payload['cv_base64'])) {
        $decoded = base64_decode((string) $payload['cv_base64'], true);
        if ($decoded === false) {
            json_response(['error' => 'Invalid CV data'], 422);
        }
        $filename = 'cv_' . time() . '_' . bin2hex(random_bytes(8)) . '.pdf';
        $path = BASE_PATH . '/uploads/cv/' . $filename;
        if (file_put_contents($path, $decoded) === false) {
            json_response(['error' => 'Unable to save CV'], 500);
        }
        $cvPath = '/backend/uploads/cv/' . $filename;
    }
}

if ($name === '' || !$email || $position === '') {
    json_response(['error' => 'Name, email, and position are required'], 422);
}

if ($isMultipart) {
    if (!$file || !is_uploaded_file($file['tmp_name'])) {
        json_response(['error' => 'CV file is required'], 422);
    }

    $allowedMime = [
        'application/pdf' => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];

    $mime = mime_content_type($file['tmp_name']);
    $ext = $allowedMime[$mime] ?? null;
    if (!$ext) {
        json_response(['error' => 'Unsupported CV format'], 422);
    }

    $filename = 'cv_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = BASE_PATH . '/uploads/cv/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        json_response(['error' => 'Unable to save CV'], 500);
    }

    $cvPath = '/backend/uploads/cv/' . $filename;
} else {
    $cvPath = $cvPath ?? null;
}

$stmt = db()->prepare('INSERT INTO career_applications (name, email, phone, position, cv_path, cover_letter) VALUES (:name, :email, :phone, :position, :cv_path, :cover_letter)');
$stmt->execute([
    'name' => $name,
    'email' => $email,
    'phone' => $phone !== '' ? $phone : null,
    'position' => $position,
    'cv_path' => $cvPath,
    'cover_letter' => $coverLetter !== '' ? $coverLetter : null,
]);

json_response(['success' => true]);
