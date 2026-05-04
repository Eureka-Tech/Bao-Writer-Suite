# BAO Writer Suite

A browser-based creative writing and productivity suite built as a single-page HTML application. No frameworks, no build step — just HTML, CSS, and JavaScript that runs anywhere.

Live at **[baoschmidt.com/writer](https://baoschmidt.com/writer/bao-writer.html)**

---

## What's in the suite

| App | Description |
|-----|-------------|
| **BAO Writer** (`bao-writer.html`) | Rich-text editor with multi-slot notes, server sync, template library, image library, and export options |
| **File Compare** (`FileCompare.html`) | Side-by-side text diff tool |
| **Translator** (`Translator.html`) | Browser-based translation helper |
| **Calculator** (`Calculator.html`) | Floating calculator |
| **Currency Converter** (`CurrencyConverter.html`) | Live exchange rate converter |
| **Image Editor** (`ImageEditor.html`) | Basic in-browser image editing |
| **NC Viewer** (`NCviewer.html`) | G-code / CNC file viewer |
| **Screen Capture** (`ScreenCapture.html`) | Browser screen capture utility |
| **PowerShell Shortcut Maker** (`PowerShellShortcutMaker.html`) | Windows shortcut generator |

---

## BAO Writer — key features

- **Rich-text editing** with formatting toolbar
- **Multi-slot notes** (pages 1–5) with independent storage modes
- **Server sync** — notes and templates saved to PHP backend, scoped per user account
- **Local storage fallback** — works offline; syncs when server is available
- **Template library** — save, load, and manage reusable text blocks
- **Image library** — browse hosted images and insert into notes
- **Export** — copy to clipboard, download as `.txt`, or open in a new window
- **Multi-platform awareness** — separate note slots for Windows, Mac, Linux, iOS, Android
- **User accounts** — register/login with email and password; HttpOnly session cookies; bcrypt password hashing

---

## Architecture

```
bao-writer.html          ← single-file app (HTML + CSS + JS, no build step)
api/
  bao-writer-auth-*.php  ← register / login / logout / session check
  bao-writer-notes.php   ← server-side note read/write (per user)
  bao-writer-templates.php ← server-side template read/write (per user)
  bao-writer-images.php  ← image library listing
_data/                   ← JSON file storage (not committed; created by server)
  bao-writer-users.json
  bao-writer-sessions.json
  bao-writer-notes.json
  bao-writer-templates.json
```

The backend is plain PHP — no framework, no database required. Storage is flat JSON files on the server. This makes it deployable on any shared hosting that supports PHP 8+.

---

## Branches

| Branch | Purpose |
|--------|---------|
| `main` | Stable single-user version (deployed to `/edit/`) |
| `feature/multiuser-monetization-php` | Multi-user version with accounts and plan enforcement (deployed to `/writer/`) |

---

## Deployment

Upload to any PHP-capable web host:

1. Copy `bao-writer.html` and the `api/` folder to your web root
2. Create a `_data/` folder alongside `api/` and ensure PHP can write to it
3. That's it — no composer, no npm, no database setup

---

## Security notes

- Passwords hashed with `password_hash()` / `PASSWORD_BCRYPT`
- Sessions stored server-side; only a random token hash is kept (never the raw token)
- Session cookies are HttpOnly, SameSite=Lax, Secure on HTTPS
- Plan expiry is enforced server-side using the **server clock** — client clock manipulation has no effect

---

## Author

Hans Eskesen — [Eureka Tech](https://eureka-tech.ca) / [BAO & Schmidt Design](https://baoschmidt.com)

Built with AI assistance via GitHub Copilot.
