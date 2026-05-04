<?php
/*
 * BAO Writer – Notes API
 * Mirrors the /api/bao-writer-notes endpoint from bao-writer-server.js
 *
 * GET  ?slot=1&platform=windows  → {"content":"...","timestamp":123}
 * PUT/POST ?slot=1&platform=windows  ← {"content":"...","timestamp":123}
 *
 * Data is stored under the writer folder:
 *   .../edit/_data/bao-writer-notes.json
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, PUT, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/* ── paths ──────────────────────────────────────────────────────────────── */
// __DIR__            = …/public_html/BaoAndSchmidtDesign/edit/api
// dirname(__DIR__)   = …/public_html/BaoAndSchmidtDesign/edit
$DATA_DIR   = dirname(__DIR__) . '/_data';
$NOTES_FILE = $DATA_DIR . '/bao-writer-notes.json';

/* ── helpers ────────────────────────────────────────────────────────────── */
function send_json(int $code, $payload): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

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

/* ── routing ────────────────────────────────────────────────────────────── */
$slot     = validate_slot($_GET['slot'] ?? '');
$platform = normalize_platform($_GET['platform'] ?? '');

if ($slot === null) {
    send_json(400, ['error' => 'slot must be 1..10']);
}

$key   = $platform . ':' . $slot;
$notes = load_notes($NOTES_FILE);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!array_key_exists($key, $notes)) {
        send_json(404, ['error' => 'note not found']);
    }
    send_json(200, $notes[$key]);
}

if ($method === 'PUT' || $method === 'POST') {
    $raw  = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) {
        send_json(400, ['error' => 'invalid JSON']);
    }
    $notes[$key] = [
        'content'   => (string)($body['content'] ?? ''),
        'timestamp' => isset($body['timestamp']) ? (int)$body['timestamp'] : (int)(microtime(true) * 1000),
    ];
    try {
        ensure_data_dir($DATA_DIR);
        save_notes($NOTES_FILE, $notes);
    } catch (Throwable $e) {
        send_json(500, [
            'error' => 'storage write failed',
            'detail' => $e->getMessage(),
            'dataDir' => $DATA_DIR,
            'notesFile' => $NOTES_FILE,
            'isDirWritable' => is_writable($DATA_DIR)
        ]);
    }
    send_json(200, ['ok' => true]);
}

send_json(405, ['error' => 'method not allowed']);
