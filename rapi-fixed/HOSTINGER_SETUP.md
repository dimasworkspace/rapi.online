# Menyiapkan Rapi dengan Supabase

Rapi memakai Supabase Auth untuk akun dan pemulihan password, serta Postgres dengan Row Level Security (RLS) untuk menyimpan catatan. Frontend dapat di-host sebagai file statis di Hostinger; API PHP dan database MySQL tidak dipakai oleh versi ini.

## Siapkan Supabase

1. Di Supabase Dashboard, buka **SQL Editor** dan jalankan `supabase/migrations/20261219000000_app_states.sql`.
2. Di **Authentication → URL Configuration**, set **Site URL** ke alamat HTTPS aplikasi dan tambahkan URL halaman `rapi-v28.html` ke **Redirect URLs**. Jika aplikasi berada dalam subfolder, masukkan URL/subfolder yang tepat.
3. Di pengaturan **Authentication → Providers → Email**, aktifkan email dan pilih apakah pendaftaran perlu konfirmasi. Jika konfirmasi aktif, pengguna harus membuka email sebelum bisa masuk.
4. Atur panjang password minimum menjadi 12 karakter. Konfigurasikan SMTP kustom yang terverifikasi untuk email konfirmasi dan reset password; pengiriman email bawaan Supabase ditujukan untuk penggunaan terbatas/pengujian, bukan trafik produksi.
5. `supabase-config.js` berisi Project URL dan **publishable key**. Publishable/anon key memang digunakan browser; jangan pernah memasukkan `service_role` atau secret key ke frontend atau repository.

## Upload ke Hostinger

Gunakan paket `rapi-fixed-hostinger.zip` di root repository. Ekstrak isinya langsung ke `public_html` tanpa membuat subfolder tambahan. Paket hanya berisi berkas frontend yang dibutuhkan (`rapi-v28.html`, `manifest.webmanifest`, `rapi-icon.svg`, `sw.js`, `supabase-config.js`, dan `supabase-client.js`); jangan upload folder `api`, `local`, `tests`, atau file SQL.

Pastikan situs berjalan melalui HTTPS. Setelah upload, uji:

1. Buat akun baru, ikuti konfirmasi email jika diaktifkan, lalu masuk.
2. Catat transaksi dan muat ulang halaman; data harus tetap muncul.
3. Masuk dengan akun berbeda dan pastikan catatan akun pertama tidak terlihat.
4. Masuk dengan akun yang sama di dua browser; ubah catatan di satu browser dan pastikan browser lain menerima pembaruan.
5. Uji perubahan bersamaan, konflik revisi, keluar akun, lupa password, dan impor/pemulihan cadangan.
6. Di ponsel, pasang aplikasi ke Layar Utama dan uji fungsi yang memerlukan izin notifikasi.

## Catatan migrasi dan operasional

- Akun/password MySQL lama tidak otomatis berpindah ke Supabase Auth. Pengguna perlu membuat akun baru.
- Sebelum pindah dari aplikasi lama, ekspor cadangan JSON lalu impor ke akun Supabase baru. Jangan menghapus atau menimpa data lama sebelum hasil impor diverifikasi.
- Jalankan pemeriksaan kebijakan database di project lokal Supabase (membutuhkan Docker Desktop): `supabase start`, `supabase db reset`, lalu `supabase test db`. File tes ada di `supabase/tests/app_states.test.sql`.
- Siapkan backup database Supabase dan uji pemulihannya sebelum menyimpan data keuangan nyata.
