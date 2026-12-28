# DESIGN.md — SPENSA Informatika

Kontrak visual proyek, diekstrak dari kode yang sudah berjalan (28 Des 2026).
Identitas existing menang; referensi luar hanya bila kontrak ini tidak
menjawab tugas.

## 1. Karakter visual
Buletin sekolah yang hangat, editorial, dan operasional: kertas krem, hijau
papan tulis, judul serif rata kiri, garis ganda, data nyata siswa/kelas.
Bukan template SaaS generik. Login Robot Kapur adalah wajah khas produk.

## 2. Token warna
- Hijau utama `#17663B`, hijau gelap `#06472F`: aksi, header, identitas.
- Navy sekolah `#17365B`: pendukung, essay/AI, status Dispen.
- Krem `#FFFBE8`, kuning `#FFF18A`, kunyit/oranye `#A84B0B`: area baca dan
  aksen hemat. Toska `#13B8A5`: status berhasil.
- Teks `#1C2E24`, teks redup `#52665A`, garis `#DDE4D6`.
- Kelas lama Tailwind `blue/emerald/green` dipetakan ke skala hijau;
  `indigo/violet/purple` ke skala navy; `sky/cyan/teal` ke toska;
  `amber/yellow/orange` ke kunyit. Nama kelas lama bukan warna render.
- Kontras teks biasa minimal 4,5:1; status tidak dikode warna saja.

## 3. Tipografi
Plus Jakarta Sans untuk antarmuka; Source Serif 4 hanya judul editorial.
Tiga tingkat ukuran per halaman admin: judul 18px, isi 14px, label/keterangan
12px; angka strip statistik 20px. Judul tabel/form huruf biasa (bukan kapital
semua); kapital hanya status. Label bagian adalah judul/label fungsional,
bukan kicker di atas heading. Tombol utama hijau solid `#17663B`, sekunder
garis hijau, hapus merah; radius tombol/input 10px, panel 12px, chip 999px;
jarak antarblok 16px, padding panel 16px, baris tabel HP 8px vertikal.
Hero hijau hanya Beranda; halaman data memakai judul ringkas satu baris.
Statistik admin strip angka sejajar satu baris tanpa kartu pastel.

## 4. Spasi, bentuk, kedalaman
Padat untuk admin/guru, lapang secukupnya untuk publik/siswa. Radius kecil
untuk daftar/editorial, lebih besar hanya untuk panel tugas. Bayangan
lembut hijau gelap, tanpa glow berwarna. Kartu hanya bila mengelompokkan
tugas/data; daftar artikel dan baris data tidak dipaksa jadi kartu benefit.

## 5. Komponen kunci
Tombol utama hijau solid; tombol sekunder garis/teks hijau. Tabel HP berubah
menjadi baris/kartu terbaca. State wajib: hover, fokus terlihat, aktif,
nonaktif, loading, kosong beraksi, error dengan pemulihan. Ikon SVG satu
gaya; ikon dekoratif tanpa fungsi dilarang.

## 6. Gerak
Gerak menjelaskan perubahan status, bukan dekorasi. Hindari `transition-all`
pada permukaan baru/diubah; sebut properti yang berubah. Hormati
`prefers-reduced-motion` dan saklar Kurangi animasi siswa.

## 7. Larangan anti-generik
Warisi baseline dua tingkat tim Edi Laher (ditetapkan Wahyu 28 Des 2026).
Tingkat 1 dilarang keras kecuali perintah langsung Wahyu: gradasi
ungu-biru/indigo bawaan AI, tiga kartu seragam ikon+judul+teks, kartu dalam
kartu, ikon dekoratif, emoji sebagai ikon, kicker/eyebrow, teks gradasi,
glow berwarna, benefit-speak, statistik karangan, tiruan identitas brand.
Tingkat 2 ditolak bawaan kecuali alasan tercatat di sini: glass/blur
dekoratif, hero tengah dua tombol, Inter/Roboto tunggal, radius sama di
semua elemen, monospace kostum, bayangan offset keras, modal tanpa fokus
khusus, nomor 01/02/03 tanpa informasi, hero metric.
Pengecualian tercatat: emoji ribbon Excel Mini dipertahankan demi
kesetiaan SPENSA Mini Excel v7 perintah Wahyu; perilaku dan tampilan v7
tidak diubah oleh aturan ini. Radius xl/2xl lama pada panel operasional
dipertahankan sampai permukaan itu disentuh, lalu dinilai ulang.

## 8. Responsif
HP siswa/guru adalah permukaan utama: uji 360–390px, tanpa scroll
horizontal, target sentuh minimal 44px, tabel tidak memaksa zoom.
Desktop menambah kolom/kepadatan, bukan mengganti identitas.

## 9. Panduan prompt agen
Baca file ini dan token `resources/css/app.css` sebelum mengubah UI.
Pakai identitas existing, sebut pengecualian tingkat 2 yang dipakai,
dan buktikan hasil dengan screenshot HP + desktop serta test relevan.
Jangan mengubah password siswa, bank soal, atau perilaku Excel Mini v7
dalam pekerjaan visual.
