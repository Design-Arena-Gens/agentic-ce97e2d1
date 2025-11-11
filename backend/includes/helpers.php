<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';

/**
 * Return the global PDO instance.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = getDatabaseConnection();
    return $pdo;
}

/**
 * Create or return the currently stored CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Validate a CSRF token and regenerate it after successful validation.
 */
function validate_csrf_token(?string $token): bool
{
    $stored = $_SESSION['csrf_token'] ?? null;
    $isValid = is_string($token) && is_string($stored) && hash_equals($stored, $token);

    if ($isValid) {
        unset($_SESSION['csrf_token']);
    }

    return $isValid;
}

/**
 * Return the currently authenticated user or null.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Determine whether the current user has the given role.
 */
function user_has_role(string $role): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }

    if ($user['role'] === 'admin') {
        return true;
    }

    return $user['role'] === $role;
}

/**
 * Require a POST request with a valid CSRF token.
 */
function require_post_with_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method Not Allowed');
    }

    $token = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!validate_csrf_token($token)) {
        http_response_code(419);
        exit('Invalid CSRF token');
    }
}

/**
 * Send a JSON response with the given data payload.
 */
function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

/**
 * Guard against unauthenticated access to API endpoints.
 */
function require_authentication(): void
{
    if (!current_user()) {
        json_response(['error' => 'Authentication required'], 401);
    }
}

/**
 * Guard against non-admin access.
 */
function require_admin(): void
{
    if (!user_has_role('admin')) {
        json_response(['error' => 'Forbidden'], 403);
    }
}
