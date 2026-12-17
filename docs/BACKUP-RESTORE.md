# Backup & Restore spensainformatika

Backup otomatis TiDB Cloud Starter hanya berretensi 1 hari, jadi backup logis
sendiri wajib disimpan di luar TiDB minimal 30 hari.

## Membuat backup
- Manual: login admin → Pengaturan → **Unduh Backup Database**.
  Simpan file `.json.gz` di tempat aman di luar server (mis. Google Drive
  khusus admin). File berisi data siswa, jangan dibagikan.
- Terjadwal (server/cron yang punya akses database):
  `php artisan backup:database` menulis ke `storage/app/backups/` dan
  menghapus backup lebih tua dari 30 hari. Salin hasilnya keluar server.

## Restore (uji dulu di database kosong, jangan langsung produksi)
1. Buat database MySQL/TiDB kosong, jalankan migrasi aplikasi.
2. Ekstrak: `gzip -dk backup-....json.gz`
3. Impor per baris JSON: baris pertama metadata, baris berikutnya
   `{"tabel": "...", "baris": {...}}`. Masukkan dengan urutan tabel
   induk dulu (users, kelas, siswas, lalu tabel anak) dan matikan
   pemeriksaan foreign key selama impor.
4. Verifikasi jumlah siswa/kelas/presensi sama dengan sebelum restore,
   lalu login admin dan guru untuk uji menu utama.

Backup yang belum pernah diuji restore belum dapat disebut aman.
Uji restore minimal sebulan sekali di database uji.
