<?php

declare(strict_types=1);

require_once __DIR__ . '/bao-writer-auth-common.php';

/*
 * BAO Writer – Notes API
 * GET  ?slot=1&platform=windows  → {"content":"...","timestamp":123}
 * PUT/POST ?slot=1&platform=windows  ← {"content":"...","timestamp":123}
 *
 * Notes are scoped by authenticated user id to prevent cross-user overwrites.
 */

bao_bootstrap_api('GET, PUT, POST, OPTIONS');

/* ── paths ──────────────────────────────────────────────────────────────── */
// __DIR__            = …/public_html/BaoAndSchmidtDesign/edit/api
// dirname(__DIR__)   = …/public_html/BaoAndSchmidtDesign/edit
$DATA_DIR   = dirname(__DIR__) . '/_data';
$NOTES_FILE = $DATA_DIR . '/bao-writer-notes.json';

/* ── helpers ────────────────────────────────────────────────────────────── */
function validate_slot($raw): ?string
{
    $n = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
    return ($n === false) ? null : (string)$n;
}

function normalize_platform($raw): string
{
    $p = strtolower(trim((string)($raw ?? '')));
    return ($p !== '') ? $p : 'unknown';
}

function load_notes(string $file): array
{
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function save_notes(string $file, array $notes): void
{
    $payload = json_encode($notes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($payload === false) {
        throw new RuntimeException('failed to encode notes JSON');
    }
    $written = file_put_contents($file, $payload, LOCK_EX);
    if ($written === false) {
        throw new RuntimeException('failed to write notes file');
    }
}

function ensure_data_dir(string $dir): void
{
    if (is_dir($dir)) return;
    if (!mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('failed to create data directory');
    }
}

function get_note_storage_key(string $userId, string $platform, string $slot): string
{
    return $userId . ':' . $platform . ':' . $slot;
}

/* ── routing ────────────────────────────────────────────────────────────── */
$user = bao_require_active_plan();
$userId = (string)($user['id'] ?? '');

$slot     = validate_slot($_GET['slot'] ?? '');
$platform = normalize_platform($_GET['platform'] ?? '');

if ($slot === null) {
    bao_send_json(400, ['error' => 'slot must be 1..10']);
}

$key   = get_note_storage_key($userId, $platform, $slot);
$notes = load_notes($NOTES_FILE);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!array_key_exists($key, $notes)) {
        bao_send_json(404, ['error' => 'note not found']);
    }
    bao_send_json(200, $notes[$key]);
}

if ($method === 'PUT' || $method === 'POST') {
    $raw  = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) {
        bao_send_json(400, ['error' => 'invalid JSON']);
    }
    $notes[$key] = [
        'content'   => (string)($body['content'] ?? ''),
        'timestamp' => isset($body['timestamp']) ? (int)$body['timestamp'] : (int)(microtime(true) * 1000),
    ];
    try {
        ensure_data_dir($DATA_DIR);
        save_notes($NOTES_FILE, $notes);
    } catch (Throwable $e) {
        bao_send_json(500, [
            'error' => 'storage write failed',
            'detail' => $e->getMessage(),
            'dataDir' => $DATA_DIR,
            'notesFile' => $NOTES_FILE,
            'isDirWritable' => is_writable($DATA_DIR)
        ]);
    }
    bao_send_json(200, ['ok' => true]);
}

bao_send_json(405, ['error' => 'method not allowed']);
