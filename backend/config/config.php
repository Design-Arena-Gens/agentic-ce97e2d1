<?php
declare(strict_types=1);

const BASE_PATH = __DIR__ . '/..';

/**
 * Load environment variables from a .env file if it exists.
 */
function loadEnvironment(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        [$name, $value] = array_pad(explode('=', $line, 2), 2, '');
        $name = trim($name);
        $value = trim($value);

        if ($name === '') {
            continue;
        }

        if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
            putenv("{$name}={$value}");
        }

        $_ENV[$name] = $value;
    }
}

loadEnvironment(BASE_PATH . '/.env');

/**
 * Fetch an environment variable with optional default fallback.
 */
function env(string $key, mixed $default = null): mixed
{
    return $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?: $default;
}

/**
 * Ensure sessions use secure defaults and are available.
 */
function bootstrapSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(env('SESSION_NAME', 'core_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => (bool) env('SESSION_SECURE', false),
            'httponly' => true,
            'samesite' => env('SESSION_SAMESITE', 'Lax'),
        ]);
        session_start();
    }
}

bootstrapSession();
