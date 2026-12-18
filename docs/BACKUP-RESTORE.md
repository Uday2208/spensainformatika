# Backup & Restore spensainformatika

Backup otomatis TiDB Cloud Starter hanya berretensi 1 hari, jadi backup logis
sendiri wajib disimpan di luar TiDB minimal 30 hari. Sejak Tahap 2 audit
18 Des 2026 file backup selalu **terenkripsi** (`.json.gz.enc`).

## Membuat backup
- Manual: login admin → Pengaturan → isi **Password Admin** → **Unduh
  Backup Database Terenkripsi** (POST, dibatasi percobaannya, tercatat
  audit). Simpan file `.json.gz.enc` di tempat aman di luar server
  (mis. Google Drive khusus admin). File berisi data siswa terenkripsi;
  tetap jangan dibagikan.
- Terjadwal (server/cron yang punya akses database):
  `php artisan backup:database` menulis file terenkripsi ke
  `storage/app/backups/` dan menghapus backup lebih tua dari 30 hari.
  Salin hasilnya keluar server.

## Membuka backup terenkripsi
Butuh APP_KEY yang sama dengan saat backup dibuat (atau kunci lama ada
di `APP_PREVIOUS_KEYS`):

```
php artisan backup:buka backup-spensainformatika-YYYYMMDD-HHMMSS.json.gz.enc
```

Hasilnya file `.json.gz` di sebelahnya. Setelah APP_KEY dirotasi, buat
backup baru sebelum `APP_PREVIOUS_KEYS` dihapus (lihat
docs/ROTASI-APP-KEY.md).

## Restore (uji dulu di database kosong, jangan langsung produksi)
1. Buka enkripsi backup (di atas), lalu buat database MySQL/TiDB kosong
   dan jalankan migrasi aplikasi.
2. Ekstrak: `gzip -dk backup-....json.gz`
3. Impor per baris JSON: baris pertama metadata, baris berikutnya
   `{"tabel": "...", "baris": {...}}`. Masukkan dengan urutan tabel
   induk dulu (users, kelas, siswas, lalu tabel anak) dan matikan
   pemeriksaan foreign key selama impor.
4. Verifikasi jumlah siswa/kelas/presensi sama dengan sebelum restore,
   lalu login admin dan guru untuk uji menu utama.

Backup yang belum pernah diuji restore belum dapat disebut aman.
Uji restore minimal sebulan sekali di database uji.
