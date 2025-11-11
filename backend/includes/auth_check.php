<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

if (!current_user()) {
    header('Location: /backend/auth/login.php');
    exit;
}
