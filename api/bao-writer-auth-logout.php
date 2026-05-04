<?php

declare(strict_types=1);

require_once __DIR__ . '/bao-writer-auth-common.php';

bao_bootstrap_api('POST, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    bao_send_json(405, ['error' => 'method not allowed']);
}

try {
    bao_destroy_session_by_cookie();
    bao_send_json(200, ['ok' => true]);
} catch (Throwable $e) {
    bao_send_json(500, ['error' => 'logout failed', 'detail' => $e->getMessage()]);
}
