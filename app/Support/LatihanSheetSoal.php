<?php

namespace App\Support;

/**
 * Katalog soal Latihan Sheet kelas 7 (buatan sendiri, konteks sekolah).
 * Data tiap soal: baris [keterangan, nilai] mulai baris 2 kolom A/B,
 * sel target di kolom B setelah baris data terakhir.
 */
class LatihanSheetSoal
{
    public static function semua(?int $kelasId = null): array
    {
        return array_merge(self::bawaanUntukKelas($kelasId), self::soalGuru($kelasId));
    }

    /** Penyesuaian soal bawaan oleh guru tertentu: kode => baris override terbit. */
    public static function penyesuaianBawaan(array $guruIds): array
    {
        if (!$guruIds || !\App\Models\LatihanSheetSoalGuru::tabelAda()
            || !\App\Models\LatihanSheetSoalGuru::kolomBawaanAda()) return [];
        $hasil = [];
        foreach (\App\Models\LatihanSheetSoalGuru::whereIn('guru_id', $guruIds)
            ->whereNotNull('bawaan_kode')->where('terbit', true)->orderBy('id')->get() as $x) {
            $hasil[$x->bawaan_kode] = $x;
        }
        return $hasil;
    }

    /** Soal bawaan sebagaimana dilihat satu guru (edit/hapusnya sendiri). */
    public static function bawaanUntukGuru(?int $guruId): array
    {
        return self::terapkanPenyesuaian($guruId ? [$guruId] : []);
    }

    /** Soal bawaan untuk siswa kelas ini: mengikuti guru pengampu kelas. */
    public static function bawaanUntukKelas(?int $kelasId): array
    {
        if (!$kelasId) return self::bawaan();
        try {
            $guruIds = \Illuminate\Support\Facades\DB::table('guru_kelas')
                ->where('kelas_id', $kelasId)->pluck('user_id')->all();
        } catch (\Throwable $e) { $guruIds = []; }
        return self::terapkanPenyesuaian($guruIds);
    }

    protected static function terapkanPenyesuaian(array $guruIds): array
    {
        $penyesuaian = self::penyesuaianBawaan($guruIds);
        if (!$penyesuaian) return self::bawaan();
        $hasil = [];
        foreach (self::bawaan() as $soal) {
            $x = $penyesuaian[$soal['kode']] ?? null;
            if ($x && $x->dihapus) continue;
            $hasil[] = $x ? $x->keArray() : $soal;
        }
        return $hasil;
    }

    /**
     * Soal terbit buatan guru yang dipilih guru untuk kelas ini.
     * Soal dibuat tanpa kelas tujuan; kelas dipilih setelahnya lewat
     * baris aktif per soal (latihan_sheet_soal_kelas). Soal lama yang
     * masih ber-kelas_id dan belum punya baris pilihan dianggap sudah
     * dipilih untuk kelas lamanya, kecuali dinonaktifkan guru.
     */
    public static function soalGuru(?int $kelasId): array
    {
        if (!$kelasId || !\App\Models\LatihanSheetSoalGuru::tabelAda()) return [];
        $pilihan = \App\Models\LatihanSheetSoalKelas::where('kelas_id', $kelasId)
            ->pluck('aktif', 'soal_kode')->all();
        $q = \App\Models\LatihanSheetSoalGuru::where('terbit', true);
        if (\App\Models\LatihanSheetSoalGuru::kolomBawaanAda()) $q->whereNull('bawaan_kode');
        return $q
            ->orderBy('id')->get()
            ->filter(function ($x) use ($kelasId, $pilihan) {
                if (array_key_exists($x->kode(), $pilihan)) {
                    return (bool) $pilihan[$x->kode()];
                }
                return (int) $x->kelas_id === (int) $kelasId;
            })
            ->map(fn ($x) => $x->keArray())->all();
    }

    public static function bawaan(): array
    {
        return [
            [
                'kode' => 'rumus-pertama', 'kelompok' => 'Dasar Rumus', 'judul' => 'Rumus Pertamaku', 'tingkat' => 'Dasar', 'fungsi' => null,
                'cerita' => 'Di koperasi sekolah, harga satu buku tulis Rp8.000 dan satu pensil Rp4.000.',
                'tugas' => 'Di sel target, buat rumus untuk menjumlahkan harga buku dan pensil. Gunakan alamat sel, bukan mengetik hasil akhirnya.',
                'header' => ['Barang', 'Harga (Rp)'],
                'data' => [['Buku tulis', 8000], ['Pensil', 4000]],
                'label_target' => 'Total bayar', 'hasil' => 12000,
                'petunjuk' => ['Rumus selalu diawali tanda sama dengan (=).', 'Harga buku ada di sel B2 dan harga pensil di B3.', 'Tulis =B2+B3 lalu tekan Cek Jawaban.'],
                'pembahasan' => 'Rumus =B2+B3 menjumlahkan isi sel B2 dan B3. Bila harga berubah, total ikut berubah otomatis.',
            ],
            [
                'kode' => 'sum-uang-jajan', 'kelompok' => 'Latihan SUM', 'judul' => 'Total Uang Jajan Seminggu', 'tingkat' => 'Dasar', 'fungsi' => 'SUM',
                'cerita' => 'Rani mencatat uang jajan yang ia terima dari Senin sampai Kamis.',
                'tugas' => 'Gunakan fungsi SUM untuk menghitung total uang jajan Rani.',
                'header' => ['Hari', 'Uang jajan (Rp)'],
                'data' => [['Senin', 5000], ['Selasa', 7000], ['Rabu', 6000], ['Kamis', 8000]],
                'label_target' => 'Total', 'hasil' => 26000,
                'petunjuk' => ['Fungsi SUM menjumlahkan banyak sel sekaligus.', 'Data uang jajan ada di B2 sampai B5, ditulis B2:B5.', 'Tulis =SUM(B2:B5).'],
                'pembahasan' => '=SUM(B2:B5) menjumlahkan semua angka dari B2 sampai B5: 5.000+7.000+6.000+8.000 = 26.000.',
            ],
            [
                'kode' => 'average-nilai', 'kelompok' => 'Latihan AVERAGE', 'judul' => 'Rata-rata Nilai Ulangan', 'tingkat' => 'Dasar', 'fungsi' => 'AVERAGE',
                'cerita' => 'Dimas mendapat nilai ulangan Informatika empat kali semester ini.',
                'tugas' => 'Gunakan fungsi AVERAGE untuk menghitung rata-rata nilai Dimas.',
                'header' => ['Ulangan', 'Nilai'],
                'data' => [['Ulangan 1', 70], ['Ulangan 2', 80], ['Ulangan 3', 90], ['Ulangan 4', 60]],
                'label_target' => 'Rata-rata', 'hasil' => 75,
                'petunjuk' => ['AVERAGE menghitung rata-rata sekumpulan angka.', 'Nilai ada di B2 sampai B5.', 'Tulis =AVERAGE(B2:B5).'],
                'pembahasan' => '=AVERAGE(B2:B5) menghitung (70+80+90+60) dibagi 4 = 75.',
            ],
            [
                'kode' => 'max-nilai', 'kelompok' => 'Latihan MAX', 'judul' => 'Nilai Tertinggi Kelas', 'tingkat' => 'Dasar', 'fungsi' => 'MAX',
                'cerita' => 'Berikut nilai kuis lima siswa kelas VII K.',
                'tugas' => 'Gunakan fungsi MAX untuk mencari nilai tertinggi.',
                'header' => ['Siswa', 'Nilai kuis'],
                'data' => [['Siswa A', 65], ['Siswa B', 88], ['Siswa C', 72], ['Siswa D', 95], ['Siswa E', 80]],
                'label_target' => 'Nilai tertinggi', 'hasil' => 95,
                'petunjuk' => ['MAX mencari angka paling besar.', 'Nilai kuis ada di B2 sampai B6.', 'Tulis =MAX(B2:B6).'],
                'pembahasan' => '=MAX(B2:B6) mengembalikan angka terbesar, yaitu 95.',
            ],
            [
                'kode' => 'min-nilai', 'kelompok' => 'Latihan MIN', 'judul' => 'Nilai Terendah Kelas', 'tingkat' => 'Dasar', 'fungsi' => 'MIN',
                'cerita' => 'Berikut nilai kuis lima siswa kelas VII K pada minggu berikutnya.',
                'tugas' => 'Gunakan fungsi MIN untuk mencari nilai terendah.',
                'header' => ['Siswa', 'Nilai kuis'],
                'data' => [['Siswa A', 78], ['Siswa B', 58], ['Siswa C', 84], ['Siswa D', 69], ['Siswa E', 91]],
                'label_target' => 'Nilai terendah', 'hasil' => 58,
                'petunjuk' => ['MIN mencari angka paling kecil.', 'Nilai kuis ada di B2 sampai B6.', 'Tulis =MIN(B2:B6).'],
                'pembahasan' => '=MIN(B2:B6) mengembalikan angka terkecil, yaitu 58.',
            ],
            [
                'kode' => 'count-kehadiran', 'kelompok' => 'Latihan COUNT', 'judul' => 'Berapa Hari Tercatat?', 'tingkat' => 'Sedang', 'fungsi' => 'COUNT',
                'cerita' => 'Wali kelas mencatat jumlah siswa hadir selama empat hari.',
                'tugas' => 'Gunakan fungsi COUNT untuk menghitung berapa hari yang sudah tercatat datanya.',
                'header' => ['Hari', 'Siswa hadir'],
                'data' => [['Senin', 30], ['Selasa', 29], ['Rabu', 31], ['Kamis', 28]],
                'label_target' => 'Hari tercatat', 'hasil' => 4,
                'petunjuk' => ['COUNT menghitung berapa sel yang berisi angka.', 'Data kehadiran ada di B2 sampai B5.', 'Tulis =COUNT(B2:B5).'],
                'pembahasan' => '=COUNT(B2:B5) menghitung sel berisi angka: ada 4 sel, artinya 4 hari tercatat.',
            ],
            [
                'kode' => 'if-tuntas', 'kelompok' => 'Latihan IF', 'judul' => 'Tuntas atau Belum?', 'tingkat' => 'Sedang', 'fungsi' => 'IF',
                'cerita' => 'Nilai ketuntasan (KKM) Informatika adalah 75. Nilai Sinta 82.',
                'tugas' => 'Gunakan fungsi IF: bila nilai Sinta 75 atau lebih, tampilkan "Tuntas", bila kurang tampilkan "Belum Tuntas".',
                'header' => ['Keterangan', 'Nilai'],
                'data' => [['Nilai Sinta', 82], ['KKM', 75]],
                'label_target' => 'Keterangan', 'hasil' => 'Tuntas',
                'petunjuk' => ['IF memeriksa syarat: IF(syarat, bila benar, bila salah).', 'Syaratnya nilai di B2 lebih besar atau sama dengan 75, ditulis B2>=75.', 'Tulis =IF(B2>=75,"Tuntas","Belum Tuntas").'],
                'pembahasan' => '=IF(B2>=75,"Tuntas","Belum Tuntas") memeriksa 82>=75 benar, jadi hasilnya "Tuntas".',
            ],
            [
                'kode' => 'diskon-koperasi', 'kelompok' => 'Soal Cerita', 'judul' => 'Diskon di Koperasi', 'tingkat' => 'Sedang', 'fungsi' => null,
                'cerita' => 'Harga sebuah tas di koperasi sekolah Rp50.000. Minggu ini ada diskon 10%.',
                'tugas' => 'Buat rumus harga yang harus dibayar setelah diskon 10%. Gunakan alamat sel harga.',
                'header' => ['Keterangan', 'Harga (Rp)'],
                'data' => [['Harga tas', 50000]],
                'label_target' => 'Bayar setelah diskon', 'hasil' => 45000,
                'petunjuk' => ['Diskon 10% artinya potongan sebesar 10% dari harga.', 'Potongannya B2*10%, bayarnya harga dikurangi potongan.', 'Tulis =B2-(B2*10%) atau =B2*90%.'],
                'pembahasan' => 'Potongan = 50.000 x 10% = 5.000, jadi bayar = 50.000 - 5.000 = 45.000. Rumusnya =B2-(B2*10%).',
            ],
            [
                'kode' => 'sum-kantin', 'kelompok' => 'Latihan SUM', 'judul' => 'Penjualan Kantin Hari Ini', 'tingkat' => 'Sedang', 'fungsi' => 'SUM',
                'cerita' => 'Kantin sekolah mencatat penjualan empat menu hari ini.',
                'tugas' => 'Gunakan fungsi SUM untuk menghitung total penjualan kantin.',
                'header' => ['Menu', 'Penjualan (Rp)'],
                'data' => [['Nasi bungkus', 120000], ['Mie goreng', 85000], ['Es teh', 40000], ['Gorengan', 55000]],
                'label_target' => 'Total penjualan', 'hasil' => 300000,
                'petunjuk' => ['Penjualan ada di B2 sampai B5.', 'SUM menjumlahkan rentang sel.', 'Tulis =SUM(B2:B5).'],
                'pembahasan' => '=SUM(B2:B5) = 120.000+85.000+40.000+55.000 = 300.000.',
            ],
            [
                'kode' => 'average-kehadiran', 'kelompok' => 'Latihan AVERAGE', 'judul' => 'Rata-rata Kehadiran', 'tingkat' => 'Sedang', 'fungsi' => 'AVERAGE',
                'cerita' => 'Jumlah siswa hadir kelas VII K selama lima hari tercatat di tabel.',
                'tugas' => 'Gunakan fungsi AVERAGE untuk menghitung rata-rata siswa hadir per hari.',
                'header' => ['Hari', 'Siswa hadir'],
                'data' => [['Senin', 30], ['Selasa', 28], ['Rabu', 32], ['Kamis', 30], ['Jumat', 30]],
                'label_target' => 'Rata-rata hadir', 'hasil' => 30,
                'petunjuk' => ['Data ada di B2 sampai B6.', 'AVERAGE untuk rata-rata.', 'Tulis =AVERAGE(B2:B6).'],
                'pembahasan' => '=AVERAGE(B2:B6) = (30+28+32+30+30) dibagi 5 = 30.',
            ],
            [
                'kode' => 'if-rajin', 'kelompok' => 'Latihan IF', 'judul' => 'Siswa Rajin', 'tingkat' => 'Sulit', 'fungsi' => 'IF',
                'cerita' => 'Persentase kehadiran Budi semester ini 92%. Siswa disebut rajin bila kehadirannya 90% atau lebih.',
                'tugas' => 'Gunakan fungsi IF: bila kehadiran 90 atau lebih tampilkan "Rajin", bila kurang tampilkan "Perlu Ditingkatkan".',
                'header' => ['Keterangan', 'Persen hadir'],
                'data' => [['Kehadiran Budi (%)', 92]],
                'label_target' => 'Keterangan', 'hasil' => 'Rajin',
                'petunjuk' => ['Syaratnya B2>=90.', 'IF(syarat, "Rajin", "Perlu Ditingkatkan").', 'Tulis =IF(B2>=90,"Rajin","Perlu Ditingkatkan").'],
                'pembahasan' => '92>=90 benar, jadi =IF(B2>=90,"Rajin","Perlu Ditingkatkan") menghasilkan "Rajin".',
            ],
            [
                'kode' => 'countif-tuntas', 'kelompok' => 'Latihan COUNT', 'judul' => 'Menghitung yang Tuntas', 'tingkat' => 'Sulit', 'fungsi' => 'COUNTIF',
                'cerita' => 'Nilai lima siswa: yang tuntas adalah nilai 75 atau lebih.',
                'tugas' => 'Gunakan fungsi COUNTIF untuk menghitung berapa siswa yang tuntas.',
                'header' => ['Siswa', 'Nilai'],
                'data' => [['Siswa A', 80], ['Siswa B', 65], ['Siswa C', 90], ['Siswa D', 75], ['Siswa E', 60]],
                'label_target' => 'Siswa tuntas', 'hasil' => 3,
                'petunjuk' => ['COUNTIF menghitung sel yang memenuhi syarat.', 'Syarat tuntas ditulis ">=75" di dalam tanda kutip.', 'Tulis =COUNTIF(B2:B6,">=75").'],
                'pembahasan' => '=COUNTIF(B2:B6,">=75") menghitung nilai 80, 90, dan 75: ada 3 siswa tuntas.',
            ],

            [
                'kode' => 'cerita-belanja-alat-tulis', 'kelompok' => 'Soal Cerita', 'judul' => 'Belanja Alat Tulis', 'tingkat' => 'Sedang', 'fungsi' => 'SUM',
                'cerita' => 'Untuk persiapan semester baru, Tono membeli buku, pulpen, dan penggaris di koperasi sekolah.',
                'tugas' => 'Gunakan fungsi SUM untuk menghitung total belanja Tono.',
                'header' => ['Barang', 'Harga (Rp)'],
                'data' => [['Buku tulis', 15000], ['Pulpen', 5000], ['Penggaris', 7000]],
                'label_target' => 'Total belanja', 'hasil' => 27000,
                'petunjuk' => ['Harga ada di B2 sampai B4.', 'SUM menjumlahkan rentang sel.', 'Tulis =SUM(B2:B4).'],
                'pembahasan' => '=SUM(B2:B4) = 15.000+5.000+7.000 = 27.000.',
            ],
            [
                'kode' => 'cerita-sisa-uang-saku', 'kelompok' => 'Soal Cerita', 'judul' => 'Sisa Uang Saku', 'tingkat' => 'Dasar', 'fungsi' => null,
                'cerita' => 'Uang saku Maya hari ini Rp20.000. Ia jajan di kantin sebesar Rp12.000.',
                'tugas' => 'Buat rumus sisa uang saku Maya. Gunakan alamat sel.',
                'header' => ['Keterangan', 'Rupiah'],
                'data' => [['Uang saku', 20000], ['Jajan di kantin', 12000]],
                'label_target' => 'Sisa uang', 'hasil' => 8000,
                'petunjuk' => ['Sisa = uang saku dikurangi jajan.', 'Uang saku di B2, jajan di B3.', 'Tulis =B2-B3.'],
                'pembahasan' => '=B2-B3 = 20.000-12.000 = 8.000.',
            ],
            [
                'kode' => 'cerita-harga-buku', 'kelompok' => 'Soal Cerita', 'judul' => 'Harga Tiga Buku', 'tingkat' => 'Dasar', 'fungsi' => null,
                'cerita' => 'Harga satu buku gambar Rp9.000. Kelas VII K membeli 3 buku untuk pojok baca.',
                'tugas' => 'Buat rumus total harga 3 buku. Gunakan alamat sel harga dan jumlah.',
                'header' => ['Keterangan', 'Nilai'],
                'data' => [['Harga satu buku (Rp)', 9000], ['Jumlah buku', 3]],
                'label_target' => 'Total harga', 'hasil' => 27000,
                'petunjuk' => ['Total = harga satu buku dikali jumlah buku.', 'Tanda kali di spreadsheet adalah *.', 'Tulis =B2*B3.'],
                'pembahasan' => '=B2*B3 = 9.000 x 3 = 27.000.',
            ],
            [
                'kode' => 'sum-tabungan', 'kelompok' => 'Latihan SUM', 'judul' => 'Tabungan Kelas', 'tingkat' => 'Dasar', 'fungsi' => 'SUM',
                'cerita' => 'Tabungan kelas VII K terkumpul selama empat minggu.',
                'tugas' => 'Gunakan fungsi SUM untuk menghitung total tabungan kelas.',
                'header' => ['Minggu', 'Tabungan (Rp)'],
                'data' => [['Minggu 1', 25000], ['Minggu 2', 30000], ['Minggu 3', 20000], ['Minggu 4', 35000]],
                'label_target' => 'Total tabungan', 'hasil' => 110000,
                'petunjuk' => ['Tabungan ada di B2 sampai B5.', 'SUM menjumlahkan rentang sel.', 'Tulis =SUM(B2:B5).'],
                'pembahasan' => '=SUM(B2:B5) = 25.000+30.000+20.000+35.000 = 110.000.',
            ],
        ];
    }


    /**
     * Petunjuk bertahap aturan Wahyu/Ajeng 20 Des 2026, berlaku semua
     * latihan termasuk soal guru: 1 arahkan data tanpa rumus, 2 konsep
     * tanpa rentang soal, 3 bentuk umum contoh rentang berbeda.
     * Tidak pernah bisa disalin persis menjadi jawaban soal ini.
     */
    public static function petunjukBertahap(array $soal): array
    {
        $tabel = self::tabel($soal);
        if ($tabel) {
            $judulData = [];
            $fungsi = [];
            foreach ($tabel['kolom'] as $kolom) {
                if (self::jenisKolom($kolom) === 'data') $judulData[] = $kolom['judul'];
                if (self::jenisKolom($kolom) === 'hitung' && !empty($kolom['fungsi'])) $fungsi[] = strtoupper($kolom['fungsi']);
            }
            $satu = 'Data yang dibutuhkan ada di kolom ' . (implode(', ', $judulData) ?: 'data') . ' pada tabel. Perhatikan baris yang sedang kamu isi.';
            $fungsi = array_values(array_unique($fungsi));
        } else {
            $n = count($soal['data']);
            $satu = $n > 1
                ? 'Data ' . strtolower($soal['header'][1] ?? 'soal') . ' ada di B2 sampai B' . ($n + 1) . '.'
                : 'Data ' . strtolower($soal['header'][1] ?? 'soal') . ' ada di sel B2.';
            $fungsi = !empty($soal['fungsi']) ? [strtoupper($soal['fungsi'])] : [];
        }
        $konsep = [
            'SUM' => 'SUM menjumlahkan rentang sel.',
            'AVERAGE' => 'AVERAGE menghitung rata-rata rentang sel.',
            'MAX' => 'MAX mencari angka paling besar dalam rentang sel.',
            'MIN' => 'MIN mencari angka paling kecil dalam rentang sel.',
            'COUNT' => 'COUNT menghitung berapa sel yang berisi angka.',
            'COUNTIF' => 'COUNTIF menghitung sel yang memenuhi syarat; syarat ditulis di dalam tanda kutip.',
            'IF' => 'IF memeriksa syarat: bila syarat benar tampil pilihan pertama, bila salah tampil pilihan kedua.',
        ];
        $dua = $fungsi
            ? implode(' ', array_map(fn ($f) => $konsep[$f] ?? ($f . ' dipakai sesuai tugas soal.'), $fungsi))
            : 'Rumus memakai alamat sel dan tanda hitung, bukan mengetik hasil akhirnya.';
        $contoh = [
            'SUM' => '=SUM(A1:A3)', 'AVERAGE' => '=AVERAGE(A1:A3)',
            'MAX' => '=MAX(A1:A3)', 'MIN' => '=MIN(A1:A3)',
            'COUNT' => '=COUNT(A1:A3)', 'COUNTIF' => '=COUNTIF(A1:A3,">=60")',
            'IF' => '=IF(A1>=60,"Lulus","Belum")',
        ];
        $bentuk = $fungsi
            ? implode(' atau ', array_map(fn ($f) => $contoh[$f] ?? ('=' . $f . '(A1:A3)'), $fungsi))
            : '=A1+A2';
        $tiga = 'Rumus dimulai tanda =, lalu ' . ($fungsi ? 'nama fungsi, lalu rentang sel dalam kurung' : 'alamat sel, tanda hitung, lalu alamat sel lain')
            . '. Bentuknya seperti ' . $bentuk . ' — susun sendiri alamat sel soal ini.';
        return [$satu, $dua, $tiga];
    }

    /** Daftar kelompok berurutan: slug => judul. */
    public static function kelompok(): array
    {
        $hasil = [];
        foreach (self::bawaan() as $soal) {
            $hasil[self::slugKelompok($soal['kelompok'])] = $soal['kelompok'];
        }
        return $hasil;
    }

    public static function slugKelompok(string $kelompok): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($kelompok)), '-');
    }

    public static function cari(string $kode, ?int $kelasId = null): ?array
    {
        foreach (self::semua($kelasId) as $soal) {
            if ($soal['kode'] === $kode) {
                return $soal;
            }
        }
        return null;
    }

    /** Alamat sel target, mis. B6. */
    public static function selTarget(array $soal): string
    {
        return 'B' . (count($soal['data']) + 2);
    }

    /** Huruf kolom spreadsheet: 0=A, 1=B, ... */
    public static function hurufKolom(int $idx): string
    {
        $h = '';
        $n = $idx + 1;
        while ($n > 0) { $n--; $h = chr(65 + $n % 26) . $h; $n = intdiv($n, 26); }
        return $h;
    }

    /**
     * Tabel fleksibel soal (Wahyu 18 Des 2026): guru menyesuaikan jumlah
     * kolom dan baris, menandai kolom target jawaban siswa (boleh lebih
     * dari satu), fungsi wajib per kolom target, dan rumus contoh per
     * kolom target yang ditulis untuk baris data pertama (baris 2).
     * Bentuk: ['kolom' => [['judul','target','fungsi','rumus'], ...],
     *          'baris' => [[sel, ...], ...]]
     * Soal lama dua kolom satu target tidak punya 'tabel' dan tetap jalan.
     */
    public static function tabel(array $soal): ?array
    {
        $t = $soal['tabel'] ?? null;
        if (!is_array($t) || empty($t['kolom']) || empty($t['baris'])) return null;
        return $t;
    }

    /** Jenis kolom tabel: data (terisi guru), isian (diketik siswa, dicek kunci), hitung (rumus siswa). */
    public static function jenisKolom(array $kolom): string
    {
        $jenis = $kolom['jenis'] ?? null;
        if (in_array($jenis, ['data', 'isian', 'hitung'], true)) return $jenis;
        return !empty($kolom['target']) ? 'hitung' : 'data';
    }

    /**
     * Kolom Isian Siswa yang bebas (tidak dinilai): [indeks kolom => true].
     * Kolom tanpa kunci sama sekali adalah ketikan bebas siswa.
     * Soal lama yang kuncinya terisi sebagian (Wahyu 20 Des 2026:
     * Nama + Ulangan TP 1-3 berkunci sisa validasi lama yang mewajibkan
     * kunci, TP 4-5 kosong) juga bebas semua kolom isiannya — isian itu
     * data siswa sendiri, bukan jawaban, jadi tidak boleh ditandai
     * salah atau dihitung ke total sel dinilai. Hanya isian yang
     * seluruh selnya berkunci yang dinilai.
     */
    public static function kolomIsianBebas(array $t): array
    {
        $berkunci = 0;
        $kosong = 0;
        $perKolom = [];
        foreach ($t['kolom'] as $ki => $kolom) {
            if (self::jenisKolom($kolom) !== 'isian') continue;
            $perKolom[$ki] = ['berkunci' => 0, 'kosong' => 0];
            foreach ($t['baris'] as $baris) {
                $isi = $baris[$ki] ?? null;
                if ($isi === null || $isi === '') { $perKolom[$ki]['kosong']++; $kosong++; }
                else { $perKolom[$ki]['berkunci']++; $berkunci++; }
            }
        }
        $sebagian = $berkunci > 0 && $kosong > 0;
        $bebas = [];
        foreach ($perKolom as $ki => $hitung) {
            if ($sebagian || $hitung['berkunci'] === 0) $bebas[$ki] = true;
        }
        return $bebas;
    }

    /**
     * Lebar kolom px (Wahyu 20 Des 2026): semua kolom termasuk nama
     * bisa manual pilihan guru sempit/sedang/lebar. Otomatis: kolom
     * nama fleksibel mengikuti sisa lebar (null), kolom lain mengikuti
     * panjang judul.
     */
    public static function lebarKolom(array $kolom, int $idx): ?int
    {
        if ($idx === 0 && ($kolom['lebar'] ?? 'otomatis') === 'otomatis') return null;
        return match ($kolom['lebar'] ?? 'otomatis') {
            'sempit' => 84,
            'sedang' => 128,
            'lebar' => 180,
            default => max(104, min(220, mb_strlen(trim((string) ($kolom['judul'] ?? ''))) * 8 + 36)),
        };
    }

    /** Geser alamat sel baris data pertama (baris 2) ke baris lain. */
    public static function geserRumus(string $rumus, int $deltaBaris): string
    {
        if ($deltaBaris === 0) return $rumus;
        return preg_replace_callback('/([A-Za-z]+)2(?![0-9])/', function ($m) use ($deltaBaris) {
            // Nama fungsi tidak diikuti angka, jadi aman; hanya alamat sel baris 2.
            return $m[1] . (2 + $deltaBaris);
        }, $rumus);
    }

    /**
     * Semua sel target soal beserta jawaban benarnya. Untuk soal tabel,
     * jawaban tiap sel dihitung sistem dari rumus contoh kolom target
     * yang digeser per baris; kolom target boleh memakai hasil kolom
     * target sebelumnya. Soal lama: satu sel target di bawah data.
     */
    public static function selTargetSemua(array $soal): array
    {
        $t = self::tabel($soal);
        if (!$t) {
            return [[
                'sel' => self::selTarget($soal), 'kolom' => 1, 'baris' => count($soal['data']),
                'judul_kolom' => $soal['label_target'], 'fungsi' => $soal['fungsi'] ?? null,
                'jawaban' => $soal['hasil'],
            ]];
        }
        $peta = self::petaDataTabel($t);
        $isianBebas = self::kolomIsianBebas($t);
        $hasil = [];
        foreach ($t['kolom'] as $ki => $kolom) {
            $jenis = self::jenisKolom($kolom);
            if ($jenis === 'data') continue;
            // Isian bebas bukan sel target: tidak dinilai, tidak masuk
            // total sel, tidak bertanda silang.
            if ($jenis === 'isian' && isset($isianBebas[$ki])) continue;
            foreach ($t['baris'] as $bi => $baris) {
                $sel = self::hurufKolom($ki) . ($bi + 2);
                $jawaban = $jenis === 'isian'
                    ? ($baris[$ki] ?? null)
                    : LatihanSheetRumus::nilai(
                        self::geserRumus((string) ($kolom['rumus'] ?? ''), $bi), $peta);
                $hasil[] = [
                    'sel' => $sel, 'kolom' => $ki, 'baris' => $bi, 'jenis' => $jenis,
                    'judul_kolom' => $kolom['judul'],
                    'fungsi' => $jenis === 'hitung' ? ($kolom['fungsi'] ?? null) : null,
                    'rumus' => $jenis === 'hitung'
                        ? self::geserRumus((string) ($kolom['rumus'] ?? ''), $bi) : null,
                    'jawaban' => $jawaban,
                ];
                if ($jawaban !== null) $peta[$sel] = $jawaban;
            }
        }
        return $hasil;
    }

    /**
     * Rentang mendatar satu fungsi: [kolomAwalIdx, baris, kolomAkhirIdx]
     * atau null. Contoh =SUM(B2:F2) -> [1, 2, 5].
     */
    public static function rentangMendatar(string $rumus, ?string $fungsi): ?array
    {
        if (!$fungsi) return null;
        $pola = '/^=\s*' . preg_quote(strtoupper($fungsi), '/')
            . '\s*\(\s*\$?([A-Z]+)\$?(\d+)\s*:\s*\$?([A-Z]+)\$?(\d+)\s*\)$/';
        if (!preg_match($pola, strtoupper(trim($rumus)), $m) || $m[2] !== $m[4]) return null;
        $idx = fn (string $h) => array_reduce(str_split($h),
            fn ($n, $c) => $n * 26 + (ord($c) - 64), 0) - 1;
        return [$idx($m[1]), (int) $m[2], $idx($m[3])];
    }

    /**
     * Kasus Wahyu 20 Des 2026: kunci guru =SUM(B2:E2) padahal kolom
     * ulangan isian bebas B sampai F, siswa menulis =SUM(B2:F2) hasil
     * benar tetapi ditandai salah karena dibandingkan ke kunci sempit.
     * Rumus siswa diterima bila fungsi sama, awal rentang sama, dan
     * rentangnya diperpanjang sampai kolom isian bebas terakhir
     * sebelum kolom Perhitungan ini.
     */
    public static function rumusMencakupIsianBebas(array $tabel, array $target, string $rumusSiswa): bool
    {
        $fungsi = $target['fungsi'] ?? null;
        $siswa = self::rentangMendatar($rumusSiswa, $fungsi);
        $kunci = self::rentangMendatar((string) ($target['rumus'] ?? ''), $fungsi);
        if (!$siswa || !$kunci) return false;
        $baris = (int) $target['baris'] + 2;
        if ($siswa[1] !== $baris || $kunci[1] !== $baris
            || $siswa[0] !== $kunci[0] || $siswa[2] <= $kunci[2]
            || $siswa[2] >= (int) $target['kolom']) return false;
        $isianBebas = self::kolomIsianBebas($tabel);
        $terakhirBebas = null;
        foreach ($tabel['kolom'] as $ki => $kolom) {
            if ($ki >= (int) $target['kolom']) break;
            if (isset($isianBebas[$ki])) $terakhirBebas = $ki;
        }
        if ($terakhirBebas === null || $siswa[2] !== $terakhirBebas) return false;
        for ($ki = $kunci[2] + 1; $ki <= $siswa[2]; $ki++) {
            if (!isset($isianBebas[$ki])) return false;
        }
        return true;
    }

    /** Peta sel data tabel (bukan target): ['B2' => 75, ...] */
    public static function petaDataTabel(array $t): array
    {
        // Kunci sisa di kolom isian bebas tidak masuk peta: nilai yang
        // dipakai menghitung Perhitungan adalah ketikan siswa sendiri.
        $isianBebas = self::kolomIsianBebas($t);
        $peta = [];
        foreach ($t['baris'] as $bi => $baris) {
            foreach ($t['kolom'] as $ki => $kolom) {
                if (self::jenisKolom($kolom) === 'hitung') continue;
                if (isset($isianBebas[$ki])) continue;
                $nilai = $baris[$ki] ?? null;
                if ($nilai !== null && $nilai !== '') {
                    $peta[self::hurufKolom($ki) . ($bi + 2)] = $nilai;
                }
            }
        }
        return $peta;
    }

    /** Peta sel data saja untuk halaman siswa; kunci isian tidak ikut terkirim. */
    public static function petaDataSaja(array $t): array
    {
        $peta = [];
        foreach ($t['baris'] as $bi => $baris) {
            foreach ($t['kolom'] as $ki => $kolom) {
                if (self::jenisKolom($kolom) !== 'data') continue;
                $nilai = $baris[$ki] ?? null;
                if ($nilai !== null && $nilai !== '') $peta[self::hurufKolom($ki) . ($bi + 2)] = $nilai;
            }
        }
        return $peta;
    }

    /** Peta sel data: ['B2' => 8000, ...]; soal tabel termasuk jawaban target terhitung. */
    public static function petaSel(array $soal): array
    {
        $t = self::tabel($soal);
        if ($t) {
            $peta = self::petaDataTabel($t);
            foreach (self::selTargetSemua($soal) as $target) {
                if ($target['jawaban'] !== null) $peta[$target['sel']] = $target['jawaban'];
            }
            return $peta;
        }
        $peta = [];
        foreach ($soal['data'] as $i => $baris) {
            $peta['B' . ($i + 2)] = $baris[1];
        }
        return $peta;
    }
}
