<?php

declare(strict_types=1);

const BAO_AUTH_COOKIE_NAME = 'BAO_WRITER_SESSION';
const BAO_SESSION_TTL_SECONDS = 2592000; // 30 days

function bao_send_cors_headers(string $allowedMethods): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    } else {
        header('Access-Control-Allow-Origin: *');
    }
    header('Access-Control-Allow-Methods: ' . $allowedMethods);
    header('Access-Control-Allow-Headers: Content-Type');
    header('Content-Type: application/json; charset=utf-8');
}

function bao_bootstrap_api(string $allowedMethods): void
{
    bao_send_cors_headers($allowedMethods);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function bao_send_json(int $statusCode, $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function bao_parse_json_body(): array
{
    $raw = file_get_contents('php://input');
    $parsed = json_decode($raw === false ? '' : $raw, true);
    return is_array($parsed) ? $parsed : [];
}

function bao_data_dir(): string
{
    return dirname(__DIR__) . '/_data';
}

function bao_users_file(): string
{
    return bao_data_dir() . '/bao-writer-users.json';
}

function bao_sessions_file(): string
{
    return bao_data_dir() . '/bao-writer-sessions.json';
}

function bao_ensure_data_dir(): void
{
    $dir = bao_data_dir();
    if (is_dir($dir)) {
        return;
    }
    if (!mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('failed to create data directory');
    }
}

function bao_load_json_file(string $filePath, array $fallback): array
{
    if (!file_exists($filePath)) {
        return $fallback;
    }
    $raw = file_get_contents($filePath);
    if ($raw === false) {
        return $fallback;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $fallback;
}

function bao_save_json_file(string $filePath, array $data): void
{
    $payload = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($payload === false) {
        throw new RuntimeException('failed to encode JSON');
    }
    $written = file_put_contents($filePath, $payload, LOCK_EX);
    if ($written === false) {
        throw new RuntimeException('failed to write JSON file');
    }
}

function bao_load_users_store(): array
{
    $store = bao_load_json_file(bao_users_file(), ['users' => []]);
    if (!isset($store['users']) || !is_array($store['users'])) {
        $store['users'] = [];
    }
    return $store;
}

function bao_save_users_store(array $store): void
{
    bao_ensure_data_dir();
    bao_save_json_file(bao_users_file(), $store);
}

function bao_load_sessions_store(): array
{
    $store = bao_load_json_file(bao_sessions_file(), ['sessions' => []]);
    if (!isset($store['sessions']) || !is_array($store['sessions'])) {
        $store['sessions'] = [];
    }
    return $store;
}

function bao_save_sessions_store(array $store): void
{
    bao_ensure_data_dir();
    bao_save_json_file(bao_sessions_file(), $store);
}

function bao_find_user_by_email(array $store, string $email): ?array
{
    foreach ($store['users'] as $user) {
        if (!is_array($user)) {
            continue;
        }
        if (strtolower((string)($user['email'] ?? '')) === strtolower($email)) {
            return $user;
        }
    }
    return null;
}

function bao_public_user(array $user): array
{
    return [
        'id' => (string)($user['id'] ?? ''),
        'email' => (string)($user['email'] ?? ''),
        'planStatus' => (string)($user['planStatus'] ?? 'active'),
        'planExpiresAt' => (int)($user['planExpiresAt'] ?? 0),
    ];
}

function bao_cookie_base_path(): string
{
    $scriptPath = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/'));
    $base = rtrim(dirname(dirname($scriptPath)), '/');
    if ($base === '') {
        return '/';
    }
    return $base . '/';
}

function bao_set_session_cookie(string $token): void
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443');
    setcookie(BAO_AUTH_COOKIE_NAME, $token, [
        'expires' => time() + BAO_SESSION_TTL_SECONDS,
        'path' => bao_cookie_base_path(),
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function bao_clear_session_cookie(): void
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443');
    setcookie(BAO_AUTH_COOKIE_NAME, '', [
        'expires' => time() - 3600,
        'path' => bao_cookie_base_path(),
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function bao_create_session(string $userId): string
{
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);

    $store = bao_load_sessions_store();
    $now = time();
    $store['sessions'] = array_values(array_filter($store['sessions'], static function ($row) use ($now) {
        if (!is_array($row)) {
            return false;
        }
        return (int)($row['expiresAt'] ?? 0) > $now;
    }));

    $store['sessions'][] = [
        'tokenHash' => $tokenHash,
        'userId' => $userId,
        'createdAt' => $now,
        'lastSeenAt' => $now,
        'expiresAt' => $now + BAO_SESSION_TTL_SECONDS,
        'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''),
        'userAgent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
    ];

    bao_save_sessions_store($store);
    bao_set_session_cookie($token);
    return $token;
}

function bao_destroy_session_by_cookie(): void
{
    $token = (string)($_COOKIE[BAO_AUTH_COOKIE_NAME] ?? '');
    bao_clear_session_cookie();
    if ($token === '') {
        return;
    }

    $tokenHash = hash('sha256', $token);
    $store = bao_load_sessions_store();
    $store['sessions'] = array_values(array_filter($store['sessions'], static function ($row) use ($tokenHash) {
        if (!is_array($row)) {
            return false;
        }
        return (string)($row['tokenHash'] ?? '') !== $tokenHash;
    }));
    bao_save_sessions_store($store);
}

function bao_get_auth_user(): ?array
{
    $token = (string)($_COOKIE[BAO_AUTH_COOKIE_NAME] ?? '');
    if ($token === '') {
        return null;
    }

    $tokenHash = hash('sha256', $token);
    $sessionStore = bao_load_sessions_store();
    $now = time();
    $matchedSession = null;

    $kept = [];
    foreach ($sessionStore['sessions'] as $session) {
        if (!is_array($session)) {
            continue;
        }
        if ((int)($session['expiresAt'] ?? 0) <= $now) {
            continue;
        }
        if ((string)($session['tokenHash'] ?? '') === $tokenHash) {
            $session['lastSeenAt'] = $now;
            $session['expiresAt'] = $now + BAO_SESSION_TTL_SECONDS;
            $matchedSession = $session;
        }
        $kept[] = $session;
    }

    if ($matchedSession === null) {
        bao_save_sessions_store(['sessions' => $kept]);
        return null;
    }

    bao_save_sessions_store(['sessions' => $kept]);
    bao_set_session_cookie($token);

    $usersStore = bao_load_users_store();
    foreach ($usersStore['users'] as $user) {
        if (!is_array($user)) {
            continue;
        }
        if ((string)($user['id'] ?? '') === (string)($matchedSession['userId'] ?? '')) {
            return $user;
        }
    }

    return null;
}

function bao_require_auth_user(): array
{
    $user = bao_get_auth_user();
    if ($user === null) {
        bao_send_json(401, ['error' => 'authentication required']);
    }
    return $user;
}

/**
 * Like bao_require_auth_user() but also enforces an active paid plan.
 * Uses the SERVER clock — the client PC clock is irrelevant.
 *
 * planStatus values:
 *   'admin'  → always allowed (no expiry enforced)
 *   'active' → allowed while planExpiresAt is 0 (unlimited) or in the future
 *   anything else → blocked with 402
 */
function bao_require_active_plan(): array
{
    $user = bao_require_auth_user();          // 401 if not logged in

    $status    = (string)($user['planStatus']    ?? 'none');
    $expiresAt = (int)($user['planExpiresAt'] ?? 0);

    if ($status === 'admin') {
        return $user;                          // admins always pass
    }

    if ($status === 'active' && ($expiresAt === 0 || $expiresAt > time())) {
        return $user;                          // valid active plan
    }

    bao_send_json(402, [
        'error'        => 'plan_expired',
        'message'      => 'Your plan has expired. Please renew to continue saving to the server.',
        'planStatus'   => $status,
        'planExpiresAt' => $expiresAt,
    ]);
}
