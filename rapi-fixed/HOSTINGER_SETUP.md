# Menyiapkan Rapi dengan Supabase

Rapi memakai Supabase Auth untuk akun dan pemulihan password, serta Postgres dengan Row Level Security (RLS) untuk menyimpan catatan. Frontend dapat di-host sebagai file statis di Hostinger; API PHP dan database MySQL tidak dipakai oleh versi ini.

## Siapkan Supabase

1. Di Supabase Dashboard, buka **SQL Editor** dan jalankan semua migration di `supabase/migrations/`, termasuk `20261219000000_app_states.sql` dan `20261221000000_mobile_auth_handoffs.sql`.
2. Di **Authentication → URL Configuration**, set **Site URL** ke alamat HTTPS aplikasi dan tambahkan URL halaman `rapi-v28.html` ke **Redirect URLs**. Jika aplikasi berada dalam subfolder, masukkan URL/subfolder yang tepat.
3. Di pengaturan **Authentication → Providers → Email**, aktifkan email dan pilih apakah pendaftaran perlu konfirmasi. Jika konfirmasi aktif, pengguna harus membuka email sebelum bisa masuk.
4. Atur panjang password minimum menjadi 12 karakter. Konfigurasikan SMTP kustom yang terverifikasi untuk email konfirmasi dan reset password; pengiriman email bawaan Supabase ditujukan untuk penggunaan terbatas/pengujian, bukan trafik produksi.
5. `supabase-config.js` berisi Project URL dan **publishable key**. Publishable/anon key memang digunakan browser; jangan pernah memasukkan `service_role` atau secret key ke frontend atau repository.

## Upload ke Hostinger

Gunakan paket `rapi-fixed-hostinger.zip` di root repository. Ekstrak isinya langsung ke `public_html` tanpa membuat subfolder tambahan. Paket berisi berkas frontend yang dibutuhkan (`rapi-v28.html`, `manifest.webmanifest`, `rapi-icon.svg`, `sw.js`, `supabase-config.js`, `supabase-client.js`, `mobile-install.html`, `mobile-launch.html`, dan `mobile-distribution.js`); jangan upload folder `api`, `local`, `tests`, atau file SQL.

Pastikan situs berjalan melalui HTTPS. Setelah upload, uji:

1. Buat akun baru, ikuti konfirmasi email jika diaktifkan, lalu masuk.
2. Catat transaksi dan muat ulang halaman; data harus tetap muncul.
3. Masuk dengan akun berbeda dan pastikan catatan akun pertama tidak terlihat.
4. Masuk dengan akun yang sama di dua browser; ubah catatan di satu browser dan pastikan browser lain menerima pembaruan.
5. Uji perubahan bersamaan, konflik revisi, keluar akun, lupa password, dan impor/pemulihan cadangan.
6. Setelah beta native tersedia, instal Android APK atau iOS TestFlight dan uji login serta sinkronisasi akun.
7. Isi URL APK Android dan TestFlight iOS di `mobile-distribution.js`, lalu uji instalasi melalui QR dan handoff akun satu kali.

## Catatan migrasi dan operasional

- Akun/password MySQL lama tidak otomatis berpindah ke Supabase Auth. Pengguna perlu membuat akun baru.
- QR handoff mobile memerlukan Edge Function `mobile-auth-handoff`. Deploy melalui Supabase CLI dan atur `MOBILE_AUTH_ALLOWED_ORIGINS` ke origin web production, `capacitor://localhost`, `https://localhost`, serta origin lokal yang dipakai untuk pengujian. Jangan menaruh service-role key di frontend.
- Sebelum pindah dari aplikasi lama, ekspor cadangan JSON lalu impor ke akun Supabase baru. Jangan menghapus atau menimpa data lama sebelum hasil impor diverifikasi.
- Jalankan pemeriksaan kebijakan database di project lokal Supabase (membutuhkan Docker Desktop): `supabase start`, `supabase db reset`, lalu `supabase test db`. File tes ada di `supabase/tests/app_states.test.sql`.
- Siapkan backup database Supabase dan uji pemulihannya sebelum menyimpan data keuangan nyata.
