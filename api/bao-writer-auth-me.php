<?php

declare(strict_types=1);

require_once __DIR__ . '/bao-writer-auth-common.php';

bao_bootstrap_api('GET, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    bao_send_json(405, ['error' => 'method not allowed']);
}

try {
    $user = bao_get_auth_user();
    if ($user === null) {
        bao_send_json(401, ['authenticated' => false]);
    }

    bao_send_json(200, [
        'authenticated' => true,
        'user' => bao_public_user($user),
    ]);
} catch (Throwable $e) {
    bao_send_json(500, ['error' => 'auth check failed', 'detail' => $e->getMessage()]);
}
