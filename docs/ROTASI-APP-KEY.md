# Rotasi APP_KEY — langkah Bapak Wahyu (Tahap 1 audit 18 Des 2026)

Dokumen ini disiapkan agar APP_KEY produksi pindah dari repo publik ke
environment Vercel **tanpa mematikan situs**. Kode sudah siap-env:
`config/app.php` membaca `APP_KEY` dan `APP_PREVIOUS_KEYS` (kunci lama
selama transisi, agar API key Gemini terenkripsi dan cookie lama tetap
terbaca). Selama langkah di bawah belum selesai, `vercel.json` sengaja
belum dibersihkan supaya situs tetap hidup.

**Jangan kirim nilai kunci apa pun lewat chat.** Semua nilai ditempel
langsung di dashboard Vercel / Google AI Studio oleh Bapak Wahyu.

## Urutan aman

1. **Buat kunci baru** di komputer sendiri (jangan dari situs acak):
   `php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`
   Simpan sementara di tempat aman (password manager).
2. **Vercel → project spensainformatika → Settings → Environment
   Variables (Production)** tambahkan:
   - `APP_KEY` = kunci baru dari langkah 1.
   - `APP_PREVIOUS_KEYS` = nilai APP_KEY lama yang saat ini tertulis di
     `vercel.json` (salin persis dari file itu, jangan dikirim ke chat).
3. **Redeploy Production** di Vercel, lalu cek: beranda terbuka, login
   admin berhasil, Pengaturan terbuka. (Bila `vercel.json` masih
   menimpa environment, situs tetap memakai kunci lama — tidak apa-apa,
   langkah 4 yang mengaktifkannya.)
4. **Kabari Edi** bahwa environment sudah terisi. Edi menghapus APP_KEY
   dari `vercel.json`, push, dan verifikasi live. Setelah ini repo
   publik tidak lagi memuat kunci, dan aplikasi memakai kunci baru
   dengan kunci lama sebagai cadangan baca (`APP_PREVIOUS_KEYS`).
5. **Rotasi API key Gemini**: buat key baru di Google AI Studio, hapus
   key lama di sana, lalu tempel key baru di website: login admin →
   Pengaturan → Koreksi Essay AI (Gemini) → Simpan Key. Key baru
   terenkripsi dengan APP_KEY baru dan langsung berlaku.
6. **Backup baru**: unduh backup terenkripsi baru dari Pengaturan
   (backup lama terenkripsi kunci lama). Simpan di luar server.
7. Setelah langkah 5–6 beres dan situs normal beberapa hari, **hapus
   `APP_PREVIOUS_KEYS`** di Vercel dan redeploy. Semua pengguna mungkin
   login ulang sekali pada titik ini.
8. Terakhir, login admin → Pengaturan → **Jalankan Pembaruan Database**
   sekali (mengaktifkan kolom wajib-ganti-password guru), bila belum.

## Catatan

- Password siswa tidak berubah oleh rotasi ini (hash password tidak
  memakai APP_KEY).
- Backup `.json.gz.enc` lama hanya bisa dibuka selama kunci lamanya
  masih ada di `APP_PREVIOUS_KEYS`; buat backup baru sebelum langkah 7.
- Bila ada langkah yang hasilnya tidak normal (halaman error, login
  gagal), berhenti dan kabari Edi sebelum melanjutkan.
