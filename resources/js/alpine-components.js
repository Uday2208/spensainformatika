// Komponen Alpine terdaftar untuk build CSP (@alpinejs/csp).
// Build CSP hanya menerima ekspresi path titik (nama properti/method),
// jadi semua state, method, dan getter didaftarkan di sini lewat
// Alpine.data; Blade hanya menyebut nama komponen/method/properti.
// Data awal dari server dibaca dari atribut data-* pada elemen x-data.

function bacaJson(el, nama, bawaan) {
    try {
        const mentah = el.dataset[nama];
        return mentah ? JSON.parse(mentah) : bawaan;
    } catch (e) {
        return bawaan;
    }
}

document.addEventListener('alpine:init', () => {
    // Layout aplikasi: sidebar HP + modal foto profil.
    Alpine.data('layoutApp', () => ({
        sidebarOpen: false,
        avatarModalOpen: false,
        get kelasSidebar() {
            return this.sidebarOpen ? 'translate-x-0' : '-translate-x-full';
        },
        bukaSidebar() { this.sidebarOpen = true; },
        tutupSidebar() { this.sidebarOpen = false; },
        tutupAvatar() { this.avatarModalOpen = false; },
    }));

    // Dropdown menu sidebar (Tugas/Kelas Saya/Laporan).
    Alpine.data('menuDropdown', () => ({
        open: false,
        init() { this.open = this.$el.dataset.open === '1'; },
        get kelasPanah() { return this.open ? 'rotate-180' : ''; },
        toggle() { this.open = !this.open; },
    }));

    // Menu akun kanan atas; tombol foto membuka modal milik layoutApp.
    Alpine.data('userMenu', () => ({
        userMenuOpen: false,
        toggleUserMenu() { this.userMenuOpen = !this.userMenuOpen; },
        tutupUserMenu() { this.userMenuOpen = false; },
        bukaAvatarDariMenu() {
            this.avatarModalOpen = true;
            this.userMenuOpen = false;
        },
    }));

    // Navigasi publik (beranda/blog).
    Alpine.data('navPublic', () => ({
        open: false,
        get tertutup() { return !this.open; },
        toggle() { this.open = !this.open; },
    }));

    // Modal edit artikel admin; data baris lewat data-artikel (JSON).
    Alpine.data('editArtikel', () => ({
        editModalOpen: false,
        editId: null,
        editJudul: '',
        editKonten: '',
        editActionUrl: '',
        bukaEdit(e) {
            const d = bacaJson(e.currentTarget, 'artikel', {});
            this.editId = d.id ?? null;
            this.editJudul = d.judul ?? '';
            this.editKonten = d.konten ?? '';
            this.editActionUrl = d.url ?? '';
            this.editModalOpen = true;
        },
        tutupEdit() { this.editModalOpen = false; },
    }));

    // Pratinjau logo di pengaturan admin.
    Alpine.data('logoForm', () => ({
        logoPreview: '',
        init() { this.logoPreview = this.$el.dataset.logo || ''; },
        get tanpaLogo() { return !this.logoPreview; },
        handleLogoPreview(e) {
            const file = e.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (event) => { this.logoPreview = event.target.result; };
            reader.readAsDataURL(file);
        },
    }));

    // Carousel gambar artikel publik.
    Alpine.data('sliderArtikel', () => ({
        activeSlide: 0,
        slides: 0,
        init() { this.slides = Number(this.$el.dataset.slides || 0); },
        sebelumnya() {
            this.activeSlide = this.activeSlide === 0 ? this.slides - 1 : this.activeSlide - 1;
        },
        berikutnya() {
            this.activeSlide = this.activeSlide === this.slides - 1 ? 0 : this.activeSlide + 1;
        },
        pilihSlide(e) { this.activeSlide = Number(e.currentTarget.dataset.index); },
    }));
    Alpine.data('slideItem', () => ({
        index: 0,
        init() { this.index = Number(this.$el.dataset.index); },
        get tampil() { return this.activeSlide === this.index; },
        get kelasDot() {
            return this.activeSlide === this.index ? 'bg-white w-6' : 'bg-white/50 w-2.5';
        },
    }));

    // Data guru admin: modal tambah/edit/penugasan kelas.
    Alpine.data('dataGuru', () => ({
        addModal: false,
        editModal: false,
        editGuru: { id: '', name: '', username: '' },
        assignModal: false,
        assignGuru: { id: '', name: '', kelas_ids: [] },
        baseAssign: '',
        baseEdit: '',
        init() {
            this.baseAssign = this.$el.dataset.baseAssign || '';
            this.baseEdit = this.$el.dataset.baseEdit || '';
        },
        get actionAssign() { return this.baseAssign + '/' + this.assignGuru.id + '/pengampu'; },
        get actionEdit() { return this.baseEdit + '/' + this.editGuru.id; },
        bukaTambah() { this.addModal = true; },
        tutupTambah() { this.addModal = false; },
        bukaAssign(e) {
            this.assignGuru = bacaJson(e.currentTarget, 'guru', { id: '', name: '', kelas_ids: [] });
            this.assignModal = true;
        },
        tutupAssign() { this.assignModal = false; },
        bukaEditGuru(e) {
            this.editGuru = bacaJson(e.currentTarget, 'guru', { id: '', name: '', username: '' });
            this.editModal = true;
        },
        tutupEditGuru() { this.editModal = false; },
    }));
    Alpine.data('kelasCheckbox', () => ({
        kelasId: 0,
        init() { this.kelasId = Number(this.$el.dataset.kelasId); },
        get tercentang() {
            return Array.isArray(this.assignGuru?.kelas_ids)
                && this.assignGuru.kelas_ids.map(Number).includes(this.kelasId);
        },
    }));

    // Data siswa admin: modal tambah/edit/import.
    Alpine.data('dataSiswa', () => ({
        editModalOpen: false,
        editData: { id: '', nisn: '', name: '', kelas_id: '', jenis_kelamin: '', tempat_lahir: '', tanggal_lahir: '' },
        createModalOpen: false,
        importModalOpen: false,
        baseEdit: '',
        init() { this.baseEdit = this.$el.dataset.baseEdit || ''; },
        get actionEdit() { return this.baseEdit + '/' + this.editData.id; },
        bukaCreate() { this.createModalOpen = true; },
        tutupCreate() { this.createModalOpen = false; },
        bukaImport() { this.importModalOpen = true; },
        tutupImport() { this.importModalOpen = false; },
        bukaEditSiswa(e) {
            this.editData = bacaJson(e.currentTarget, 'siswa', this.editData);
            this.editModalOpen = true;
        },
        tutupEditSiswa() { this.editModalOpen = false; },
    }));

    // Jurnal mengajar di halaman absensi guru.
    Alpine.data('jurnalAbsensi', () => ({
        openJurnal: false,
        openBankModal: false,
        templateFound: false,
        templateData: null,
        loadingTemplate: false,
        copySuccess: false,
        urlTemplate: '',
        kelasId: '',
        init() {
            this.openJurnal = this.$el.dataset.open === '1';
            this.urlTemplate = this.$el.dataset.urlTemplate || '';
            this.kelasId = this.$el.dataset.kelasId || '';
            const input = document.getElementById('input_jurnal_pertemuan');
            this.checkTemplate(input ? input.value : '1');
        },
        get kelasPanah() { return this.openJurnal ? 'rotate-180' : ''; },
        get templateTampil() { return this.templateFound && !!this.templateData; },
        get teksPertemuan() {
            return 'Pertemuan ' + (this.templateData ? this.templateData.pertemuan || '' : '');
        },
        get teksKelasAsal() { return this.templateData ? this.templateData.kelas_asal : ''; },
        get teksTanggalAsal() {
            return this.templateData ? '(' + this.templateData.tanggal_asal + ')' : '';
        },
        get teksMateriTemplate() { return this.templateData ? this.templateData.materi : ''; },
        toggleJurnal() { this.openJurnal = !this.openJurnal; },
        bukaBank() { this.openBankModal = true; },
        tutupBank() { this.openBankModal = false; },
        checkTemplateDariInput(e) { this.checkTemplate(e.target.value); },
        checkTemplate(p) {
            if (!p || String(p).trim() === '') {
                this.templateFound = false;
                this.templateData = null;
                return;
            }
            this.loadingTemplate = true;
            fetch(this.urlTemplate + '?pertemuan=' + encodeURIComponent(p)
                + '&exclude_kelas_id=' + encodeURIComponent(this.kelasId))
                .then(res => res.json())
                .then(data => {
                    this.loadingTemplate = false;
                    if (data.found) {
                        this.templateFound = true;
                        this.templateData = data;
                    } else {
                        this.templateFound = false;
                        this.templateData = null;
                    }
                })
                .catch(() => {
                    this.loadingTemplate = false;
                    this.templateFound = false;
                });
        },
        applyTemplateBank(e) {
            this.terapkanTemplate(bacaJson(e.currentTarget, 'jurnal', null));
        },
        applyTemplate() { this.terapkanTemplate(this.templateData); },
        terapkanTemplate(data) {
            if (!data) return;
            const isi = (id, nilai) => {
                const el = document.getElementById(id);
                if (el) el.value = nilai || '';
            };
            isi('input_jurnal_materi', data.materi);
            isi('input_jurnal_tujuan', data.tujuan_pembelajaran);
            isi('input_jurnal_kegiatan', data.kegiatan);
            isi('input_jurnal_tindak_lanjut', data.tindak_lanjut);
            if (data.pertemuan) isi('input_jurnal_pertemuan', data.pertemuan);
            this.copySuccess = true;
            setTimeout(() => { this.copySuccess = false; }, 4000);
            this.openBankModal = false;
        },
    }));

    // Halaman nilai guru: tab, bobot, modal edit/KKM.
    Alpine.data('nilaiGuru', () => ({
        tab: 'input',
        pHarian: 20,
        pTugas: 20,
        pQuiz: 20,
        pProyek: 20,
        pUlangan: 20,
        useHarian: true,
        useTugas: true,
        useQuiz: true,
        useProyek: true,
        editModalOpen: false,
        kkmModalOpen: false,
        editData: { id: '', siswa_id: '', siswa_nama: '', bab: '', harian: 80, tugas: 0, quiz: 0, proyek: 0, ulangan: 0 },
        sertakanUlangan: false,
        rataUjian: {},
        isSaving: false,
        baseEdit: '',
        init() { this.baseEdit = this.$el.dataset.baseEdit || ''; },
        totalBobotAktif() {
            return (this.useHarian ? (parseFloat(this.pHarian) || 0) : 0)
                + (this.useTugas ? (parseFloat(this.pTugas) || 0) : 0)
                + (this.useQuiz ? (parseFloat(this.pQuiz) || 0) : 0)
                + (this.useProyek ? (parseFloat(this.pProyek) || 0) : 0)
                + (this.sertakanUlangan ? (parseFloat(this.pUlangan) || 0) : 0);
        },
        hitungNilai(harian, tugas, quiz, proyek, ulangan) {
            const tot = this.totalBobotAktif();
            if (tot <= 0) return '0.0';
            const skor = (this.useHarian ? (parseFloat(harian || 0) * (parseFloat(this.pHarian) || 0)) : 0)
                + (this.useTugas ? (parseFloat(tugas || 0) * (parseFloat(this.pTugas) || 0)) : 0)
                + (this.useQuiz ? (parseFloat(quiz || 0) * (parseFloat(this.pQuiz) || 0)) : 0)
                + (this.useProyek ? (parseFloat(proyek || 0) * (parseFloat(this.pProyek) || 0)) : 0)
                + (this.sertakanUlangan ? (parseFloat(ulangan || 0) * (parseFloat(this.pUlangan) || 0)) : 0);
            return (skor / tot).toFixed(1);
        },
        get tabInput() { return this.tab === 'input'; },
        get tabRiwayat() { return this.tab === 'riwayat'; },
        get tabRekap() { return this.tab === 'rekap'; },
        kelasTab(nama) {
            return this.tab === nama
                ? 'bg-white border-t-2 border-l border-r border-blue-600 text-blue-700 font-bold shadow-sm'
                : 'bg-slate-50 text-slate-600 hover:bg-slate-100 border-transparent';
        },
        get kelasTabInput() { return this.kelasTab('input'); },
        get kelasTabRiwayat() { return this.kelasTab('riwayat'); },
        get kelasTabRekap() { return this.kelasTab('rekap'); },
        pilihTab(e) { this.tab = e.currentTarget.dataset.tab; },
        bukaKkm() { this.kkmModalOpen = true; },
        tutupKkm() { this.kkmModalOpen = false; },
        mulaiSimpan() { this.isSaving = true; },
        get tidakUseHarian() { return !this.useHarian; },
        get tidakUseTugas() { return !this.useTugas; },
        get tidakUseQuiz() { return !this.useQuiz; },
        get tidakUseProyek() { return !this.useProyek; },
        ubahUseHarian() {
            if (!this.useHarian) { this.pHarian = 0; }
            else if (this.pHarian <= 0) { this.pHarian = 20; }
        },
        ubahUseTugas() {
            if (!this.useTugas) {
                this.pTugas = 0;
                document.querySelectorAll('.input-tugas').forEach(el => { el.value = 0; });
            } else if (this.pTugas <= 0) { this.pTugas = 20; }
        },
        ubahUseQuiz() {
            if (!this.useQuiz) {
                this.pQuiz = 0;
                document.querySelectorAll('.input-quiz').forEach(el => { el.value = 0; });
            } else if (this.pQuiz <= 0) { this.pQuiz = 20; }
        },
        ubahUseProyek() {
            if (!this.useProyek) {
                this.pProyek = 0;
                document.querySelectorAll('.input-proyek').forEach(el => { el.value = 0; });
            } else if (this.pProyek <= 0) { this.pProyek = 20; }
        },
        ubahSertakanUlangan() {
            if (this.sertakanUlangan) {
                if (this.pUlangan <= 0) { this.pUlangan = 20; }
                if (typeof window.fetchRataUjian === 'function') window.fetchRataUjian();
            } else {
                this.pUlangan = 0;
            }
        },
        tarikNilai() {
            this.sertakanUlangan = true;
            if (this.pUlangan <= 0) { this.pUlangan = 20; }
            if (typeof window.fetchRataUjian === 'function') window.fetchRataUjian(true);
        },
        get kelasInfoBobot() {
            return this.totalBobotAktif() > 0
                ? 'bg-blue-50/70 border-blue-200 text-blue-900'
                : 'bg-red-50 border-red-200 text-red-600 font-bold';
        },
        get totalBobotTeks() { return this.totalBobotAktif() + '%'; },
        get bobotKosong() { return this.totalBobotAktif() <= 0; },
        get kelasTombolSimpan() {
            return this.totalBobotAktif() <= 0
                ? 'bg-slate-300 border-slate-300 text-slate-500 cursor-not-allowed'
                : 'bg-blue-600 hover:bg-blue-700 text-white font-black shadow-md cursor-pointer';
        },
        get tidakMenyimpan() { return !this.isSaving; },
        get teksSimpan() { return this.isSaving ? 'Menyimpan...' : ' Simpan Nilai Akhir'; },
        bukaEditNilai(e) {
            this.editData = bacaJson(e.currentTarget, 'nilai', this.editData);
            this.editModalOpen = true;
            if (typeof window.fetchRataUjianForEdit === 'function') {
                window.fetchRataUjianForEdit(this.editData.bab);
            }
        },
        tutupEditNilai() { this.editModalOpen = false; },
        get actionEdit() { return this.baseEdit + '/' + this.editData.id; },
        get namaEditSiswa() { return this.editData.siswa_nama || 'Siswa'; },
        get nilaiEditAkhir() {
            return this.hitungNilai(this.editData.harian, this.editData.tugas,
                this.editData.quiz, this.editData.proyek, this.editData.ulangan);
        },
    }));

    // Baris siswa pada tabel input nilai; bobot dari komponen induk.
    Alpine.data('barisNilai', () => ({
        harian: 80,
        tugas: 0,
        quiz: 0,
        proyek: 0,
        ulangan: 0,
        kkm: 0,
        init() {
            this.harian = parseFloat(this.$el.dataset.harian ?? 80);
            this.kkm = parseFloat(this.$el.dataset.kkm ?? 0);
        },
        get ulanganTeks() { return parseFloat(this.ulangan).toFixed(1); },
        get kelasUlangan() {
            return this.ulangan > 0
                ? 'bg-green-100 border border-green-400 text-green-900'
                : 'bg-slate-100 border border-slate-300 text-slate-500';
        },
        get nilaiAkhir() {
            return this.hitungNilai(this.harian, this.tugas, this.quiz, this.proyek, this.ulangan);
        },
        get kelasBarisAkhir() {
            return parseFloat(this.nilaiAkhir) < this.kkm ? 'bg-red-50/50' : 'bg-blue-50/50';
        },
        get kelasTeksAkhir() {
            return parseFloat(this.nilaiAkhir) < this.kkm ? 'text-red-600' : 'text-blue-700';
        },
    }));

    // Cek ukuran lampiran tugas (maks 4 MB).
    Alpine.data('cekUkuranFile', () => ({
        checkFileSize(e) {
            const file = e.target.files[0];
            if (file && file.size > 4 * 1024 * 1024) {
                alert('Ukuran berkas terlalu besar (' + (file.size / (1024 * 1024)).toFixed(1) + ' MB).\n\nBatas maksimal unggah langsung adalah 4 MB.\nUntuk berkas berukuran lebih besar, silakan gunakan kolom Tautan Referensi Eksternal (Google Drive).');
                e.target.value = '';
            }
        },
    }));

    // Form tugas individu: pilih siswa lintas kelas.
    Alpine.data('tugasIndividu', () => ({
        allSiswas: [],
        activeFilterKelasId: '',
        selectedSiswas: [],
        init() {
            const el = document.getElementById('tugas-individu-config');
            try { this.allSiswas = el ? JSON.parse(el.textContent) : []; }
            catch (e) { this.allSiswas = []; }
        },
        get currentFilteredSiswas() {
            if (!this.activeFilterKelasId) return [];
            return this.allSiswas.filter(s => s.kelas_id == this.activeFilterKelasId);
        },
        get belumPilihKelas() { return !this.activeFilterKelasId; },
        get filterKosong() { return this.currentFilteredSiswas.length === 0; },
        get adaTerpilih() { return this.selectedSiswas.length > 0; },
        get belumAdaTerpilih() { return this.selectedSiswas.length === 0; },
        get kelasTombolKirim() {
            return this.selectedSiswas.length === 0
                ? 'opacity-50 cursor-not-allowed' : 'hover:bg-blue-700';
        },
        get siswaTerpilih() {
            return !!this.siswa && this.selectedSiswas.some(s => s.id === this.siswa.id);
        },
        get labelNisnSiswa() {
            return this.siswa && this.siswa.nisn ? 'NISN: ' + this.siswa.nisn : '';
        },
        get labelKelasTerpilih() { return this.s ? '(' + this.s.nama_kelas + ')' : ''; },
        isSiswaSelected(id) {
            return this.selectedSiswas.some(s => s.id === id);
        },
        toggleSiswa() {
            const siswa = this.siswa;
            if (!siswa) return;
            const index = this.selectedSiswas.findIndex(s => s.id === siswa.id);
            if (index > -1) {
                this.selectedSiswas.splice(index, 1);
            } else {
                this.selectedSiswas.push({
                    id: siswa.id, name: siswa.name,
                    nama_kelas: siswa.nama_kelas, nisn: siswa.nisn,
                });
            }
        },
        removeSelectedSiswa() {
            if (!this.s) return;
            const id = this.s.id;
            this.selectedSiswas = this.selectedSiswas.filter(s => s.id !== id);
        },
        kosongkanTerpilih() { this.selectedSiswas = []; },
        selectAllInCurrentFilter() {
            if (!this.activeFilterKelasId) return;
            this.currentFilteredSiswas.forEach(siswa => {
                if (!this.isSiswaSelected(siswa.id)) {
                    this.selectedSiswas.push({
                        id: siswa.id, name: siswa.name,
                        nama_kelas: siswa.nama_kelas, nisn: siswa.nisn,
                    });
                }
            });
        },
        deselectAllInCurrentFilter() {
            if (!this.activeFilterKelasId) return;
            const currentIds = this.currentFilteredSiswas.map(s => s.id);
            this.selectedSiswas = this.selectedSiswas.filter(s => !currentIds.includes(s.id));
        },
    }));

    // Form tugas kelas: pilih target kelas.
    Alpine.data('tugasKelas', () => ({
        allKelasIds: [],
        selectedKelas: [],
        init() { this.allKelasIds = bacaJson(this.$el, 'kelasIds', []); },
        toggleAll() {
            if (this.selectedKelas.length === this.allKelasIds.length) {
                this.selectedKelas = [];
            } else {
                this.selectedKelas = [...this.allKelasIds];
            }
        },
        get teksPilihSemua() {
            return this.selectedKelas.length === this.allKelasIds.length
                ? 'Batal Pilih Semua' : 'Pilih Semua Kelas';
        },
        get belumAdaKelas() { return this.selectedKelas.length === 0; },
        get kelasTombolKirim() {
            return this.selectedKelas.length === 0
                ? 'opacity-50 cursor-not-allowed' : 'hover:bg-blue-700';
        },
    }));

    // Detail & setting ujian guru: modal setting/tambah/edit soal.
    Alpine.data('ujianShow', () => ({
        settingModal: false,
        addSoalModal: false,
        editSoalModal: false,
        tokenOption: 'keep',
        soalTipe: 'pg',
        soalModeEssay: 'otomatis',
        editSoalData: { id: '', tipe: 'pg', mode_essay: 'otomatis', poin_wajib: '', poin_pendukung: '', pertanyaan: '', opsi_a: '', opsi_b: '', opsi_c: '', opsi_d: '', jawaban_benar: 'a', bobot: 5 },
        baseSoal: '',
        init() { this.baseSoal = this.$el.dataset.baseSoal || ''; },
        bukaSetting() { this.settingModal = true; },
        tutupSetting() { this.settingModal = false; },
        bukaTambahSoal() { this.addSoalModal = true; },
        tutupTambahSoal() { this.addSoalModal = false; },
        bukaEditSoal(e) {
            this.editSoalData = bacaJson(e.currentTarget, 'soal', this.editSoalData);
            this.editSoalModal = true;
        },
        tutupEditSoal() { this.editSoalModal = false; },
        get tokenCustom() { return this.tokenOption === 'custom'; },
        get soalEssay() { return this.soalTipe === 'essay'; },
        get soalPg() { return this.soalTipe === 'pg'; },
        get modeOtomatis() { return this.soalModeEssay === 'otomatis'; },
        get wajibPoinOtomatis() {
            return this.soalTipe === 'essay' && this.soalModeEssay === 'otomatis';
        },
        get editEssay() { return this.editSoalData.tipe === 'essay'; },
        get editPg() { return this.editSoalData.tipe === 'pg'; },
        get editModeOtomatis() { return this.editSoalData.mode_essay === 'otomatis'; },
        get editWajibPoinOtomatis() {
            return this.editSoalData.tipe === 'essay'
                && this.editSoalData.mode_essay === 'otomatis';
        },
        get actionEditSoal() { return this.baseSoal + '/' + this.editSoalData.id; },
    }));

    // Tab monitoring ujian.
    Alpine.data('tabMonitoring', () => ({
        activeTab: 'peserta',
        pilihTab(e) { this.activeTab = e.currentTarget.dataset.tab; },
        get tabPeserta() { return this.activeTab === 'peserta'; },
        get tabLogs() { return this.activeTab === 'logs'; },
        kelasTab(nama) {
            return this.activeTab === nama
                ? 'border-b-2 border-blue-600 text-blue-700 font-bold'
                : 'text-slate-600 hover:text-slate-900';
        },
        get kelasTabPeserta() { return this.kelasTab('peserta'); },
        get kelasTabLogs() { return this.kelasTab('logs'); },
    }));

    // Pencarian nama siswa seketika (hasil ujian & koreksi).
    Alpine.data('pencarianSiswa', () => ({ searchQuery: '' }));
    Alpine.data('barisCari', () => ({
        nama: '',
        init() { this.nama = this.$el.dataset.nama || ''; },
        get cocok() {
            return !this.searchQuery
                || this.nama.includes(String(this.searchQuery).toLowerCase());
        },
    }));

    // Form nilai hasil siswa (hitung otomatis berbobot).
    Alpine.data('nilaiHasilSiswa', () => ({
        nilaiPg: 0,
        nilaiEssay: 0,
        nilaiAkhir: 0,
        bobotPg: 0,
        bobotEssay: 0,
        totalBobot: 0,
        init() {
            const d = bacaJson(this.$el, 'nilai', {});
            this.nilaiPg = d.nilaiPg ?? 0;
            this.nilaiEssay = d.nilaiEssay ?? 0;
            this.nilaiAkhir = d.nilaiAkhir ?? 0;
            this.bobotPg = d.bobotPg ?? 0;
            this.bobotEssay = d.bobotEssay ?? 0;
            this.totalBobot = d.totalBobot ?? 0;
        },
        get nilaiAkhirTeks() { return Number(this.nilaiAkhir || 0).toFixed(1); },
        hitungOtomatis() {
            const nPg = parseFloat(this.nilaiPg) || 0;
            const nEssay = parseFloat(this.nilaiEssay) || 0;
            if (this.totalBobot > 0 && this.bobotEssay > 0) {
                const calc = ((nPg * this.bobotPg) + (nEssay * this.bobotEssay)) / this.totalBobot;
                this.nilaiAkhir = Math.min(100, Math.max(0, parseFloat(calc.toFixed(1))));
            } else {
                this.nilaiAkhir = nPg;
            }
        },
    }));

    // Koreksi AI essay (detail siswa & lembar koreksi kelas).
    function buatAiKoreksi(varian) {
        return () => ({
            jawabanId: null,
            siswaId: null,
            ai: null,
            loading: false,
            accepting: false,
            errorMsg: '',
            init() {
                const d = bacaJson(this.$el, 'config', {});
                this.jawabanId = d.jawabanId ?? null;
                this.siswaId = d.siswaId ?? null;
                this.ai = d.ai ?? null;
            },
            csrf() {
                return document.querySelector('meta[name="csrf-token"]')?.content || '';
            },
            get tidakLoading() { return !this.loading; },
            get tidakAccepting() { return !this.accepting; },
            get kelasTombolAi() {
                if (this.loading) {
                    return 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed';
                }
                if (this.ai && this.ai.status !== 'failed') {
                    return varian === 'detail'
                        ? 'bg-indigo-100 hover:bg-indigo-200 text-indigo-800 border-indigo-300'
                        : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border-indigo-200';
                }
                return 'sp-solid-blue hover:from-blue-700 hover:to-indigo-700 text-white border-transparent';
            },
            get teksTombolAi() {
                return this.ai && this.ai.status !== 'failed'
                    ? ' Koreksi Ulang AI' : ' Koreksi dengan AI';
            },
            get aiTampil() { return !!this.ai && this.ai.status !== 'failed'; },
            get teksModel() { return 'Model: ' + (this.ai ? this.ai.model : ''); },
            get teksConfidence() {
                return (this.ai ? this.ai.confidence_percent : 0) + '%';
            },
            get aiDisetujui() { return !!this.ai && this.ai.status === 'approved'; },
            get aiBelumDisetujui() { return !!this.ai && this.ai.status !== 'approved'; },
            get teksSkorAi() { return (this.ai ? this.ai.score : 0) + ' / 20'; },
            get teksSkorPersen() {
                return (this.ai ? this.ai.score_percentage : 0) + ' / 100';
            },
            get teksAlasan() { return this.ai ? this.ai.reason : ''; },
            get teksFeedback() { return this.ai ? this.ai.feedback : ''; },
            get daftarKelebihan() { return this.ai ? (this.ai.strengths || []) : []; },
            get daftarKekurangan() { return this.ai ? (this.ai.weaknesses || []) : []; },
            get aiAdaKelebihan() { return this.daftarKelebihan.length > 0; },
            get aiAdaKekurangan() { return this.daftarKekurangan.length > 0; },
            get aiAdaKelebihanKekurangan() {
                return this.aiAdaKelebihan || this.aiAdaKekurangan;
            },
            get aiAdaFeedback() { return !!this.ai && !!this.ai.feedback; },
            tutupError() { this.errorMsg = ''; },
            async runAiGrading() {
                if (this.loading) return;
                this.loading = true;
                this.errorMsg = '';
                try {
                    const res = await fetch('/app/ujian/jawaban/' + this.jawabanId + '/koreksi-ai', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf(),
                        },
                    });
                    const json = await res.json();
                    if (res.ok && json.status === 'success') {
                        this.ai = json.data;
                    } else {
                        this.errorMsg = json.message || 'Koreksi AI gagal diproses.';
                    }
                } catch (err) {
                    this.errorMsg = 'Gagal menghubungi server. Silakan periksa koneksi atau coba beberapa saat lagi.';
                } finally {
                    this.loading = false;
                }
            },
            async acceptAiScore() {
                if (!this.ai || !this.ai.id || this.accepting) return;
                this.accepting = true;
                this.errorMsg = '';
                try {
                    const res = await fetch('/app/ujian/koreksi-ai/' + this.ai.id + '/accept', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrf(),
                        },
                    });
                    const json = await res.json();
                    if (res.ok && json.status === 'success') {
                        this.ai.status = 'approved';
                        if (varian === 'detail') {
                            const inputEl = document.querySelector('input[name="nilai_essay"]');
                            if (inputEl) {
                                inputEl.value = json.data.accepted_score;
                                inputEl.dispatchEvent(new Event('input'));
                            }
                            setTimeout(() => { if (window.spensaMuatUlang) window.spensaMuatUlang(); else window.location.reload(); }, 800);
                        } else {
                            const inputEl = document.querySelector(
                                'input[name="nilai_essay[' + this.siswaId + ']"]');
                            if (inputEl) {
                                inputEl.value = json.data.accepted_score;
                                inputEl.classList.add('bg-emerald-50', 'text-emerald-800');
                                setTimeout(() => {
                                    inputEl.classList.remove('bg-emerald-50', 'text-emerald-800');
                                }, 1500);
                            }
                        }
                    } else {
                        this.errorMsg = json.message || 'Gagal menerima skor AI.';
                    }
                } catch (err) {
                    this.errorMsg = 'Terjadi kesalahan jaringan saat menerima skor AI.';
                } finally {
                    this.accepting = false;
                }
            },
        });
    }
    Alpine.data('aiKoreksiDetailItem', buatAiKoreksi('detail'));
    Alpine.data('aiKoreksiItem', buatAiKoreksi('kelas'));
});
