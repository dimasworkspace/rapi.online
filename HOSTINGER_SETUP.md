# Menyiapkan Rapi di Hostinger

Backend ini memakai PHP 8.1+, PDO MySQL, dan session cookie same-origin. Semua pengguna membuat akun sendiri; setiap akun menyimpan catatan terpisah. Email hanya untuk login dan pemulihan password, bukan notifikasi transaksi.

Password harus 12–72 karakter. Alamat email belum diverifikasi saat pendaftaran, jadi pengguna perlu memakai alamat aktif yang bisa mereka akses untuk pemulihan password.

## Sebelum upload

1. Buat database MySQL dan user database dari hPanel Hostinger.
2. Aktifkan PHP 8.1 atau lebih baru dan ekstensi `pdo_mysql`.
3. Import `api/schema.sql` ke database yang baru dibuat.
4. Salin `api/config.example.php` (pastikan namanya memakai titik, bukan garis bawah) menjadi `api/config.php`, lalu isi:
   - `dsn`, `db_user`, dan `db_password` dari hPanel.
   - `app_url` dengan URL HTTPS lengkap menuju `rapi-v28.html`.
   - `mail_from` dengan alamat email pada domain yang sudah disiapkan.
   - `rate_key` dengan secret acak minimal 64 karakter. Jangan gunakan contoh placeholder.
5. Siapkan pengiriman email PHP di Hostinger dan uji email pemulihan. Rapi memakai `mail()` PHP; email reset tidak akan berfungsi sampai server mengizinkan pengiriman.

## Upload dan uji

Jangan upload folder `local`, folder `tests`, `start-lokal.sh`, `start-lokal.bat`, dan `TEST_LOKAL.md`; semuanya hanya untuk tes di komputer sendiri.

Upload `rapi-v28.html`, `manifest.webmanifest`, `rapi-icon.svg`, `sw.js`, dan folder `api` ke direktori yang sama di `public_html`. Pastikan `api/.htaccess` ikut terupload (file diawali titik kadang tersembunyi di File Manager; aktifkan "Tampilkan file tersembunyi"). File itu menutup akses web ke `config.php`, `schema.sql`, dan file lain selain `index.php`. Jangan membagikan `api/config.php`.

Sebelum dipakai dengan data nyata, uji:

1. Daftarkan dua akun dengan alamat email berbeda.
2. Catat transaksi di akun pertama, lalu pastikan akun kedua tidak melihatnya.
3. Masuk dengan akun pertama di dua perangkat dan pastikan catatan tersinkron.
4. Uji tautan lupa password dan pastikan password lama tidak bisa dipakai setelah reset.
5. Uji ekspor dan pemulihan cadangan JSON.
6. Di ponsel, pasang Rapi ke Layar Utama, aktifkan izin notifikasi, lalu uji setelah mencatat transaksi.

Jika ada perubahan bersamaan dari dua perangkat, Rapi menahan sinkronisasi agar tidak menimpa data diam-diam. Muat ulang halaman dan pilih versi perangkat ini (OK) atau versi server (Batal) saat diminta; versi yang tidak dipilih bisa dikembalikan dari Lainnya › Pulihkan.

Saat keluar dari akun, salinan catatan di browser ikut dihapus (data tetap ada di server). Jika ada catatan yang belum tersinkron, Rapi memperingatkan lebih dulu. Saat konflik, versi yang tidak dipilih disimpan di Lainnya › Pulihkan.

Data lama yang hanya ada di browser akan ditawarkan untuk dipindahkan ke akun pertama yang masuk pada browser tersebut. Pastikan pilihan akun benar sebelum menyetujui pemindahan.
