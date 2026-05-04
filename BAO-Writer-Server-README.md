# BAO Writer Local Server (Templates + Notes)

This server gives you:

- Shared notes (Pages 1-10) API at `/api/bao-writer-notes`
- Shared templates API at `/api/bao-writer-templates`
- Image library API at `/api/bao-writer-images` (reads from `writer-img/`)
- Static hosting for `bao-writer.html`

## Start

1. Open a terminal in this folder.
2. Run:

```powershell
node bao-writer-server.js
```

3. Open:

`http://127.0.0.1:8088/bao-writer.html`

## Default Starter Template

On first run, the server creates `bao-writer-templates.json` with one starter template:

- `Script Styled`

## Template Limit

- Current server limit: **500 templates**
- Set in `bao-writer-server.js` via `MAX_TEMPLATES`

Client-side (Bao Writer) has no hard count limit by itself, but browser local storage size is finite.

## Data Files

The server writes these files in the same folder:

- `bao-writer-notes.json`
- `bao-writer-templates.json`

The image picker reads static files from:

- `writer-img/` (folder next to `bao-writer-server.js`)

## Endpoint Shapes

### GET `/api/bao-writer-templates`

Returns:

```json
{
  "templates": [ ... ]
}
```

### PUT `/api/bao-writer-templates`

Body:

```json
{
  "templates": [ ... ]
}
```

### GET `/api/bao-writer-notes?slot=1&platform=windows`

Returns one slot record:

```json
{
  "content": "<p>...</p>",
  "timestamp": 1710000000000
}
```

### PUT `/api/bao-writer-notes?slot=1&platform=windows`

Body:

```json
{
  "content": "<p>...</p>",
  "timestamp": 1710000000000
}
```

### GET `/api/bao-writer-images`

Returns:

```json
{
  "images": [
    { "name": "hero.png", "url": "/writer-img/hero.png" }
  ]
}
```

## Important Hosting Notes

This project requires live API routes. Creating folders such as `bao-writer-notes/` or `bao-writer-templates/` does not enable server save/load by itself.

- Notes are saved into one file: `bao-writer-notes.json`
- Templates are saved into one file: `bao-writer-templates.json`
- Image picker lists files from `writer-img/` via `/api/bao-writer-images`

## If Your Site Runs Under a Subfolder

If `bao-writer.html` is hosted under a path like `/edit/`, default `/api/...` URLs may point to the wrong location.

Set explicit endpoints before loading `bao-writer.html`:

```html
<script>
  window.BAO_WRITER_NOTES_ENDPOINT = '/edit/api/bao-writer-notes.php';
  window.BAO_WRITER_TEMPLATES_ENDPOINT = '/edit/api/bao-writer-templates.php';
  window.BAO_WRITER_IMAGES_ENDPOINT = '/edit/api/bao-writer-images.php';
</script>
```

Or set these localStorage keys from browser console:

```js
localStorage.setItem('ew-note-server-endpoint', '/edit/api/bao-writer-notes.php');
localStorage.setItem('ew-template-server-endpoint', '/edit/api/bao-writer-templates.php');
localStorage.setItem('ew-image-library-endpoint', '/edit/api/bao-writer-images.php');
location.reload();
```

## Current Hosted Layout (Reference)

For the current hosted deployment (`/edit/`):

```text
/edit/
  bao-writer.html
  api/
    bao-writer-notes.php
    bao-writer-templates.php
    bao-writer-images.php
    .htaccess
  writer-img/
  _data/
    .htaccess
    bao-writer-notes.json
    bao-writer-templates.json
```

Notes:

- `_data/` is used so JSON files are visible in FTP for troubleshooting.
- `_data/.htaccess` should block direct web access.
- New browsers auto-pick defaults from `bao-writer.html` globals, but Hosted Endpoints can still override per browser.
