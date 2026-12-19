#!/usr/bin/env bash
# Menjalankan Rapi di komputer sendiri (Linux/macOS). PHP CLI hanya dipakai untuk server statis lokal.
cd "$(dirname "$0")" || exit 1
PORT="${1:-8080}"
if ! command -v php >/dev/null 2>&1; then
  echo "PHP CLI belum terpasang. macOS: brew install php | Ubuntu: sudo apt install php-cli"; exit 1
fi
echo "Rapi lokal berjalan di  http://localhost:$PORT   (Ctrl+C untuk berhenti)"
echo "Data aplikasi memakai project Supabase di supabase-config.js"
php -S "127.0.0.1:$PORT" -t . local/router.php
