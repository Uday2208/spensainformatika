// Script halaman yang dulu inline di Blade (anti-slop CSP tahap 22).
// Semua diguard keberadaan elemen/config agar aman dimuat di semua halaman.


if ('serviceWorker' in navigator) {
  window.addEventListener('load', function () {
    navigator.serviceWorker.register('/sw.js').catch(function () {});
  });
}

function spInitHalamanUmum(){
 document.querySelectorAll("div.overflow-x-auto > table").forEach(function(tb){
  var wrap=tb.parentElement;
  var ths=tb.querySelectorAll("thead th");
  ths.forEach(function(th,i){ if(/aksi/i.test(th.textContent)){ th.classList.add("sp-aksi"); tb.querySelectorAll("tbody tr").forEach(function(tr){ if(tr.children[i]) tr.children[i].classList.add("sp-aksi"); }); }});
  if(!tb.classList.contains("sp-nilai-ringkas")&&!tb.classList.contains("sp-guru-ringkas")&&!tb.classList.contains("sp-tabel-kartu")&&(ths.length>4 || wrap.scrollWidth>wrap.clientWidth+8) && window.innerWidth<1024 && !wrap.previousElementSibling?.classList.contains("sp-geser-hint")){
   var h=document.createElement("p"); h.className="sp-geser-hint"; h.textContent="Geser tabel ke samping untuk kolom lain \u2192"; wrap.parentNode.insertBefore(h,wrap);
   wrap.addEventListener("scroll",function(){ if(wrap.scrollLeft>24) h.style.display="none"; },{passive:true});
  }
 });
 document.querySelectorAll("div").forEach(function(d){ if(!d.children.length && !d.textContent.replace(/[\u200d\ufe0f\s]/g,"") && /w-(9|10|12|14|16)/.test(d.className) && d.className.includes("items-center") && d.className.includes("justify-center")){ d.innerHTML='<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.25v11.5m0-11.5C10.5 4.75 8 4 5.5 4H4v13.5h1.5c2.5 0 5 .75 6.5 2.25m0-13.5c1.5-1.5 4-2.25 6.5-2.25H20v13.5h-1.5c-2.5 0-5 .75-6.5 2.25"/></svg>'; }});
 document.querySelectorAll("button").forEach(function(b){ if(!b.children.length && !b.textContent.replace(/[\u200d\ufe0f\s]/g,"")){ b.textContent="\u00d7"; b.setAttribute("aria-label","Tutup"); }});
 document.querySelectorAll("a[title]").forEach(function(a){ if(!a.children.length && !a.textContent.replace(/[\u200d\ufe0f\s]/g,"")){ a.innerHTML="&times;"; a.setAttribute("aria-label",a.title); }});
}
function spInitVoices(){var box=document.querySelector('.sp-voices');if(!box)return;function toggle(){box.classList.toggle('sp-voices-paused')}box.addEventListener('click',toggle);box.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();toggle()}})}

function spInitPembaruanDatabase() {
                var form = document.getElementById('form-pembaruan-database');
                var btn = document.getElementById('btn-pembaruan-database');
                var hint = document.getElementById('hint-pembaruan-database');
                if (!form || !btn || !hint) return;
                var armed = false, sent = false;
                form.addEventListener('submit', function (e) {
                    if (sent) { e.preventDefault(); return; }
                    if (!armed) {
                        e.preventDefault();
                        armed = true;
                        btn.textContent = 'Ya, Jalankan Sekarang';
                        hint.classList.remove('hidden');
                        return;
                    }
                    sent = true;
                    btn.disabled = true;
                    btn.textContent = 'Memproses pembaruan...';
                    hint.textContent = 'Sedang membuat tabel. Jangan tutup halaman ini.';
                });
            }
            

function spInitLogoIdentitas() {
    // Runtime server (Vercel) tidak punya ekstensi GD, jadi logo tidak
    // bisa dikecilkan di server. Kecilkan di browser sebelum kirim:
    // gambar ulang ke canvas maks 384px sebagai PNG (transparansi tetap),
    // turun bertahap sampai <= 45 KB. Bila gagal, kirim file asli —
    // server menyimpan ke kolom LONGTEXT sehingga tetap berhasil.
    var form = document.getElementById('form-identitas');
    if (!form) return;
    var sudahDikecilkan = false;
    form.addEventListener('submit', function (e) {
        if (sudahDikecilkan) return;
        var input = form.querySelector('input[name="app_logo"]');
        var file = input && input.files && input.files[0];
        if (!file || file.size <= 60 * 1024) return;
        e.preventDefault();
        var kirimAsli = function () { sudahDikecilkan = true; form.submit(); };
        var url = URL.createObjectURL(file);
        var img = new Image();
        img.onload = function () {
            URL.revokeObjectURL(url);
            var ukuran = [384, 320, 256, 192, 160, 128];
            var coba = function (i) {
                if (i >= ukuran.length) { kirimAsli(); return; }
                var maks = ukuran[i];
                var skala = Math.min(1, maks / Math.max(img.naturalWidth, img.naturalHeight));
                var canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(img.naturalWidth * skala));
                canvas.height = Math.max(1, Math.round(img.naturalHeight * skala));
                var ctx = canvas.getContext('2d');
                if (!ctx) { kirimAsli(); return; }
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function (blob) {
                    if (!blob) { kirimAsli(); return; }
                    if (blob.size > 45 * 1024 && i < ukuran.length - 1) { coba(i + 1); return; }
                    try {
                        var dt = new DataTransfer();
                        dt.items.add(new File([blob], 'logo-sekolah.png', { type: 'image/png' }));
                        input.files = dt.files;
                    } catch (err) { /* kirim asli bila DataTransfer tidak didukung */ }
                    sudahDikecilkan = true;
                    form.submit();
                }, 'image/png');
            };
            coba(0);
        };
        img.onerror = function () { URL.revokeObjectURL(url); kirimAsli(); };
        img.src = url;
    });
}

    const colorMap = {
        hadir:  'text-emerald-700 bg-emerald-50 border-emerald-300',
        sakit:  'text-amber-700 bg-amber-50 border-amber-300',
        izin:   'text-blue-700 bg-blue-50 border-blue-300',
        dispen: 'text-purple-700 bg-purple-50 border-purple-300',
        alpha:  'text-red-700 bg-red-50 border-red-300',
    };
    const allClasses = Object.values(colorMap).join(' ').split(' ');

    function updateRowColor(select) {
        const val = select.value;
        // reset then apply
        allClasses.forEach(c => select.classList.remove(c));
        if (colorMap[val]) {
            colorMap[val].split(' ').forEach(c => select.classList.add(c));
        }
    }

    function setAll(status) {
        document.querySelectorAll('.absensi-select').forEach(select => {
            select.value = status;
            updateRowColor(select);
        });
    }

    // Init colors on load
    function spInitAbsensiWarna() {
        document.querySelectorAll('.absensi-select').forEach(select => {
            updateRowColor(select);
        });
    }
window.setAll = setAll;
window.updateRowColor = updateRowColor;

    function spInitChartGuru() {
        const elChart = document.getElementById('absensiChart');
        if (elChart && 'IntersectionObserver' in window && !elChart.dataset.spChartSiap) {
            elChart.dataset.spChartSiap = '1';
            new IntersectionObserver((e, o) => { if (e[0].isIntersecting) { o.disconnect(); spGambarChartGuru(); } }, { rootMargin: '120px' }).observe(elChart);
            return;
        }
        spGambarChartGuru();
    }
    async function spGambarChartGuru() {
        const elChart = document.getElementById('absensiChart');
        const cfgChartEl = document.getElementById('guru-chart-config');
        if (!elChart || !cfgChartEl) return;
        const Chart = await window.spMuatChart();
        if (Chart.getChart && Chart.getChart(elChart)) return;
        const cfgChart = JSON.parse(cfgChartEl.textContent);
        const ctx = elChart.getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: cfgChart.labels,
                datasets: [{
                    label: 'Kehadiran (%)',
                    data: cfgChart.data,
                    backgroundColor: function(context) {
                        const value = context.dataset.data[context.dataIndex];
                        if (value >= 90) return 'rgba(16, 185, 129, 0.85)';
                        if (value >= 75) return 'rgba(59, 130, 246, 0.85)';
                        if (value >= 50) return 'rgba(245, 158, 11, 0.85)';
                        return value === 0 ? 'rgba(203, 213, 225, 0.6)' : 'rgba(239, 68, 68, 0.85)';
                    },
                    borderRadius: 8,
                    borderSkipped: false,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ctx.parsed.y === 0 ? 'Tidak ada data' : `Kehadiran: ${ctx.parsed.y}%`
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: { callback: v => v + '%', font: { size: 10 } },
                        grid: { color: 'rgba(0,0,0,0.04)' }
                    },
                    x: {
                        ticks: { font: { size: 10 }, maxRotation: 45, minRotation: 0, autoSkip: true, maxTicksLimit: 7 },
                        grid: { display: false }
                    }
                }
            }
        });
    }

function wkHitung() {
    const c = {hadir:0, sakit:0, izin:0, dispen:0, alpha:0};
    document.querySelectorAll('#wkForm .wk-select').forEach(r => c[r.value]++);
    const tidak = c.sakit + c.izin + c.dispen + c.alpha;
    document.getElementById('wkRingkasan').textContent =
        'H ' + c.hadir + (tidak ? ' · S' + c.sakit + ' I' + c.izin + ' D' + c.dispen + ' A' + c.alpha : ' · semua hadir');
}
function semuaHadirWali() {
    document.querySelectorAll('#wkForm .wk-select').forEach(r => r.value = 'hadir');
    wkHitung();
}
function spInitWaliKelas() {
var wkForm = document.getElementById('wkForm');
if (wkForm && !wkForm.dataset.spIkat) {
wkForm.dataset.spIkat = '1';
wkForm.addEventListener('change', wkHitung);
document.getElementById('wkCari').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase(); let tampil = 0;
    document.querySelectorAll('.wk-row').forEach(row => {
        const cocok = !q || row.dataset.nama.includes(q);
        row.style.display = cocok ? '' : 'none'; if (cocok) tampil++;
    });
    document.getElementById('wkKosong').classList.toggle('hidden', tampil > 0);
});
wkHitung();
}
}
window.semuaHadirWali = semuaHadirWali;

let detailPresensi = {};
function spInitDetailPresensi() {
    const el = document.getElementById('detail-presensi-config');
    try { detailPresensi = el ? JSON.parse(el.textContent) : {}; } catch (e) { detailPresensi = {}; }
}
function bukaDetailPresensi(id) {
    const d = detailPresensi[id]; if (!d) return;
    document.getElementById('popupNamaSiswa').textContent = d.nama;
    const bagian = [['Sakit', d.sakit], ['Izin', d.izin], ['Alpha', d.alpha]].filter(([, v]) => v.length);
    // Nama dan hari ditampilkan sebagai teks (textContent), bukan HTML,
    // agar nama siswa tidak bisa menjalankan script (XSS popup presensi).
    const isi = document.getElementById('popupIsiPresensi');
    isi.replaceChildren();
    if (!bagian.length) {
        const p = document.createElement('p');
        p.textContent = 'Siswa ini, ' + d.nama + ', selalu hadir. Tidak ada hari sakit, izin, maupun alpha.';
        isi.appendChild(p);
    } else {
        bagian.forEach(([judul, hari]) => {
            const div = document.createElement('div');
            const p = document.createElement('p');
            p.className = 'font-bold';
            p.textContent = judul + ' (' + hari.length + ' hari)';
            const ul = document.createElement('ul');
            ul.className = 'list-disc ml-5';
            hari.forEach(h => { const li = document.createElement('li'); li.textContent = h; ul.appendChild(li); });
            div.append(p, ul);
            isi.appendChild(div);
        });
    }
    const p = document.getElementById('popupDetailPresensi'); p.classList.remove('hidden'); p.classList.add('flex');
}
function tutupDetailPresensi() { const p = document.getElementById('popupDetailPresensi'); p.classList.add('hidden'); p.classList.remove('flex'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupDetailPresensi(); });
window.bukaDetailPresensi = bukaDetailPresensi;
window.tutupDetailPresensi = tutupDetailPresensi;

// Komponen koreksi AI (aiKoreksiItem/aiKoreksiDetailItem) kini di alpine-components.js.


function spInitBukaFormLipat() {
    document.querySelectorAll('[data-buka-form-lipat]').forEach(function (a) {
        if (a.dataset.bukaFormLipatSiap) return;
        a.dataset.bukaFormLipatSiap = '1';
        a.addEventListener('click', function () {
            var form = document.querySelector('.sp-guru-form-lipat');
            if (form) form.open = true;
        });
    });
}

function spInitCetakOtomatis() {
    if (document.querySelector('[data-auto-print]')) {
        setTimeout(() => window.print(), 300);
    }
}
// Inisialisasi ulang setelah navigasi tanpa refresh (nav-ajax.js).
function spInitHalaman() {
    spInitHalamanUmum(); spInitVoices(); spInitPembaruanDatabase();
    spInitLogoIdentitas(); spInitAbsensiWarna(); spInitChartGuru();
    spInitWaliKelas(); spInitDetailPresensi(); spInitCetakOtomatis(); spInitBukaFormLipat();
}
document.addEventListener('DOMContentLoaded', spInitHalaman);
document.addEventListener('spensa:halaman', spInitHalaman);
