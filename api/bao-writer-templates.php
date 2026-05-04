<?php

declare(strict_types=1);

require_once __DIR__ . '/bao-writer-auth-common.php';

/*
 * BAO Writer – Templates API
 * GET  → {"templates": [...]}
 * PUT/POST  ← {"templates": [...]}
 *
 * Templates are scoped by authenticated user id. Legacy shared template
 * arrays are still read as a first-load fallback.
 */

bao_bootstrap_api('GET, PUT, POST, OPTIONS');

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
function load_templates_store(string $file): array
{
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    if (!is_array($data)) {
        return [];
    }

    // Legacy file format was a single shared array of template objects.
    if (isset($data[0]) && is_array($data[0])) {
        return ['_legacy' => $data];
    }

    return $data;
}

function save_templates_store(string $file, array $store): void
{
    $payload = json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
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

function get_user_templates(array $store, string $userId, array $default): array
{
    $userTemplates = $store[$userId] ?? null;
    if (is_array($userTemplates) && count($userTemplates) > 0) {
        return $userTemplates;
    }

    $legacyTemplates = $store['_legacy'] ?? null;
    if (is_array($legacyTemplates) && count($legacyTemplates) > 0) {
        return $legacyTemplates;
    }

    return $default;
}

/* ── routing ────────────────────────────────────────────────────────────── */
$user = bao_require_active_plan();
$userId = (string)($user['id'] ?? '');
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $store = load_templates_store($TEMPLATES_FILE);
    $templates = get_user_templates($store, $userId, $DEFAULT_TEMPLATES);
    bao_send_json(200, ['templates' => $templates]);
}

if ($method === 'PUT' || $method === 'POST') {
    $raw  = file_get_contents('php://input');
    $body = json_decode($raw, true);

    if (!is_array($body) || !isset($body['templates']) || !is_array($body['templates'])) {
        bao_send_json(400, ['error' => 'templates array is required']);
    }
    $templates = $body['templates'];
    if (count($templates) > $MAX_TEMPLATES) {
        bao_send_json(400, ['error' => "template limit exceeded ($MAX_TEMPLATES)"]);
    }
    try {
        ensure_data_dir($DATA_DIR);
        $store = load_templates_store($TEMPLATES_FILE);
        $store[$userId] = $templates;
        save_templates_store($TEMPLATES_FILE, $store);
    } catch (Throwable $e) {
        bao_send_json(500, [
            'error' => 'storage write failed',
            'detail' => $e->getMessage(),
            'dataDir' => $DATA_DIR,
            'templatesFile' => $TEMPLATES_FILE,
            'isDirWritable' => is_writable($DATA_DIR)
        ]);
    }
    bao_send_json(200, ['ok' => true, 'count' => count($templates), 'maxTemplates' => $MAX_TEMPLATES]);
}

bao_send_json(405, ['error' => 'method not allowed']);
