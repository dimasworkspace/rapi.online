#!/usr/bin/env bash
# Menjalankan Rapi di komputer sendiri (Linux/macOS). Butuh PHP 8.1+ dengan pdo_sqlite.
cd "$(dirname "$0")" || exit 1
PORT="${1:-8080}"
if ! command -v php >/dev/null 2>&1; then
  echo "PHP belum terpasang. macOS: brew install php | Ubuntu: sudo apt install php-cli php-sqlite3"; exit 1
fi
if ! php -m | grep -qi pdo_sqlite; then
  echo "Ekstensi pdo_sqlite belum aktif. Ubuntu: sudo apt install php-sqlite3"; exit 1
fi
echo "Rapi lokal berjalan di  http://localhost:$PORT   (Ctrl+C untuk berhenti)"
echo "Email pemulihan password tidak dikirim; tautannya ditulis ke folder local/outbox/"
php -S "127.0.0.1:$PORT" -t . local/router.php
