function spInitNilaiGuru() {
// Halaman nilai guru. Dipindah dari Blade guru/nilai.blade.php
// (anti-slop tahap 16); data server lewat #nilai-config (JSON).
// Fungsi diekspos ke window karena dipanggil onchange/onclick inline
// dan @click Alpine di Blade.
    const cfgEl = document.getElementById('nilai-config');
    const cfg = cfgEl ? JSON.parse(cfgEl.textContent) : {};
    const riwayatData = cfg.riwayatData || [];
    const babSudahAdaPerKelas = cfg.babSudahAdaPerKelas || [];
    const currentKelasId = cfg.currentKelasId || 0;

    function checkBabExistsWarning() {
        const babInput = document.getElementById('inputBabUtama')?.value?.trim() || '';
        const warningEl = document.getElementById('warningBabSudahAda');
        const inputForceUpdate = document.getElementById('inputForceUpdate');
        
        if (!warningEl) return;
        
        if (!babInput) {
            warningEl.className = "hidden";
            return;
        }

        const existingList = (babSudahAdaPerKelas[currentKelasId] || []).map(b => b.toLowerCase());
        const isMatch = existingList.includes(babInput.toLowerCase());

        if (isMatch) {
            if (inputForceUpdate && inputForceUpdate.value === '1') {
                warningEl.className = "mt-1.5 text-[11px] font-semibold text-blue-800 bg-blue-50 border border-blue-200 px-2.5 py-1 rounded block";
                warningEl.innerHTML = "✏️ <strong>Mode Update Aktif:</strong> Anda sedang memperbarui nilai tersimpan untuk Bab ini.";
            } else {
                warningEl.className = "mt-1.5 text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-300 px-2.5 py-1 rounded block";
                warningEl.innerHTML = "⚠️ <strong>Nilai Bab ini sudah ada untuk kelas ini.</strong> Klik tombol <strong>Muat Data</strong> jika ingin mengedit nilai yang tersimpan.";
            }
        } else {
            warningEl.className = "hidden";
            if (inputForceUpdate) inputForceUpdate.value = '0';
        }
    }

    function fetchRataUjian(showToast = false) {
        const babInput = document.getElementById('inputBabUtama')?.value?.trim() || '';
        const fetchUrl = cfg.urlRataUjian + '?bab=' + encodeURIComponent(babInput);

        fetch(fetchUrl, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(async res => {
                const contentType = res.headers.get('content-type');
                if (contentType && contentType.includes('application/json')) {
                    return res.json();
                }
                const text = await res.text();
                throw new Error(text.includes('<!DOCTYPE') ? 'Sesi login telah berakhir atau URL tidak dapat diakses. Silakan refresh halaman dan pastikan Anda sudah login kembali.' : text);
            })
            .then(data => {
                const el = document.querySelector('[x-data="nilaiGuru"]');
                if (el) {
                    if (window.Alpine && typeof Alpine.$data === 'function') {
                        const rootData = Alpine.$data(el);
                        if (rootData) {
                            rootData.rataUjian = Object.assign({}, data);
                        }
                    } else if (el.__x) {
                        el.__x.$data.rataUjian = Object.assign({}, data);
                    }
                }

                // Direct DOM & Alpine state update for 100% reliable rendering
                let foundCount = 0;
                document.querySelectorAll('.siswa-row').forEach(row => {
                    const siswaId = row.dataset.siswa;
                    const val = (data && data[siswaId] !== undefined) ? parseFloat(data[siswaId]).toFixed(1) : '0.0';
                    const valNum = (data && data[siswaId] !== undefined) ? parseFloat(data[siswaId]) : 0;
                    
                    if (valNum > 0) foundCount++;

                    // Bind directly to Alpine local row component state
                    if (window.Alpine && typeof Alpine.$data === 'function') {
                        const rowData = Alpine.$data(row);
                        if (rowData) {
                            rowData.ulangan = valNum;
                        }
                    } else if (row.__x) {
                        row.__x.$data.ulangan = valNum;
                    }

                    const scoreSpan = row.querySelector('.input-ulangan-val');
                    if (scoreSpan) {
                        scoreSpan.textContent = val;
                        if (valNum > 0) {
                            scoreSpan.className = "input-ulangan-val inline-block py-1 px-2.5 rounded-lg bg-green-100 border border-green-400 font-mono font-black text-green-900 text-xs shadow-sm";
                        } else {
                            scoreSpan.className = "input-ulangan-val inline-block py-1 px-2.5 rounded-lg bg-slate-100 border border-slate-300 font-mono font-bold text-slate-500 text-xs";
                        }
                    }
                });

                if (data && data._peringatan) {
                    alert(data._peringatan);
                } else if (showToast) {
                    if (foundCount > 0) {
                        alert(`Berhasil menarik nilai ulangan! Ditemukan ${foundCount} siswa yang memiliki nilai ujian.`);
                    } else {
                        alert(`Penarikan nilai selesai, namun belum ada data nilai ujian yang tersimpan untuk Bab ini di database (Pastikan siswa sudah selesai mengerjakan ujian / dinilai).`);
                    }
                }
            })
            .catch(err => {
                console.error('Error fetching exam averages:', err);
                if (showToast) alert('Gagal menarik nilai ulangan: ' + err.message);
            });
    }

    function fetchRataUjianForEdit(bab) {
        const babVal = bab || document.getElementById('inputBabUtama')?.value?.trim() || '';
        const fetchUrl = cfg.urlRataUjian + '?bab=' + encodeURIComponent(babVal);

        fetch(fetchUrl, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(res => {
                if (res.headers.get('content-type')?.includes('application/json')) {
                    return res.json();
                }
                return {};
            })
            .then(data => {
                const el = document.querySelector('[x-data="nilaiGuru"]');
                if (el) {
                    if (window.Alpine && typeof Alpine.$data === 'function') {
                        const rootData = Alpine.$data(el);
                        if (rootData) {
                            rootData.rataUjian = Object.assign({}, data);
                        }
                    } else if (el.__x) {
                        el.__x.$data.rataUjian = Object.assign({}, data);
                    }
                }

                // Sync ke setiap baris siswa
                document.querySelectorAll('.siswa-row').forEach(row => {
                    const siswaId = parseInt(row.dataset.siswa);
                    const val = (data && data[siswaId] !== undefined) ? parseFloat(data[siswaId]) : 0;
                    
                    if (window.Alpine && typeof Alpine.$data === 'function') {
                        const rowData = Alpine.$data(row);
                        if (rowData) {
                            rowData.ulangan = val;
                        }
                    } else if (row.__x) {
                        row.__x.$data.ulangan = val;
                    }

                    const valSpan = row.querySelector('.input-ulangan-val');
                    if (valSpan) {
                        valSpan.textContent = val.toFixed(1);
                        if (val > 0) {
                            valSpan.className = 'input-ulangan-val inline-block py-1 px-2.5 rounded-lg font-mono font-black text-xs shadow-xs bg-green-100 border border-green-400 text-green-900';
                        } else {
                            valSpan.className = 'input-ulangan-val inline-block py-1 px-2.5 rounded-lg font-mono font-black text-xs shadow-xs bg-slate-100 border border-slate-300 text-slate-500';
                        }
                    }
                    const hiddenInput = row.querySelector('input[name*="[ulangan]"]');
                    if (hiddenInput) {
                        hiddenInput.value = val;
                    }
                });
            })
            .catch(err => console.error('Error fetching exam averages:', err));
    }

    setTimeout(() => {
        if (document.getElementById('inputBabUtama')) {
            fetchRataUjian(false);
            checkBabExistsWarning();
        }
    }, 300);

    function enableSertakanUlanganAndFetch(showToast = false) {
        const el = document.querySelector('[x-data="nilaiGuru"]');
        if (el) {
            if (window.Alpine && typeof Alpine.$data === 'function') {
                const rootData = Alpine.$data(el);
                if (rootData) {
                    rootData.sertakanUlangan = true;
                }
            } else if (el.__x) {
                el.__x.$data.sertakanUlangan = true;
            }
        }
        fetchRataUjian(showToast);
    }

    function loadExistingGrades() {
        const babInput = document.getElementById('inputBabUtama').value.trim();
        if (!babInput) {
            alert('Silakan ketik atau pilih nama Materi / Bab terlebih dahulu.');
            return;
        }
        
        enableSertakanUlanganAndFetch();
        const bab = babInput.toLowerCase();
        
        document.querySelectorAll('.siswa-row').forEach(row => {
            const siswaId = parseInt(row.dataset.siswa);
            const grade = riwayatData.find(g => g.siswa_id === siswaId && g.bab === bab);
            
            const tugasInput = row.querySelector('.input-tugas');
            const quizInput = row.querySelector('.input-quiz');
            const proyekInput = row.querySelector('.input-proyek');
            
            if (grade) {
                tugasInput.value = grade.tugas;
                quizInput.value = grade.quiz;
                proyekInput.value = grade.proyek;

                if (window.Alpine && typeof Alpine.$data === 'function') {
                    const rowData = Alpine.$data(row);
                    if (rowData) {
                        rowData.tugas = parseFloat(grade.tugas) || 0;
                        rowData.quiz = parseFloat(grade.quiz) || 0;
                        rowData.proyek = parseFloat(grade.proyek) || 0;
                        if (grade.ulangan > 0) rowData.ulangan = parseFloat(grade.ulangan) || 0;
                    }
                } else if (row.__x) {
                    row.__x.$data.tugas = parseFloat(grade.tugas) || 0;
                    row.__x.$data.quiz = parseFloat(grade.quiz) || 0;
                    row.__x.$data.proyek = parseFloat(grade.proyek) || 0;
                    if (grade.ulangan > 0) row.__x.$data.ulangan = parseFloat(grade.ulangan) || 0;
                }
            } else {
                tugasInput.value = 0;
                quizInput.value = 0;
                proyekInput.value = 0;

                if (window.Alpine && typeof Alpine.$data === 'function') {
                    const rowData = Alpine.$data(row);
                    if (rowData) {
                        rowData.tugas = 0;
                        rowData.quiz = 0;
                        rowData.proyek = 0;
                    }
                } else if (row.__x) {
                    row.__x.$data.tugas = 0;
                    row.__x.$data.quiz = 0;
                    row.__x.$data.proyek = 0;
                }
            }
            
            // Trigger AlpineJS x-model update
            tugasInput.dispatchEvent(new Event('input'));
            quizInput.dispatchEvent(new Event('input'));
            proyekInput.dispatchEvent(new Event('input'));
        });

        const inputForceUpdate = document.getElementById('inputForceUpdate');
        if (inputForceUpdate) inputForceUpdate.value = '1';
        checkBabExistsWarning();
    }

    function filterKelas() {
        const selected = document.getElementById('kelasFilter').value;
        const rows = document.querySelectorAll('.siswa-row');
        rows.forEach(row => {
            const inputs = row.querySelectorAll('input');
            if (selected === 'all' || row.dataset.kelas === selected) {
                row.style.display = '';
                inputs.forEach(input => input.disabled = false);
            } else {
                row.style.display = 'none';
                inputs.forEach(input => input.disabled = true);
            }
        });
    }

    function filterRiwayat() {
        const selectedKelas = document.getElementById('filterRiwayatKelas').value;
        const selectedBab = document.getElementById('filterRiwayatBab').value;
        const rows = document.querySelectorAll('.riwayat-row');
        
        const btnHapusBab = document.getElementById('btnHapusBab');
        const hiddenHapusBab = document.getElementById('hiddenHapusBab');

        if (selectedBab !== 'all' && selectedBab.trim() !== '') {
            hiddenHapusBab.value = selectedBab;
            btnHapusBab.disabled = false;
            btnHapusBab.className = "btn-compact bg-red-600 hover:bg-red-700 text-white font-extrabold border border-red-700 shadow-sm flex items-center text-xs opacity-100 cursor-pointer whitespace-nowrap";
            btnHapusBab.title = "Hapus seluruh nilai siswa untuk Bab: " + selectedBab;
        } else {
            hiddenHapusBab.value = '';
            btnHapusBab.disabled = true;
            btnHapusBab.className = "btn-compact bg-red-100 text-red-400 border border-red-200 shadow-sm flex items-center text-xs opacity-60 cursor-not-allowed whitespace-nowrap";
            btnHapusBab.title = "Pilih Materi / Bab terlebih dahulu untuk menghapus";
        }

        rows.forEach(row => {
            const rowKelas = row.dataset.kelas;
            const rowBab = (row.dataset.bab || '').toLowerCase();
            const targetBab = selectedBab.toLowerCase();
            
            const matchKelas = (selectedKelas === 'all' || rowKelas === selectedKelas);
            const matchBab = (selectedBab === 'all' || rowBab === targetBab || rowBab.includes(targetBab));
            
            if (matchKelas && matchBab) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function confirmHapusBab() {
        const selectedBab = document.getElementById('hiddenHapusBab').value;
        if (!selectedBab) {
            alert('Silakan pilih Materi / Bab yang akan dihapus terlebih dahulu.');
            return false;
        }
        return confirm("Apakah Anda YAKIN ingin menghapus SELURUH nilai siswa untuk Bab '" + selectedBab + "'?\n\nTindakan ini akan menghapus semua catatan nilai harian/tugas/quiz/ulangan siswa pada bab tersebut dan tidak dapat dibatalkan.");
    }

    function filterRekap() {
        const selectedKelas = document.getElementById('filterRekapKelas').value;
        const rows = document.querySelectorAll('.rekap-row');
        
        rows.forEach(row => {
            const rowKelas = row.dataset.kelas;
            if (selectedKelas === 'all' || rowKelas === selectedKelas) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    function exportRekapNilai() {
        const selectedKelas = document.getElementById('filterRekapKelas').value;
        if (selectedKelas === 'all' || !selectedKelas) {
            alert('Silakan pilih salah satu kelas spesifik pada dropdown filter untuk mengekspor rekap nilai.');
            return;
        }
        window.location.href = cfg.urlExport + '?kelas_id=' + selectedKelas + '&periode_id=' + cfg.periodeId + '&bulan=' + cfg.bulan + '&tanggal_mulai=' + cfg.tanggalMulai + '&tanggal_selesai=' + cfg.tanggalSelesai;
    }

window.checkBabExistsWarning = checkBabExistsWarning;
window.fetchRataUjian = fetchRataUjian;
window.fetchRataUjianForEdit = fetchRataUjianForEdit;
window.enableSertakanUlanganAndFetch = enableSertakanUlanganAndFetch;
window.loadExistingGrades = loadExistingGrades;
window.filterKelas = filterKelas;
window.filterRiwayat = filterRiwayat;
window.confirmHapusBab = confirmHapusBab;
window.filterRekap = filterRekap;
window.exportRekapNilai = exportRekapNilai;

// Input bab: dulu onchange/oninput inline, kini binding langsung.
(function () {
    var bab = document.getElementById('inputBabUtama');
    if (!bab) return;
    var debounce;
    bab.addEventListener('change', function () {
        enableSertakanUlanganAndFetch();
        checkBabExistsWarning();
    });
    bab.addEventListener('input', function () {
        clearTimeout(debounce);
        checkBabExistsWarning();
        if (bab.value.trim() !== '') {
            debounce = setTimeout(function () { enableSertakanUlanganAndFetch(); }, 700);
        }
    });
})();

}
document.addEventListener('DOMContentLoaded', spInitNilaiGuru);
document.addEventListener('spensa:halaman', spInitNilaiGuru);
