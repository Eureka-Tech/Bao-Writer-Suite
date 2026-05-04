<?php
/*
 * BAO Writer – Images API
 * Mirrors the /api/bao-writer-images endpoint from bao-writer-server.js
 *
 * GET → {"images": [{"name":"hero.png","url":"/writer-img/hero.png"}, ...]}
 *
 * Reads image files from public_html/writer-img/
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'method not allowed']);
    exit;
}

/* ── paths ──────────────────────────────────────────────────────────────── */
// writer-img/ lives next to the api/ folder, both inside public_html/edit/
// __DIR__ = …/public_html/edit/api   →   dirname(__DIR__) = …/public_html/edit
$IMG_DIR = dirname(__DIR__) . '/writer-img';

// URL prefix for images — matches the subfolder the writer lives in
$IMG_URL_PREFIX = '/edit/writer-img';

$ALLOWED_EXT = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'];

$images = [];

if (is_dir($IMG_DIR)) {
    $entries = scandir($IMG_DIR, SCANDIR_SORT_ASCENDING);
    foreach ($entries as $name) {
        if ($name === '.' || $name === '..') continue;
        $full = $IMG_DIR . '/' . $name;
        if (!is_file($full)) continue;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $ALLOWED_EXT, true)) continue;
        $images[] = [
            'name' => $name,
            'url'  => $IMG_URL_PREFIX . '/' . rawurlencode($name),
        ];
    }
}

http_response_code(200);
echo json_encode(['images' => $images], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
