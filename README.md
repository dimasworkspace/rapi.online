# Rapi

Rapi is an Indonesian-language personal and small-business finance tracker. The web app is `rapi-v28.html`; its PHP API stores account data and supports synchronization between devices.

## Run locally

Requirements: PHP 8.1+ with PDO SQLite enabled.

- Windows: run `start-lokal.bat`.
- macOS/Linux: run `./start-lokal.sh`.

The local server stores test data under `local/data/`. Password-recovery links are written to `local/outbox/` instead of being emailed.

See [TEST_LOKAL.md](TEST_LOKAL.md) for local setup and test instructions.

## Deploy

For Hostinger deployment, database setup, and security-sensitive configuration, follow [HOSTINGER_SETUP.md](HOSTINGER_SETUP.md). Do not commit `api/config.php`, `local/config.local.php`, or any real database files.

## Project layout

- `rapi-v28.html`, `manifest.webmanifest`, `rapi-icon.svg`, `sw.js` - web app and PWA assets
- `api/` - production PHP API and MySQL schema
- `local/` - local SQLite adapter and runtime-only data
- `tests/` - API and browser regression tests
