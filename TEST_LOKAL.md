# Mencoba Rapi di komputer sendiri

**Jangan buka `rapi-v28.html` dengan klik dua kali.** Browser lalu memakai alamat `file://` dan memblokir panggilan ke `api/index.php`, sehingga muncul "Backend belum siap". Rapi harus dijalankan lewat server PHP.

## Cara tercepat (tanpa MySQL)
Butuh PHP 8.1+ dengan ekstensi `pdo_sqlite` (sudah ada di XAMPP, Laragon, Homebrew, dan paket `php-sqlite3` Ubuntu).

- **Windows:** klik dua kali `start-lokal.bat` (mencari PHP di PATH, XAMPP, atau Laragon). Browser terbuka otomatis.
- **Mac/Linux:** `./start-lokal.sh` lalu buka http://localhost:8080
- Port lain: `./start-lokal.sh 9000`

Data uji tersimpan di `local/data/rapi.sqlite`. Hapus file itu untuk mulai dari nol.

**Email pemulihan password** tidak dikirim di mode ini. Tautannya ditulis ke `local/outbox/*.txt`; buka file terbaru lalu salin tautannya ke browser.

Mode ini memakai kode `api/index.php` yang sama dengan produksi. Yang berbeda hanya database (SQLite, bukan MySQL), email (ditulis ke file), dan `http://` diizinkan.

## Tes otomatis (opsional)
```
pip install playwright && playwright install chromium
python3 tests/regression.py http://localhost:8080     # 15 pemeriksaan
bash tests/api-test.sh http://localhost:8080          # keamanan dan validasi API
```

## Uji manual perbaikan terbaru
- Tekan **Esc** saat Pengaturan terbuka: sheet menutup. Di keypad PIN, Esc tidak menutupnya.
- **Keluar dari akun**: kunci `rapi_user_<id>` di DevTools › Application › Local Storage hilang.
- **Konflik**: login akun yang sama di dua browser, catat di keduanya, muat ulang browser pertama: dialog OK/Batal tampil, versi yang tidak dipilih ada di Lainnya › Pulihkan.

## Menguji dengan MySQL (mirip Hostinger)
Buat database `rapi`, import `api/schema.sql`, salin `api/config.example.php` menjadi `api/config.php` dan isi, lalu `php -S localhost:8080` dari folder ini. (`php -S` tidak membaca `.htaccess`; cek `.htaccess` langsung di Hostinger: `/api/config.php` dan `/api/schema.sql` harus 403/404.)
