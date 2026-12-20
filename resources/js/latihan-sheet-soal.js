function spInitLatihanSoal() {
// Latihan Sheet siswa (soal tabel + soal tunggal). Dipindah dari Blade
// latihan-sheet-soal.blade.php (anti-slop tahap 15); data server lewat
// #latihan-config (JSON), CSRF dari meta tag layout.
        (function () {
            if (!document.getElementById('btn-cek-tabel')) return;
            var cfgEl = document.getElementById('latihan-config');
            if (!cfgEl) return;
            var cfg = JSON.parse(cfgEl.textContent);
            var dataAwal = cfg.data;
            var dataSel = Object.assign({}, dataAwal);
            var inputs = Array.prototype.slice.call(document.querySelectorAll('.rumus-sel'));
            var fx = document.getElementById('rumus-fx-tabel');
            var namaSel = document.getElementById('nama-sel-aktif');
            var umpan = document.getElementById('umpan-balik-tabel');
            var csrf = document.querySelector('meta[name="csrf-token"]').content;
            function fetchTimeout(url, opsi) {
                opsi = opsi || {};
                if (window.AbortController) {
                    var kontrol = new AbortController();
                    opsi.signal = kontrol.signal;
                    setTimeout(function () { kontrol.abort(); }, 15000);
                }
                return fetch(url, opsi).then(function (r) {
                    if (!r.ok) throw new Error('http ' + r.status);
                    return r;
                });
            }
            function bersihRumus(v) { return (v || '').replace(/[\u00A0\u2000-\u200B\u202F\u205F\u3000\uFEFF]/g, ' '); }
            function tampilPetunjuk(btn, p, j) {
                var lampu = '<svg aria-hidden="true" viewBox="0 0 24 24" class="mr-2 inline h-5 w-5 align-[-4px] text-amber-600" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-4 10c.8.7 1 1.5 1 3h6c0-1.5.2-2.3 1-3a6 6 0 0 0-4-10z"/></svg>';
                p.innerHTML = lampu + '<strong>Petunjuk ' + j.ke + ' dari ' + j.total + ':</strong> ';
                p.appendChild(document.createTextNode(j.petunjuk || ''));
                p.className = 'mt-4 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] text-amber-950';
                var tanda = document.getElementById('tanda-petunjuk');
                if (tanda) { tanda.classList.remove('hidden'); tanda.classList.add('inline-block'); }
                var jumlah = document.getElementById('jumlah-petunjuk');
                if (jumlah) jumlah.textContent = j.petunjuk_dipakai;
                if (j.habis) { btn.disabled = true; btn.textContent = 'Petunjuk Habis'; }
                else btn.textContent = 'Petunjuk Berikutnya (' + (j.ke + 1) + ' dari ' + j.total + ')';
            }

            var aktif = null;
            function format(v) {
                if (typeof v === 'number') return v.toLocaleString('id-ID', {maximumFractionDigits: 2});
                return String(v);
            }
            function nilaiRumus(rumus) {
                rumus = (rumus || '').trim();
                if (!rumus.startsWith('=')) return null;
                var s = rumus.slice(1).toUpperCase();
                try {
                    s = s.replace(/(SUM|AVERAGE|MAX|MIN|COUNT)\s*\(\s*([A-Z]+\d+)\s*:\s*([A-Z]+\d+)\s*\)/g, function (_, fn, a, b) {
                        var ka = a.replace(/\d+/, ''), kb = b.replace(/\d+/, '');
                        var r1 = +a.replace(/\D+/g, ''), r2 = +b.replace(/\D+/g, '');
                        var vals = [];
                        for (var k = ka.charCodeAt(0); k <= kb.charCodeAt(0); k++)
                            for (var r = r1; r <= r2; r++) {
                                var v = dataSel[String.fromCharCode(k) + r];
                                if (v !== undefined && !isNaN(v)) vals.push(v);
                            }
                        if (!vals.length) throw 0;
                        if (fn === 'SUM') return '(' + vals.join('+') + ')';
                        if (fn === 'AVERAGE') return '((' + vals.join('+') + ')/' + vals.length + ')';
                        if (fn === 'MAX') return Math.max.apply(null, vals);
                        if (fn === 'MIN') return Math.min.apply(null, vals);
                        return vals.length;
                    });
                    var m = s.match(/^IF\((.+?)(>=|<=|<>|>|<|=)(.+?),"([^"]*)","([^"]*)"\)$/);
                    if (m) {
                        var kiri = nilaiRumus('=' + m[1]), kanan = nilaiRumus('=' + m[3]);
                        if (kiri === null || kanan === null) return null;
                        var ok = m[2] === '>=' ? kiri >= kanan : m[2] === '<=' ? kiri <= kanan : m[2] === '<>' ? kiri !== kanan :
                            m[2] === '>' ? kiri > kanan : m[2] === '<' ? kiri < kanan : kiri === kanan;
                        return ok ? m[4] : m[5];
                    }
                    s = s.replace(/([A-Z]+\d+)/g, function (_, sel) {
                        if (dataSel[sel] === undefined) throw 0;
                        return '(' + dataSel[sel] + ')';
                    });
                    s = s.replace(/(\d+(?:[.,]\d+)?)%/g, '($1/100)').replace(/,/g, '.');
                    if (!/^[\d+\-*/(). ]+$/.test(s)) return null;
                    var hasil = Function('"use strict";return(' + s + ')')();
                    return (typeof hasil === 'number' && isFinite(hasil)) ? hasil : null;
                } catch (e) { return null; }
            }
            function tampil(input, v) {
                var span = input.parentElement.querySelector('.tampil-sel');
                if (!span) return;
                if (v === null || v === undefined || document.activeElement === input) {
                    span.className = 'tampil-sel pointer-events-none absolute inset-0 hidden items-center justify-end bg-[#FFF8D6] px-3 text-base font-bold text-[#17663B]';
                    return;
                }
                span.textContent = format(v);
                span.className = 'tampil-sel pointer-events-none absolute inset-0 flex items-center justify-end bg-[#FFF8D6] px-3 text-base font-bold text-[#17663B]';
            }
            function segarkanData() {
                dataSel = Object.assign({}, dataAwal);
                inputs.forEach(function (inp) {
                    var v = inp.value.trim();
                    if (inp.dataset.jenis === 'isian' && v !== '') {
                        var n = parseFloat(v.replace(/\./g, '').replace(',', '.'));
                        dataSel[inp.dataset.sel] = isNaN(n) ? v : n;
                    }
                });
                inputs.forEach(function (inp) {
                    if (inp.dataset.jenis === 'hitung') {
                        var h = nilaiRumus(inp.value);
                        if (h !== null) dataSel[inp.dataset.sel] = h;
                    }
                });
            }
            function geserRumus(rumus, dKolom, dBaris) {
                return rumus.replace(/(\$?)([A-Z]+)(\$?)(\d+)/g, function (m, dk, kolom, db, baris) {
                    var k = kolom.split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0);
                    if (!dk) k += dKolom;
                    var r = +baris; if (!db) r += dBaris;
                    var h = ''; var n = k;
                    while (n > 0) { n--; h = String.fromCharCode(65 + n % 26) + h; n = Math.floor(n / 26); }
                    return dk + h + db + r;
                });
            }
            function alamat(sel) {
                var m = sel.match(/^([A-Z]+)(\d+)$/);
                return {k: m[1].split('').reduce(function (n, c) { return n * 26 + c.charCodeAt(0) - 64; }, 0), r: +m[2]};
            }
            function salinKe(sumber, tujuan) {
                if (!sumber.value.trim().startsWith('=')) return;
                var a = alamat(sumber.dataset.sel), b = alamat(tujuan.dataset.sel);
                tujuan.value = geserRumus(sumber.value.trim(), b.k - a.k, b.r - a.r);
                segarkanData(); tampil(tujuan, nilaiRumus(tujuan.value));
            }
            document.getElementById('btn-salin-bawah').addEventListener('click', function () {
                if (!aktif || aktif.dataset.jenis !== 'hitung' || !aktif.value.trim().startsWith('=')) {
                    umpan.textContent = 'Ketuk sel kuning yang sudah ada rumusnya, lalu tekan Salin Rumus ke Bawah.';
                    umpan.className = 'mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] font-semibold text-amber-950';
                    return;
                }
                var a = alamat(aktif.dataset.sel);
                inputs.forEach(function (inp) {
                    var b = alamat(inp.dataset.sel);
                    if (inp !== aktif && inp.dataset.jenis === 'hitung' && b.k === a.k && b.r > a.r) salinKe(aktif, inp);
                });
            });
            segarkanData();
            document.querySelectorAll('.pegangan-drag').forEach(function (pegangan) {
                pegangan.addEventListener('pointerdown', function (e) {
                    e.preventDefault();
                    var sumber = inputs.filter(function (i) { return i.dataset.sel === pegangan.dataset.sel; })[0];
                    if (!sumber || !sumber.value.trim().startsWith('=')) return;
                    aktif = sumber; namaSel.textContent = sumber.dataset.sel; fx.value = sumber.value;
                    var a = alamat(sumber.dataset.sel), terpilih = [];
                    function gerak(ev) {
                        var el = document.elementFromPoint(ev.clientX, ev.clientY);
                        var td = el && el.closest ? el.closest('td[data-sel]') : null;
                        terpilih.forEach(function (t) { t.style.outline = ''; });
                        terpilih = [];
                        if (!td) return;
                        var b = alamat(td.dataset.sel);
                        var keBawah = Math.abs(b.r - a.r) >= Math.abs(b.k - a.k);
                        inputs.forEach(function (inp) {
                            var c = alamat(inp.dataset.sel);
                            var masuk = inp.dataset.jenis === 'hitung' && (keBawah
                                ? (c.k === a.k && c.r > a.r && c.r <= b.r)
                                : (c.r === a.r && c.k > a.k && c.k <= b.k));
                            if (masuk) { terpilih.push(inp); inp.parentElement.style.outline = '3px solid #17663B'; }
                        });
                    }
                    function lepas() {
                        document.removeEventListener('pointermove', gerak);
                        document.removeEventListener('pointerup', lepas);
                        terpilih.forEach(function (inp) { inp.parentElement.style.outline = ''; salinKe(sumber, inp); });
                    }
                    document.addEventListener('pointermove', gerak);
                    document.addEventListener('pointerup', lepas);
                });
            });
            inputs.forEach(function (input) {
                input.addEventListener('focus', function () {
                    aktif = input; namaSel.textContent = input.dataset.sel;
                    fx.value = input.value; tampil(input, null);
                });
                input.addEventListener('input', function () { fx.value = input.value; segarkanData(); });
                input.addEventListener('blur', function () { segarkanData(); if (input.dataset.jenis === 'hitung') tampil(input, nilaiRumus(input.value)); });
                input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); input.blur(); } });
                if (input.dataset.jenis === 'hitung') tampil(input, nilaiRumus(input.value));
            });
            fx.addEventListener('input', function () { if (aktif) aktif.value = fx.value; });
            fx.addEventListener('blur', function () { if (aktif) tampil(aktif, nilaiRumus(aktif.value)); });
            document.getElementById('btn-reset-tabel').addEventListener('click', function () {
                inputs.forEach(function (input) {
                    input.value = ''; tampil(input, null);
                    input.parentElement.querySelector('.tanda-sel').textContent = '';
                    input.parentElement.className = input.dataset.jenis === 'hitung'
                        ? 'sel-hitung relative border-2 border-[#E8C547] bg-[#FFF8D6] p-0 min-w-[120px]'
                        : 'relative border-2 border-[#17663B] bg-white p-0 min-w-[100px]';
                });
                fx.value = '';
                segarkanData();
                umpan.className = 'mt-5 hidden rounded-md border px-4 py-4 text-[15px]';
            });
            document.getElementById('btn-cek-tabel').addEventListener('click', function () {
                var btn = this; btn.disabled = true; btn.textContent = 'Memeriksa…'; setTimeout(function () { if (btn.disabled) { btn.disabled = false; btn.textContent = 'Cek Jawaban'; } }, 16000);
                var rumusSel = {};
                inputs.forEach(function (input) { rumusSel[input.dataset.sel] = bersihRumus(input.value); });
                fetchTimeout(cfg.urlCek, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                    body: JSON.stringify({rumus_sel: rumusSel})
                }).then(function (r) { return r.json(); }).then(function (j) {
                    umpan.textContent = j.pesan || 'Terjadi kesalahan. Coba lagi.';
                    umpan.className = 'mt-5 rounded-md border px-4 py-4 text-[15px] font-semibold ' +
                        (j.benar ? 'border-emerald-300 bg-emerald-50 text-emerald-950'
                                 : 'border-amber-300 bg-amber-50 text-amber-950');
                    if (document.activeElement) document.activeElement.blur();
                    inputs.forEach(function (input) {
                        var h = (j.hasil_sel || {})[input.dataset.sel];
                        if (!h) return;
                        var tanda = input.parentElement.querySelector('.tanda-sel');
                        tanda.textContent = h.benar ? '✓' : '✗';
                        tanda.className = 'tanda-sel pointer-events-none absolute left-1 top-1 text-sm font-bold ' +
                            (h.benar ? 'text-emerald-700' : 'text-red-700');
                        input.parentElement.className = 'relative border-2 p-0 ' +
                            (input.dataset.jenis === 'hitung' ? 'min-w-[120px] ' : 'min-w-[100px] ') +
                            (h.benar ? 'border-emerald-600 bg-emerald-50' : 'border-red-600 bg-red-50');
                        if (input.dataset.jenis === 'hitung') tampil(input, h.hasil !== null && h.hasil !== undefined ? h.hasil : nilaiRumus(input.value));
                    });
                    if (j.benar) {
                        var nb = document.getElementById('btn-berikutnya-tabel');
                        if (nb) { nb.classList.remove('hidden'); nb.classList.add('flex'); }
                    }
                    if (j.benar && j.pembahasan) {
                        var p = document.getElementById('pembahasan-tabel');
                        p.innerHTML = '<strong>Pembahasan:</strong> ';
                        p.appendChild(document.createTextNode(j.pembahasan));
                        p.className = 'mt-4 rounded-md border border-emerald-300 bg-emerald-50 px-4 py-4 text-[15px] text-emerald-950';
                    }
                }).catch(function () {
                    umpan.textContent = 'Koneksi bermasalah. Coba lagi.';
                    umpan.className = 'mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] font-semibold text-amber-950';
                }).finally(function () { btn.disabled = false; btn.textContent = 'Cek Jawaban'; });
            });
            document.getElementById('btn-petunjuk-tabel').addEventListener('click', function () {
                fetchTimeout(cfg.urlPetunjuk, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                    body: '{}'
                }).then(function (r) { return r.json(); }).then(function (j) {
                    tampilPetunjuk(document.getElementById('btn-petunjuk-tabel'), document.getElementById('petunjuk-tabel'), j);
                }).catch(function () {
                    var p = document.getElementById('petunjuk-tabel') || document.getElementById('petunjuk');
                    if (p) { p.textContent = 'Koneksi bermasalah. Coba lagi.'; p.className = 'mt-4 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] text-amber-950'; }
                });
            });
        })();
        
(function () {
    if (!document.getElementById('btn-cek')) return;
    var cfgEl = document.getElementById('latihan-config');
    if (!cfgEl) return;
    var cfg = JSON.parse(cfgEl.textContent);
    var dataSel = cfg.data;
    var input = document.getElementById('rumus');
    var fx = document.getElementById('rumus-fx');
    var tampil = document.getElementById('sel-target-tampil');
    var sementara = document.getElementById('hasil-sementara');
    var umpan = document.getElementById('umpan-balik');
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
            function fetchTimeout(url, opsi) {
                opsi = opsi || {};
                if (window.AbortController) {
                    var kontrol = new AbortController();
                    opsi.signal = kontrol.signal;
                    setTimeout(function () { kontrol.abort(); }, 15000);
                }
                return fetch(url, opsi).then(function (r) {
                    if (!r.ok) throw new Error('http ' + r.status);
                    return r;
                });
            }
            function bersihRumus(v) { return (v || '').replace(/[\u00A0\u2000-\u200B\u202F\u205F\u3000\uFEFF]/g, ' '); }
            function tampilPetunjuk(btn, p, j) {
                var lampu = '<svg aria-hidden="true" viewBox="0 0 24 24" class="mr-2 inline h-5 w-5 align-[-4px] text-amber-600" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-4 10c.8.7 1 1.5 1 3h6c0-1.5.2-2.3 1-3a6 6 0 0 0-4-10z"/></svg>';
                p.innerHTML = lampu + '<strong>Petunjuk ' + j.ke + ' dari ' + j.total + ':</strong> ';
                p.appendChild(document.createTextNode(j.petunjuk || ''));
                p.className = 'mt-4 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] text-amber-950';
                var tanda = document.getElementById('tanda-petunjuk');
                if (tanda) { tanda.classList.remove('hidden'); tanda.classList.add('inline-block'); }
                var jumlah = document.getElementById('jumlah-petunjuk');
                if (jumlah) jumlah.textContent = j.petunjuk_dipakai;
                if (j.habis) { btn.disabled = true; btn.textContent = 'Petunjuk Habis'; }
                else btn.textContent = 'Petunjuk Berikutnya (' + (j.ke + 1) + ' dari ' + j.total + ')';
            }


    function format(v) {
        if (typeof v === 'number') return v.toLocaleString('id-ID', {maximumFractionDigits: 2});
        return String(v);
    }
    // Penilai pratinjau sederhana: fungsi dasar + alamat sel + hitungan.
    function nilaiRumus(rumus) {
        rumus = rumus.trim();
        if (!rumus.startsWith('=')) return null;
        var s = rumus.slice(1).toUpperCase();
        try {
            s = s.replace(/(SUM|AVERAGE|MAX|MIN|COUNT)\s*\(\s*([A-Z]+\d+)\s*:\s*([A-Z]+\d+)\s*\)/g, function (_, fn, a, b) {
                var kolom = a.replace(/\d+/, ''), r1 = +a.replace(/\D+/g, ''), r2 = +b.replace(/\D+/g, '');
                var vals = [];
                for (var r = r1; r <= r2; r++) if (dataSel[kolom + r] !== undefined) vals.push(dataSel[kolom + r]);
                if (!vals.length) throw 0;
                if (fn === 'SUM') return '(' + vals.join('+') + ')';
                if (fn === 'AVERAGE') return '((' + vals.join('+') + ')/' + vals.length + ')';
                if (fn === 'MAX') return Math.max.apply(null, vals);
                if (fn === 'MIN') return Math.min.apply(null, vals);
                return vals.length;
            });
            s = s.replace(/COUNTIF\(([A-Z]+\d+):([A-Z]+\d+),"(>=|<=|<>|>|<|=)(-?[\d.,]+)"\)/g, function (_, a, b, op, batas) {
                var kolom = a.replace(/\d+/, ''), r1 = +a.replace(/\D+/g, ''), r2 = +b.replace(/\D+/g, '');
                var n = 0; batas = parseFloat(batas.replace(',', '.'));
                for (var r = r1; r <= r2; r++) {
                    var v = dataSel[kolom + r]; if (v === undefined) continue;
                    if (op === '>=' ? v >= batas : op === '<=' ? v <= batas : op === '<>' ? v !== batas :
                        op === '>' ? v > batas : op === '<' ? v < batas : v === batas) n++;
                }
                return n;
            });
            var m = s.match(/^IF\((.+?)(>=|<=|<>|>|<|=)(.+?),"([^"]*)","([^"]*)"\)$/);
            if (m) {
                var kiri = nilaiRumus('=' + m[1]), kanan = nilaiRumus('=' + m[3]);
                if (kiri === null || kanan === null) return null;
                var ok = m[2] === '>=' ? kiri >= kanan : m[2] === '<=' ? kiri <= kanan : m[2] === '<>' ? kiri !== kanan :
                    m[2] === '>' ? kiri > kanan : m[2] === '<' ? kiri < kanan : kiri === kanan;
                return ok ? m[4] : m[5];
            }
            s = s.replace(/([A-Z]+\d+)/g, function (_, sel) {
                if (dataSel[sel] === undefined) throw 0;
                return '(' + dataSel[sel] + ')';
            });
            s = s.replace(/(\d+(?:[.,]\d+)?)%/g, '($1/100)').replace(/,/g, '.');
            if (!/^[\d+\-*/(). ]+$/.test(s)) return null;
            var hasil = Function('"use strict";return(' + s + ')')();
            return (typeof hasil === 'number' && isFinite(hasil)) ? hasil : null;
        } catch (e) { return null; }
    }
    // Seperti spreadsheet asli: saat sel diedit, sel menampilkan rumus;
    // saat tidak diedit, sel menampilkan hasil jumlahnya (bukan tanda tanya).
    // Bilah fx selalu mencerminkan rumus.
    function tampilHasil(v) {
        if (v === null || v === undefined || document.activeElement === input) {
            tampil.className = 'pointer-events-none absolute inset-0 hidden items-center justify-end bg-[#FFF8D6] px-3 text-lg font-bold text-[#17663B]';
            return;
        }
        tampil.textContent = format(v);
        tampil.className = 'pointer-events-none absolute inset-0 flex items-center justify-end bg-[#FFF8D6] px-3 text-lg font-bold text-[#17663B]';
    }
    function pratinjau() {
        var v = nilaiRumus(input.value);
        sementara.textContent = v === null ? '—' : format(v);
        tampilHasil(v);
        return v;
    }
    input.addEventListener('input', function () { fx.value = input.value; pratinjau(); });
    fx.addEventListener('input', function () { input.value = fx.value; pratinjau(); });
    input.addEventListener('focus', function () { tampilHasil(null); });
    input.addEventListener('blur', pratinjau);
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); input.blur(); }
    });
    fx.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); fx.blur(); pratinjau(); }
    });
    pratinjau();

    document.getElementById('btn-reset').addEventListener('click', function () {
        input.value = ''; fx.value = ''; pratinjau(); input.focus();
        umpan.className = 'mt-5 hidden rounded-md border px-4 py-4 text-[15px]';
    });

    document.getElementById('btn-cek').addEventListener('click', function () {
        var btn = this; btn.disabled = true; btn.textContent = 'Memeriksa…'; setTimeout(function () { if (btn.disabled) { btn.disabled = false; btn.textContent = 'Cek Jawaban'; } }, 16000);
        fetchTimeout(cfg.urlCek, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: JSON.stringify({rumus: bersihRumus(input.value)})
        }).then(function (r) { return r.json(); }).then(function (j) {
            umpan.textContent = j.pesan || 'Terjadi kesalahan. Coba lagi.';
            umpan.className = 'mt-5 rounded-md border px-4 py-4 text-[15px] font-semibold ' +
                (j.benar ? 'border-emerald-300 bg-emerald-50 text-emerald-950'
                         : 'border-amber-300 bg-amber-50 text-amber-950');
            if (j.benar) {
                // Jawaban benar: sel target menampilkan jumlahnya, rumus tetap di bilah fx.
                if (document.activeElement) document.activeElement.blur();
                tampilHasil(j.hasil !== undefined ? j.hasil : nilaiRumus(input.value));
                sementara.textContent = j.hasil !== undefined ? format(j.hasil) : sementara.textContent;
            }
            if (j.benar) {
                var nb = document.getElementById('btn-berikutnya');
                if (nb) { nb.classList.remove('hidden'); nb.classList.add('flex'); }
            }
            if (j.benar && j.pembahasan) {
                var p = document.getElementById('pembahasan');
                p.innerHTML = '<strong>Pembahasan:</strong> ';
                p.appendChild(document.createTextNode(j.pembahasan));
                p.className = 'mt-4 rounded-md border border-emerald-300 bg-emerald-50 px-4 py-4 text-[15px] text-emerald-950';
            }
        }).catch(function () {
            umpan.textContent = 'Koneksi bermasalah. Coba lagi.';
            umpan.className = 'mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-4 text-[15px] font-semibold text-amber-950';
        }).finally(function () { btn.disabled = false; btn.textContent = 'Cek Jawaban'; });
    });

    document.getElementById('btn-petunjuk').addEventListener('click', function () {
        fetchTimeout(cfg.urlPetunjuk, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            body: '{}'
        }).then(function (r) { return r.json(); }).then(function (j) {
            tampilPetunjuk(document.getElementById('btn-petunjuk'), document.getElementById('petunjuk'), j);
        });
    });
})();


}
document.addEventListener('DOMContentLoaded', spInitLatihanSoal);
document.addEventListener('spensa:halaman', spInitLatihanSoal);
