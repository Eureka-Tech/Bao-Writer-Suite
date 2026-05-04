const http = require('http');
const fs = require('fs');
const path = require('path');

const HOST = '127.0.0.1';
const PORT = Number(process.env.PORT || 8088);
const ROOT = __dirname;

const NOTES_FILE = path.join(ROOT, 'bao-writer-notes.json');
const TEMPLATES_FILE = path.join(ROOT, 'bao-writer-templates.json');
const WRITER_IMG_DIR = path.join(ROOT, 'writer-img');

const MAX_TEMPLATES = 500;

const DEFAULT_TEMPLATES = [
  {
    id: 'script-styled',
    name: 'Script Styled',
    description: 'Title + divider + intro until first blank line + body paragraphs',
    title: {
      tag: 'h1',
      fontFamily: 'Georgia, Times New Roman, serif',
      fontSize: 34,
      color: '#b91c1c',
      fontWeight: '700'
    },
    intro: {
      fontFamily: 'Segoe UI, Arial, sans-serif',
      fontSize: 17,
      color: '#1f2937',
      lineHeight: 1.55
    },
    body: {
      fontFamily: 'Calibri, Arial, sans-serif',
      fontSize: 15,
      color: '#111827',
      lineHeight: 1.55
    },
    hr: {
      enabled: true,
      borderTop: '2px solid #b91c1c',
      margin: '0.45em 0 0.9em'
    }
  }
];

function sendJson(res, statusCode, body) {
  const payload = JSON.stringify(body);
  res.writeHead(statusCode, {
    'Content-Type': 'application/json; charset=utf-8',
    'Content-Length': Buffer.byteLength(payload),
    'Access-Control-Allow-Origin': '*',
    'Access-Control-Allow-Methods': 'GET,PUT,OPTIONS',
    'Access-Control-Allow-Headers': 'Content-Type'
  });
  res.end(payload);
}

function sendText(res, statusCode, text) {
  res.writeHead(statusCode, {
    'Content-Type': 'text/plain; charset=utf-8',
    'Content-Length': Buffer.byteLength(text),
    'Access-Control-Allow-Origin': '*',
    'Access-Control-Allow-Methods': 'GET,PUT,OPTIONS',
    'Access-Control-Allow-Headers': 'Content-Type'
  });
  res.end(text);
}

function getContentType(filePath) {
  const ext = path.extname(filePath).toLowerCase();
  switch (ext) {
    case '.html': return 'text/html; charset=utf-8';
    case '.js': return 'application/javascript; charset=utf-8';
    case '.css': return 'text/css; charset=utf-8';
    case '.json': return 'application/json; charset=utf-8';
    case '.png': return 'image/png';
    case '.jpg':
    case '.jpeg': return 'image/jpeg';
    case '.gif': return 'image/gif';
    case '.svg': return 'image/svg+xml';
    case '.ico': return 'image/x-icon';
    case '.txt': return 'text/plain; charset=utf-8';
    default: return 'application/octet-stream';
  }
}

function loadJson(filePath, fallback) {
  try {
    if (!fs.existsSync(filePath)) return fallback;
    const raw = fs.readFileSync(filePath, 'utf8');
    return JSON.parse(raw);
  } catch (_) {
    return fallback;
  }
}

function saveJson(filePath, value) {
  fs.writeFileSync(filePath, JSON.stringify(value, null, 2), 'utf8');
}

function getAllNotes() {
  return loadJson(NOTES_FILE, {});
}

function getTemplates() {
  const templates = loadJson(TEMPLATES_FILE, null);
  if (Array.isArray(templates) && templates.length) return templates;
  if (!fs.existsSync(TEMPLATES_FILE)) {
    saveJson(TEMPLATES_FILE, DEFAULT_TEMPLATES);
  }
  return DEFAULT_TEMPLATES;
}

function normalizeSlot(slot) {
  const n = Number(slot);
  if (!Number.isInteger(n) || n < 1 || n > 10) return null;
  return String(n);
}

function normalizePlatform(platform) {
  const p = String(platform || '').trim().toLowerCase();
  return p || 'unknown';
}

function getNoteStorageKey(slot, platform) {
  return `${platform}:${slot}`;
}

function parseRequestBody(req) {
  return new Promise((resolve, reject) => {
    const chunks = [];
    req.on('data', (chunk) => chunks.push(chunk));
    req.on('end', () => {
      try {
        const raw = Buffer.concat(chunks).toString('utf8');
        const parsed = raw ? JSON.parse(raw) : {};
        resolve(parsed);
      } catch (error) {
        reject(error);
      }
    });
    req.on('error', reject);
  });
}

function getWriterImages() {
  if (!fs.existsSync(WRITER_IMG_DIR)) return [];

  const allowed = new Set(['.png', '.jpg', '.jpeg', '.gif', '.webp', '.svg']);
  const entries = fs.readdirSync(WRITER_IMG_DIR, { withFileTypes: true });

  return entries
    .filter((entry) => entry.isFile())
    .map((entry) => entry.name)
    .filter((name) => allowed.has(path.extname(name).toLowerCase()))
    .sort((a, b) => a.localeCompare(b))
    .map((name) => ({
      name,
      url: `/writer-img/${encodeURIComponent(name)}`
    }));
}

function serveStatic(req, res, pathname) {
  const requested = pathname === '/' ? '/bao-writer.html' : pathname;
  const safePath = path.normalize(decodeURIComponent(requested)).replace(/^([.][.][/\\])+/, '');
  const absolutePath = path.join(ROOT, safePath);

  if (!absolutePath.startsWith(ROOT)) {
    sendText(res, 403, 'Forbidden');
    return;
  }

  fs.stat(absolutePath, (err, stat) => {
    if (err || !stat.isFile()) {
      sendText(res, 404, 'Not found');
      return;
    }

    res.writeHead(200, { 'Content-Type': getContentType(absolutePath) });
    fs.createReadStream(absolutePath).pipe(res);
  });
}

async function handleApi(req, res, url) {
  if (req.method === 'OPTIONS') {
    sendText(res, 204, '');
    return true;
  }

  if (url.pathname === '/api/bao-writer-notes') {
    const slot = normalizeSlot(url.searchParams.get('slot'));
    const platform = normalizePlatform(url.searchParams.get('platform'));

    if (!slot) {
      sendJson(res, 400, { error: 'slot must be 1..10' });
      return true;
    }

    const notes = getAllNotes();
    const key = getNoteStorageKey(slot, platform);

    if (req.method === 'GET') {
      const record = notes[key];
      if (!record) {
        sendJson(res, 404, { error: 'note not found' });
        return true;
      }
      sendJson(res, 200, record);
      return true;
    }

    if (req.method === 'PUT') {
      try {
        const body = await parseRequestBody(req);
        notes[key] = {
          content: String(body.content || ''),
          timestamp: body.timestamp || Date.now()
        };
        saveJson(NOTES_FILE, notes);
        sendJson(res, 200, { ok: true });
      } catch (_) {
        sendJson(res, 400, { error: 'invalid JSON' });
      }
      return true;
    }

    sendJson(res, 405, { error: 'method not allowed' });
    return true;
  }

  if (url.pathname === '/api/bao-writer-templates') {
    if (req.method === 'GET') {
      sendJson(res, 200, { templates: getTemplates() });
      return true;
    }

    if (req.method === 'PUT') {
      try {
        const body = await parseRequestBody(req);
        const templates = Array.isArray(body.templates) ? body.templates : null;
        if (!templates) {
          sendJson(res, 400, { error: 'templates array is required' });
          return true;
        }
        if (templates.length > MAX_TEMPLATES) {
          sendJson(res, 400, { error: `template limit exceeded (${MAX_TEMPLATES})` });
          return true;
        }
        saveJson(TEMPLATES_FILE, templates);
        sendJson(res, 200, { ok: true, count: templates.length, maxTemplates: MAX_TEMPLATES });
      } catch (_) {
        sendJson(res, 400, { error: 'invalid JSON' });
      }
      return true;
    }

    sendJson(res, 405, { error: 'method not allowed' });
    return true;
  }

  if (url.pathname === '/api/bao-writer-images') {
    if (req.method === 'GET') {
      sendJson(res, 200, { images: getWriterImages() });
      return true;
    }

    sendJson(res, 405, { error: 'method not allowed' });
    return true;
  }

  return false;
}

const server = http.createServer(async (req, res) => {
  try {
    const url = new URL(req.url, `http://${req.headers.host || 'localhost'}`);
    const handled = await handleApi(req, res, url);
    if (handled) return;
    serveStatic(req, res, url.pathname);
  } catch (error) {
    sendJson(res, 500, { error: 'server error', detail: error.message });
  }
});

server.listen(PORT, HOST, () => {
  console.log(`BAO Writer server running at http://${HOST}:${PORT}`);
  console.log(`Open http://${HOST}:${PORT}/bao-writer.html`);
});
