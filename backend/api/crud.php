<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$definitions = [
    'ecosystems' => [
        'table' => 'ecosystems',
        'public' => true,
        'fields' => ['title', 'description'],
    ],
    'products' => [
        'table' => 'products',
        'public' => true,
        'fields' => ['name', 'description', 'price', 'image_path'],
    ],
    'news' => [
        'table' => 'news',
        'public' => true,
        'fields' => ['title', 'slug', 'summary', 'content', 'image_path', 'published_at'],
    ],
    'contacts' => [
        'table' => 'contact_submissions',
        'public' => false,
        'fields' => ['status'],
    ],
    'careers' => [
        'table' => 'career_applications',
        'public' => false,
        'fields' => ['status'],
    ],
    'users' => [
        'table' => 'users',
        'public' => false,
        'fields' => ['name', 'email', 'role'],
    ],
];

$resource = $_GET['resource'] ?? '';
if (!isset($definitions[$resource])) {
    json_response(['error' => 'Resource not found'], 404);
}

$definition = $definitions[$resource];
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$statusOptions = [
    'contacts' => ['new', 'in_review', 'resolved'],
    'careers' => ['new', 'in_review', 'accepted', 'rejected'],
];

if (!$definition['public']) {
    require_authentication();
    require_admin();
} elseif ($method !== 'GET') {
    require_authentication();
    require_admin();
}

if ($method === 'GET') {
    $id = isset($_GET['id']) ? (int) $_GET['id'] : null;
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM {$definition['table']} WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $record = $stmt->fetch();
        if (!$record) {
            json_response(['error' => 'Record not found'], 404);
        }
        json_response(['data' => $record]);
    } else {
        $stmt = $pdo->query("SELECT * FROM {$definition['table']} ORDER BY updated_at DESC, created_at DESC");
        $records = $stmt->fetchAll();
        json_response(['data' => $records]);
    }
}

$payload = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($payload)) {
    json_response(['error' => 'Invalid JSON payload'], 400);
}

if ($method === 'POST') {
    $columns = [];
    $params = [];

    foreach ($definition['fields'] as $field) {
        if (array_key_exists($field, $payload)) {
            $columns[] = $field;
            $params[$field] = $payload[$field];
        }
    }

    if (empty($columns)) {
        json_response(['error' => 'No valid fields supplied'], 422);
    }

    if (isset($statusOptions[$resource]) && isset($params['status']) && !in_array($params['status'], $statusOptions[$resource], true)) {
        json_response(['error' => 'Invalid status value'], 422);
    }

    if ($resource === 'users') {
        if (empty($payload['password'])) {
            json_response(['error' => 'Password is required for new users'], 422);
        }
    }

    if ($resource === 'users' && isset($payload['password'])) {
        $columns[] = 'password_hash';
        $params['password_hash'] = password_hash((string) $payload['password'], PASSWORD_DEFAULT);
    }

    if ($resource === 'products' && isset($params['price'])) {
        $params['price'] = (float) $params['price'];
    }

    $placeholders = array_map(fn(string $column) => ':' . $column, $columns);
    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        $definition['table'],
        implode(', ', $columns),
        implode(', ', $placeholders)
    );

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    json_response(['success' => true, 'id' => (int) $pdo->lastInsertId()], 201);
}

if ($method === 'PUT') {
    $id = (int) ($payload['id'] ?? 0);
    if ($id <= 0) {
        json_response(['error' => 'Valid record ID is required'], 422);
    }

    $setClauses = [];
    $params = ['id' => $id];

    foreach ($definition['fields'] as $field) {
        if (array_key_exists($field, $payload)) {
            $setClauses[] = "{$field} = :{$field}";
            $params[$field] = $payload[$field];
        }
    }

    if ($resource === 'users' && isset($payload['password'])) {
        $setClauses[] = 'password_hash = :password_hash';
        $params['password_hash'] = password_hash((string) $payload['password'], PASSWORD_DEFAULT);
    }

    if (isset($statusOptions[$resource]) && isset($params['status']) && !in_array($params['status'], $statusOptions[$resource], true)) {
        json_response(['error' => 'Invalid status value'], 422);
    }

    if ($resource === 'products' && isset($params['price'])) {
        $params['price'] = (float) $params['price'];
    }

    if (empty($setClauses)) {
        json_response(['error' => 'No valid fields to update'], 422);
    }

    $sql = sprintf(
        'UPDATE %s SET %s, updated_at = NOW() WHERE id = :id',
        $definition['table'],
        implode(', ', $setClauses)
    );

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    json_response(['success' => true]);
}

if ($method === 'DELETE') {
    $id = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($payload['id'] ?? 0);
    if ($id <= 0) {
        json_response(['error' => 'Valid record ID is required'], 422);
    }

    $stmt = $pdo->prepare("DELETE FROM {$definition['table']} WHERE id = :id");
    $stmt->execute(['id' => $id]);

    json_response(['success' => true]);
}

json_response(['error' => 'Unsupported method'], 405);
