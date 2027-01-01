# Rollback spensainformatika (Vercel + TiDB)

Deploy produksi = push ke branch `main` repo ini; Vercel membangun dan
menerbitkan otomatis ke `spensainformatika.vercel.app` dan
`www.spensainformatika.web.id`. Database produksi TiDB Cloud Starter
(Singapore). Penanggung jawab keputusan rollback: Wahyu; pelaksana: Edi.
Batas keputusan: bila website produksi rusak sesudah deploy dan belum
pulih dalam 30 menit, rollback dulu, diagnosis sesudahnya.

## Rollback kode (paling sering, tanpa menyentuh data)

1. Catat commit yang bermasalah dan commit terakhir yang sehat
   (`git log --oneline -5` atau halaman Commits GitHub).
2. Cara tercepat di Vercel: Dashboard → project `spensainformatika` →
   Deployments → pilih deployment sehat terakhir → menu `...` →
   **Promote to Production** (atau **Instant Rollback** bila tampil).
   Ini tidak mengubah repo; catat bahwa produksi sementara tidak sama
   dengan `main`.
3. Samakan repo sesudahnya: revert commit bermasalah
   (`git revert <sha>`) lalu push `main`, atau push ulang isi commit
   sehat. Jangan force-push `main` tanpa keputusan Wahyu.
4. Verifikasi: kedua domain `/login` HTTP 200 dan halaman login tampil
   normal, lalu login admin/guru/siswa uji untuk menu utama.

## Rollback pengaturan (env Vercel)

- Ubah env hanya di Vercel Dashboard → Settings → Environment Variables,
  lalu redeploy deployment terakhir agar env baru terbaca.
- Nilai secret tidak pernah ditulis di repo/chat/dokumen. `APP_KEY`
  diganti mengikuti `docs/ROTASI-APP-KEY.md`; backup lama butuh kunci
  lama di `APP_PREVIOUS_KEYS` sampai backup baru dibuat.
- Bila env database salah arah, kembalikan ke kredensial TiDB produksi
  yang berlaku, redeploy, verifikasi login.

## Rollback data (terakhir, hanya atas keputusan Wahyu)

- Backup TiDB Starter hanya berretensi 1 hari; backup logis terenkripsi
  sendiri ada di luar server (lihat `docs/BACKUP-RESTORE.md`).
- Restore selalu diuji dulu di database kosong/staging, jangan langsung
  menimpa produksi. Produksi hanya diganti sesudah jumlah
  siswa/kelas/presensi hasil restore terverifikasi sama.
- Migrasi database yang sudah jalan tidak di-rollback dengan
  `migrate:rollback` di produksi tanpa uji staging; lebih aman restore
  backup sebelum migrasi ke database baru lalu arahkan env ke sana.

## Bukti latihan restore

- 1 Januari 2027, staging SQLite terisolasi (bukan database live):
  migrasi segar + data sintetis (3 users, 1 kelas, 3 siswas),
  `php artisan backup:database` menghasilkan backup terenkripsi
  106 baris, `php artisan backup:buka` membukanya, impor JSON per baris
  ke database kosong kedua yang sudah dimigrasi: **106/106 baris masuk,
  0 gagal**, jumlah users/kelas/siswas sama persis (3/1/3),
  `PRAGMA integrity_check` = ok.
- Latihan berikutnya: minimal sebulan sekali, dan wajib sesudah ganti
  `APP_KEY` atau pindah database. Catat tanggal dan hasilnya di sini.
