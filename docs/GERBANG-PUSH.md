# Gerbang Rutin Sebelum Push

Dipasang 1 Januari 2027 sesudah spensainformatika lolos audit lima aturan,
supaya advisory paket, masalah format, dan test merah tidak menumpuk lagi
sampai audit berikutnya.

## Tiga pemeriksaan

1. `composer audit` — gagal bila ada paket ber-advisory keamanan.
2. `vendor/bin/pint --test` — gagal bila format kode melanggar.
3. `php artisan test` — gagal bila ada test merah.

## Cara menjalankan

- **Otomatis:** GitHub Actions (`.github/workflows/ci.yml`) menjalankan
  ketiganya pada setiap push ke `main` dan setiap pull request ke `main`,
  sebelum build frontend. Run merah berarti gerbang gagal; jangan abaikan.
- **Lokal, satu perintah:** `bash scripts/gerbang.sh`
  Skrip memasang dependensi dan menyiapkan `.env` uji bila belum ada,
  lalu menjalankan tiga pemeriksaan yang sama persis dengan Actions.

## Aturan

- Gerbang gagal diperbaiki penyebabnya, bukan dilemahkan pemeriksaannya.
- Push ke `main` langsung ter-deploy ke Vercel, jadi jalankan gerbang lokal
  dulu sebelum push; Actions adalah jaring pengaman kedua.
