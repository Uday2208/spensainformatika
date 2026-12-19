// State pengerjaan ujian siswa. Dipindah dari Blade kerjakan.blade.php
// (anti-slop tahap 11); data server lewat #ujian-config (JSON, tahap 22).
function ujianConfig() {
    var el = document.getElementById('ujian-config');
    try { return el ? JSON.parse(el.textContent) : {}; } catch (e) { return {}; }
}
document.addEventListener('alpine:init', () => {
    Alpine.data('ujianState', () => ({
        sisaWaktu: 0,
        ujianId: 0,
        siswaId: 0,
        timerText: '00:00:00',
        saveStatus: 'saved',
        saveStatusText: 'Semua jawaban tersimpan',
        showWarningModal: false,
        showConfirmModal: false,
        switchCount: 0,
        timerInterval: null,
        autosaveInterval: null,
        jawabanState: {},
        isSubmitting: false,
        isDirty: false,
        isSaving: false,

        localStorageKey() {
            return 'ujian_answers_' + this.ujianId + '_' + this.siswaId;
        },

        init() {
            this.sisaWaktu = parseInt(this.$el.dataset.sisaDetik || '0', 10);
            this.ujianId = parseInt(this.$el.dataset.ujianId || '0', 10);
            this.siswaId = parseInt(this.$el.dataset.siswaId || '0', 10);
            // Jawaban tersimpan server dari config Blade (anti-slop tahap 11).
            Object.assign(this.jawabanState, ujianConfig().jawabanTersimpan || {});

            // Restore from LocalStorage if it has newer/unsynced data
            this.restoreFromLocalStorage();

            // Anti cheat listener
            this.setupAntiCheat();

            // Start timer
            this.startTimer();

            // Start Batched Autosave
            this.autosaveInterval = setInterval(() => {
                if (this.isDirty && !this.isSaving && !this.isSubmitting) {
                    this.kirimBatchAutosave();
                }
            }, 15000);
        },

        // Dipanggil Alpine saat halaman ujian ditinggalkan (termasuk
        // navigasi tanpa refresh): timer/autosave tidak boleh jalan
        // terus di halaman lain.
        destroy() {
            if (this.timerInterval) clearInterval(this.timerInterval);
            if (this.autosaveInterval) clearInterval(this.autosaveInterval);
            this.timerInterval = null;
            this.autosaveInterval = null;
        },

        restoreFromLocalStorage() {
            try {
                const localDataStr = localStorage.getItem(this.localStorageKey());
                if (localDataStr) {
                    const localData = JSON.parse(localDataStr);
                    // Jawaban lokal lama tidak menimpa jawaban server
                    // yang lebih baru (audit butir 27).
                    const serverTs = ujianConfig().jawabanServerTs || 0;
                    if (localData && localData.ujian_id === this.ujianId && localData.siswa_id === this.siswaId
                        && (localData.updated_at || 0) > serverTs) {
                        if (localData.answers && Object.keys(localData.answers).length > 0) {
                            // Merge answers over server values safely
                            Object.assign(this.jawabanState, localData.answers);
                            this.isDirty = true; // Mark dirty so it syncs to server in the next batch
                        }
                    } else {
                        // Data mismatch, remove stale data
                        localStorage.removeItem(this.localStorageKey());
                    }
                }
            } catch (e) {
                console.error('Failed to parse local storage', e);
            }
        },

        saveToLocalStorage() {
            try {
                localStorage.setItem(this.localStorageKey(), JSON.stringify({
                    ujian_id: this.ujianId,
                    siswa_id: this.siswaId,
                    answers: this.jawabanState,
                    updated_at: Date.now()
                }));
                this.isDirty = true;
            } catch (e) {
                console.error('Failed to save to local storage', e);
            }
        },

        setupAntiCheat() {
            let hasLeft = false;

            // Tab visibility change
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'hidden') {
                    if (!hasLeft) {
                        hasLeft = true;
                        this.logCheat('tab_switch', 'Siswa berganti tab browser atau meminimalkan aplikasi');
                    }
                }
            });

            // Window blur
            window.addEventListener('blur', () => {
                if (!hasLeft) {
                    hasLeft = true;
                    this.logCheat('blur', 'Siswa berpindah fokus ke aplikasi lain');
                }
            });

            // Window focus
            window.addEventListener('focus', () => {
                hasLeft = false;
            });
        },

        logCheat(event, detail) {
            fetch('/app/ujian-siswa/log-kecurangan', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    ujian_id: this.ujianId,
                    event: event,
                    detail: detail
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.switch_count !== undefined) {
                    this.switchCount = data.switch_count;
                    this.showWarningModal = true;
                }
            })
            .catch(err => console.error('Gagal mencatat log aktivitas:', err));
        },

        dismissWarning() {
            this.showWarningModal = false;
        },

        // Format timer countdown
        startTimer() {
            const updateDisplay = () => {
                if (this.sisaWaktu <= 0) {
                    clearInterval(this.timerInterval);
                    this.submitUjian('waktu_habis');
                    return;
                }
                this.sisaWaktu--;
                
                const jam = Math.floor(this.sisaWaktu / 3600);
                const menit = Math.floor((this.sisaWaktu % 3600) / 60);
                const detik = this.sisaWaktu % 60;
                
                this.timerText = [
                    jam.toString().padStart(2, '0'),
                    menit.toString().padStart(2, '0'),
                    detik.toString().padStart(2, '0')
                ].join(':');
            };

            updateDisplay();
            this.timerInterval = setInterval(updateDisplay, 1000);
        },

        // Save multiple choice selection
        saveJawabanPg(soalId, pilihan) {
            this.jawabanState[soalId] = pilihan;
            this.saveStatusText = 'Belum tersinkron';
            this.saveToLocalStorage();
        },

        // Essay inputs (no longer debounce individual requests)
        queueSaveEssay(soalId, text) {
            this.jawabanState[soalId] = text;
            this.saveStatusText = 'Belum tersinkron';
            this.saveToLocalStorage();
        },

        // Batched Autosave
        kirimBatchAutosave() {
            this.isSaving = true;
            this.saveStatus = 'saving';
            this.saveStatusText = 'Menyimpan...';

            fetch(`/app/ujian-siswa/${this.ujianId}/simpan-jawaban`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    jawaban: this.jawabanState
                })
            })
            .then(res => {
                if (res.status === 409) {
                    return { conflict: true };
                }
                if (res.status === 429 || res.status >= 500) {
                    return { retry: true };
                }
                if (!res.ok) throw new Error('Network response not ok');
                return res.json();
            })
            .then(data => {
                if (data && data.conflict) {
                    this.saveStatus = 'saved';
                    this.saveStatusText = 'Ujian sudah ditutup';
                    // Keep isDirty true so it doesn't try to clear things incorrectly, just redirect manually
                    if (window.spensaNav) window.spensaNav(`/app/ujian-siswa/${this.ujianId}/hasil`); else window.location.href = `/app/ujian-siswa/${this.ujianId}/hasil`;
                    return;
                }
                
                if (data && data.retry) {
                    this.saveStatus = 'error';
                    this.saveStatusText = 'Menunggu koneksi...';
                    this.isSaving = false;
                    return;
                }

                if (data.success) {
                    this.saveStatus = 'saved';
                    this.saveStatusText = 'Tersimpan di perangkat & server';
                    this.isDirty = false;
                    this.isSaving = false;
                } else {
                    this.saveStatus = 'error';
                    this.saveStatusText = 'Belum tersinkron — aman di perangkat.';
                    this.isSaving = false;
                }
            })
            .catch(err => {
                this.saveStatus = 'error';
                this.saveStatusText = 'Menunggu koneksi... aman di perangkat.';
                this.isSaving = false;
            });
        },

        get kelasStatusSimpan() {
            return this.saveStatus === 'saved' ? 'text-green-600'
                : (this.saveStatus === 'saving' ? 'text-blue-500' : 'text-red-500 font-bold');
        },
        get kelasTitikSimpan() {
            return this.saveStatus === 'saved' ? 'bg-green-500'
                : (this.saveStatus === 'saving' ? 'bg-blue-500' : 'bg-red-500');
        },
        get kelasTombolKumpul() {
            return this.isSubmitting ? 'opacity-50 cursor-not-allowed' : 'hover:bg-red-700';
        },
        get tidakSubmitting() { return !this.isSubmitting; },
        batalKumpul() { this.showConfirmModal = false; },
        submitManual() { this.submitUjian('manual'); },

        confirmSubmit() {
            this.isSubmitting = false;
            this.showConfirmModal = true;
        },

        submitUjian(reasonType) {
            if (this.isSubmitting) return;
            this.isSubmitting = true;

            let reason = 'Siswa submit manual';
            if (reasonType === 'waktu_habis') {
                reason = 'Ujian selesai otomatis karena waktu habis';
            }

            // Force final backup locally just in case
            this.saveToLocalStorage();

            // Show submitting loading overlay
            this.saveStatus = 'saving';
            this.saveStatusText = 'Sedang mengirim lembar ujian...';

            fetch(`/app/ujian-siswa/${this.ujianId}/submit`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    reason: reason,
                    jawaban: this.jawabanState
                })
            })
            .then(res => {
                if (res.status === 419) {
                    alert('Sesi keamanan Anda telah disegarkan oleh server. Halaman akan dimuat ulang secara aman (jawaban tidak hilang).');
                    window.location.reload();
                    return;
                }
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json();
            })
            .then(data => {
                if (!data) return;
                if (data.success) {
                    // Clean up localStorage because submit is successful
                    localStorage.removeItem(this.localStorageKey());
                    if (window.spensaNav) window.spensaNav(data.redirect); else window.location.href = data.redirect;
                } else {
                    alert('Gagal mengumpulkan ujian: ' + (data.message || 'Terjadi kendala'));
                    this.saveStatus = 'error';
                    this.saveStatusText = 'Gagal mengirim. Jawaban aman di perangkat.';
                    this.isSubmitting = false;
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kendala koneksi saat mengumpulkan ujian. Jawaban Anda tersimpan aman di perangkat. Silakan klik Kumpulkan kembali.');
                this.saveStatus = 'error';
                this.saveStatusText = 'Menunggu koneksi... aman di perangkat.';
                this.isSubmitting = false;
            });
        }
    }));

    // Satu opsi pilihan ganda: membaca jawabanState komponen induk.
    Alpine.data('opsiPg', () => ({
        soalId: '',
        kunci: '',
        init() {
            this.soalId = this.$el.dataset.soalId || '';
            this.kunci = this.$el.dataset.kunci || '';
        },
        get terpilih() { return this.jawabanState[this.soalId] === this.kunci; },
        get kelasOpsi() {
            return this.terpilih
                ? 'border-blue-500 bg-blue-50/20 font-bold text-blue-900'
                : 'border-slate-200 hover:bg-slate-50 text-slate-700';
        },
        pilih() { this.saveJawabanPg(this.soalId, this.kunci); },
    }));

    // Satu textarea essay: membaca jawabanState komponen induk.
    Alpine.data('essaySoal', () => ({
        soalId: '',
        init() { this.soalId = this.$el.dataset.soalId || ''; },
        get teksJawaban() { return this.jawabanState[this.soalId] || ''; },
        ketikEssay(e) { this.queueSaveEssay(this.soalId, e.target.value); },
    }));
});

// Anti-bfcache listener: Jika siswa menekan tombol Back lalu kembali lagi, reload instan agar tombol & CSRF segar
window.addEventListener('pageshow', function(event) {
    if (event.persisted || (window.performance && window.performance.navigation && window.performance.navigation.type === 2)) {
        window.location.reload();
    }
});

