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

if ($email === '' || $password === '') {
    bao_send_json(400, ['error' => 'email and password are required']);
}

try {
    $usersStore = bao_load_users_store();
    $user = bao_find_user_by_email($usersStore, $email);
    if ($user === null || !password_verify($password, (string)($user['passwordHash'] ?? ''))) {
        bao_send_json(401, ['error' => 'invalid credentials']);
    }

    bao_create_session((string)$user['id']);

    bao_send_json(200, [
        'ok' => true,
        'user' => bao_public_user($user),
    ]);
} catch (Throwable $e) {
    bao_send_json(500, ['error' => 'login failed', 'detail' => $e->getMessage()]);
}
