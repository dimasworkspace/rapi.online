# Desain v29

Tampilan baru terinspirasi gaya aplikasi fintech gelap pada video referensi (hero biru penuh, kartu bersih, nav melayang dengan orb tengah, pill segmented), memakai palet Rapi: navy `#14213D`, kobalt `#3156E0`, hijau masuk, merah keluar. Autentikasi dan sinkronisasi akun menggunakan Supabase; lihat `HOSTINGER_SETUP.md` untuk konfigurasi backend.

## Gerak
| Efek | Perilaku |
|---|---|
| Pindah tab | Layar baru masuk dari kanan (maju) atau kiri (mundur), 0,5 dtk |
| Hero beranda | Membuka dari sudut kanan atas, lalu isinya muncul bertahap |
| Indikator tab | Sorot meluncur dengan sedikit pantulan ke tab aktif |
| Ripple | Cahaya melebar dari titik sentuh pada tombol, baris, dan tile |
| Orb Tanya | Dua cincin halo berdenyut di tengah nav |
| Daftar | Baris transaksi dan tile muncul bertahap |
| Keypad PIN | Titik PIN memantul saat terisi, tombol menyala saat ditekan |

Semua animasi mati otomatis bila perangkat memakai "Kurangi gerakan" atau Pengaturan › Animasi › Kurangi.

## Mengubah warna dan gerak
Semua token ada di blok `/* ===== Rapi v29` dalam `rapi-v28.html`: `--v-hero` (gradien hero), `--v-btn` (tombol utama), `--v-ease` dan `--v-spring` (kurva gerak), `--v-card`, `--v-cardline`. JavaScript gerak ada di `<script>` terakhir (indikator tab, arah transisi, ripple, dialog).

## Aksesibilitas yang ikut diperbaiki
Sheet menjadi dialog sungguhan (role, fokus masuk, Tab terkunci, latar `inert`, fokus kembali), landmark `main` dan role heading, label grafik berisi angka, teks minimal 12px, kontras teks hero dan tombol terukur ≥ 4,5:1 di mode terang dan gelap.
