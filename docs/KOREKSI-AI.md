# Kebijakan Koreksi Essay AI — spensainformatika

Dicatat 18 Desember 2026 (audit butir 20). Dokumen ini adalah catatan
dasar dan batas pemakaian layanan AI eksternal untuk koreksi essay,
agar keputusan pemakaiannya jelas dan bisa ditinjau ulang sekolah.

## Apa yang dikirim ke layanan AI

Saat guru menekan tombol koreksi AI untuk satu jawaban essay, sistem
mengirim ke penyedia AI (Google Gemini, sesuai API key di Pengaturan):

- teks pertanyaan soal,
- poin-poin kunci jawaban yang ditulis guru (rubrik),
- teks jawaban essay siswa.

Sistem **tidak** mengirim nama siswa, NISN, kelas, username, atau data
pribadi lain. Jawaban dikirim per soal, hanya atas tindakan guru, dan
hanya untuk ujian yang sudah selesai.

## Apa yang tidak dilakukan sistem

- Skor AI tidak pernah langsung menjadi nilai: guru harus menerima
  (accept) skor rekomendasi, dan guru bisa mengoreksi manual.
- Essay manual di buku siswa tidak dikirim ke AI.
- API key disimpan terenkripsi di Pengaturan dan tidak ditampilkan lagi.

## Retensi dan risiko yang diterima

- Teks jawaban yang terkirim tunduk pada kebijakan retensi penyedia AI
  (Google). Sekolah tidak mengendalikan retensi di sisi penyedia.
- Karena itu isi kiriman dibatasi seminimal mungkin (pertanyaan +
  kunci + jawaban, tanpa identitas), dan fitur bisa dimatikan kapan
  saja dengan menghapus API key di Pengaturan.
- Setiap pemakaian koreksi AI dan penerimaan skor tercatat di Audit
  Log admin (tanpa nama/NISN siswa di keterangan).

## Peninjauan

Bila sekolah memutuskan tidak lagi memakai AI eksternal, hapus API
key di Pengaturan Web; koreksi essay manual tetap berjalan penuh.
