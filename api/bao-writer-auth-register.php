<?php

declare(strict_types=1);

require_once __DIR__ . '/bao-writer-auth-common.php';

bao_bootstrap_api('POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    bao_send_json(405, ['error' => 'method not allowed']);
}

$body = bao_parse_json_body();
$email = strtolower(trim((string)($body['email'] ?? '')));
$password = (string)($body['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    bao_send_json(400, ['error' => 'valid email is required']);
}
if (strlen($password) < 8) {
    bao_send_json(400, ['error' => 'password must be at least 8 characters']);
}

try {
    $usersStore = bao_load_users_store();
    if (bao_find_user_by_email($usersStore, $email) !== null) {
        bao_send_json(409, ['error' => 'email already exists']);
    }

    $now = time();
    $user = [
        'id' => bin2hex(random_bytes(8)),
        'email' => $email,
        'passwordHash' => password_hash($password, PASSWORD_DEFAULT),
        'createdAt' => $now,
        'planStatus' => 'active',
        'planExpiresAt' => $now + (365 * 24 * 60 * 60),
    ];

    $usersStore['users'][] = $user;
    bao_save_users_store($usersStore);
    bao_create_session((string)$user['id']);

    bao_send_json(200, [
        'ok' => true,
        'user' => bao_public_user($user),
    ]);
} catch (Throwable $e) {
    bao_send_json(500, ['error' => 'register failed', 'detail' => $e->getMessage()]);
}
