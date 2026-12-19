# Mencoba Rapi secara lokal

Rapi terhubung ke project Supabase yang dikonfigurasi di `supabase-config.js`; data uji disimpan di project tersebut, bukan di komputer. Konfigurasi saat ini menunjuk ke project Supabase yang sudah dipilih. Sebelum tes yang membuat akun atau transaksi, ganti URL dan publishable key ke project uji terpisah; jangan uji dengan data keuangan nyata.

Jalankan server lokal agar browser memakai HTTP localhost (bukan `file://`):

- **Windows:** klik `start-lokal.bat`.
- **Mac/Linux:** jalankan `./start-lokal.sh`, lalu buka http://localhost:8080.
- Port lain: `./start-lokal.sh 9000`.

PHP CLI dibutuhkan hanya untuk server statis lokal; ekstensi SQLite/MySQL tidak dibutuhkan. Sebelum membuka aplikasi, pastikan URL dan publishable key di `supabase-config.js` benar, jalankan migrasi SQL, dan masukkan URL localhost ke **Authentication → URL Configuration → Redirect URLs** di Supabase.

## Tes

```sh
node tests/supabase-client.test.js
pip install playwright
playwright install chromium
python3 tests/regression.py http://localhost:8080
python3 tests/ui-v29.py http://localhost:8080
```

Tes regresi membuat akun dan transaksi pada project Supabase yang dikonfigurasi. Pakai project uji, dan nonaktifkan konfirmasi email hanya jika memang diperlukan untuk tes otomatis. `tests/api-test.sh` adalah tes API PHP lama dan tidak berlaku untuk integrasi Supabase.

Tes RLS database membutuhkan Docker Desktop dan Supabase CLI:

```sh
supabase start
supabase db reset
supabase test db
```

Sebelum rilis, tes manual login multi-perangkat, konflik perubahan, reset password, ekspor/impor, logout, dan isolasi data antar-akun.
