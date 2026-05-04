<?php
/*
 * BAO Writer – Templates API
 * Mirrors the /api/bao-writer-templates endpoint from bao-writer-server.js
 *
 * GET  → {"templates": [...]}
 * PUT/POST  ← {"templates": [...]}
 *
 * Data is stored under the writer folder:
 *   .../edit/_data/bao-writer-templates.json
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
$DATA_DIR       = dirname(__DIR__) . '/_data';
$TEMPLATES_FILE = $DATA_DIR . '/bao-writer-templates.json';
$MAX_TEMPLATES  = 500;

/* ── default starter template (matches bao-writer-server.js) ───────────── */
$DEFAULT_TEMPLATES = [
    [
        'id'          => 'script-styled',
        'name'        => 'Script Styled',
        'description' => 'Title + divider + intro until first blank line + body paragraphs',
        'title' => [
            'tag'        => 'h1',
            'fontFamily' => 'Georgia, Times New Roman, serif',
            'fontSize'   => 34,
            'color'      => '#b91c1c',
            'fontWeight' => '700',
        ],
        'intro' => [
            'fontFamily' => 'Segoe UI, Arial, sans-serif',
            'fontSize'   => 17,
            'color'      => '#1f2937',
            'lineHeight' => 1.55,
        ],
        'body' => [
            'fontFamily' => 'Calibri, Arial, sans-serif',
            'fontSize'   => 15,
            'color'      => '#111827',
            'lineHeight' => 1.55,
        ],
        'hr' => [
            'enabled'   => true,
            'borderTop' => '2px solid #b91c1c',
            'margin'    => '0.45em 0 0.9em',
        ],
    ],
];

/* ── helpers ────────────────────────────────────────────────────────────── */
function send_json(int $code, $payload): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function load_templates(string $file, array $default): array
{
    if (!file_exists($file)) return $default;
    $data = json_decode(file_get_contents($file), true);
    return (is_array($data) && count($data) > 0) ? $data : $default;
}

function save_templates(string $file, array $templates): void
{
    $payload = json_encode($templates, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($payload === false) {
        throw new RuntimeException('failed to encode templates JSON');
    }
    $written = file_put_contents($file, $payload, LOCK_EX);
    if ($written === false) {
        throw new RuntimeException('failed to write templates file');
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
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $templates = load_templates($TEMPLATES_FILE, $DEFAULT_TEMPLATES);
    send_json(200, ['templates' => $templates]);
}

if ($method === 'PUT' || $method === 'POST') {
    $raw  = file_get_contents('php://input');
    $body = json_decode($raw, true);

    if (!is_array($body) || !isset($body['templates']) || !is_array($body['templates'])) {
        send_json(400, ['error' => 'templates array is required']);
    }
    $templates = $body['templates'];
    if (count($templates) > $MAX_TEMPLATES) {
        send_json(400, ['error' => "template limit exceeded ($MAX_TEMPLATES)"]);
    }
    try {
        ensure_data_dir($DATA_DIR);
        save_templates($TEMPLATES_FILE, $templates);
    } catch (Throwable $e) {
        send_json(500, [
            'error' => 'storage write failed',
            'detail' => $e->getMessage(),
            'dataDir' => $DATA_DIR,
            'templatesFile' => $TEMPLATES_FILE,
            'isDirWritable' => is_writable($DATA_DIR)
        ]);
    }
    send_json(200, ['ok' => true, 'count' => count($templates), 'maxTemplates' => $MAX_TEMPLATES]);
}

send_json(405, ['error' => 'method not allowed']);
