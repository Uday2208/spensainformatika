// Navigasi tanpa refresh penuh (permintaan Wahyu 19 Des 2026):
// klik menu, simpan, edit, hapus, filter, dan tampil data tidak lagi
// memuat ulang seluruh halaman — sidebar/header/menu bawah tetap diam,
// hanya isi #konten-isi yang berganti dengan animasi memuat halus
// seperti form login (bilah progres + isi muncul bertahap).
//
// Cara kerja: ambil HTML halaman tujuan dari server yang sama (route,
// controller, validasi, flash message tidak berubah), tukar isi konten,
// perbarui judul + tanda menu aktif, lalu inisialisasi ulang Alpine dan
// modul halaman lewat event 'spensa:halaman'.
//
// Fallback aman: tautan unduhan/export/backup, target _blank, logout,
// dan halaman tanpa #konten-isi (login/publik/sesi habis) tetap memakai
// navigasi biasa. Kirim form yang gagal jaringan TIDAK dikirim ulang
// (menghindari data dobel) — halaman dimuat ulang untuk melihat
// keadaan terakhir yang sebenarnya.
(function () {
    var konten = document.getElementById('konten');
    var isi = document.getElementById('konten-isi');
    // Halaman publik/login tanpa wadah AJAX: tetap beri umpan balik
    // seketika (menu aktif + bilah + pil) lalu navigasi biasa berjalan.
    if (!konten || !isi) {
        var bilahP = document.getElementById('sp-nav-bilah');
        var pilP = document.getElementById('sp-nav-pil');
        document.addEventListener('pointerdown', function (e) {
            var a = e.target.closest ? e.target.closest('a[href]') : null;
            if (a) a.classList.add('sp-menu-ditekan');
        }, true);
        document.addEventListener('click', function (e) {
            var a = e.target.closest ? e.target.closest('a[href]') : null;
            if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
            var href = a.getAttribute('href');
            if (!href || href.charAt(0) === '#') return;
            a.classList.add('sp-menu-ditekan');
            a.setAttribute('aria-busy', 'true');
            if (bilahP) bilahP.classList.add('sp-nav-bilah-jalan');
            if (pilP) pilP.classList.add('sp-nav-pil-tampil');
        }, true);
        window.addEventListener('pageshow', function () {
            if (bilahP) bilahP.classList.remove('sp-nav-bilah-jalan');
            if (pilP) pilP.classList.remove('sp-nav-pil-tampil');
            document.querySelectorAll('.sp-menu-ditekan').forEach(function (a) {
                a.classList.remove('sp-menu-ditekan'); a.removeAttribute('aria-busy');
            });
        });
        return;
    }
    if (!window.fetch || !window.history || !window.DOMParser) return;

    var urutan = 0;
    var requestAktif = 0; // indikator sembunyi hanya saat nol (Ajeng 1)
    var pengendali = null;
    var pewaktuBatas = null;
    var menuDitekan = null;
    var bilah = document.getElementById('sp-nav-bilah');
    var pil = document.getElementById('sp-nav-pil');

    function tampilSkeleton() {
        if (isi.querySelector(':scope > .sp-skeleton')) return;
        var sk = document.createElement('div');
        sk.className = 'sp-skeleton';
        sk.setAttribute('aria-hidden', 'true');
        sk.innerHTML = '<div class="sp-skeleton-judul"></div><div class="sp-skeleton-baris"></div><div class="sp-skeleton-baris"></div><div class="sp-skeleton-kartu"></div>';
        isi.insertBefore(sk, isi.firstChild);
        isi.classList.add('sp-nav-skeleton');
        isi.setAttribute('aria-busy', 'true');
    }
    function sembunyiSkeleton() {
        var sk = isi.querySelector(':scope > .sp-skeleton');
        if (sk) sk.remove();
        isi.classList.remove('sp-nav-skeleton');
        isi.removeAttribute('aria-busy');
    }
    function muatMulai() {
        requestAktif++;
        document.body.classList.add('sp-nav-memuat');
        isi.classList.remove('sp-nav-masuk');
        tampilSkeleton();
        if (bilah) bilah.classList.add('sp-nav-bilah-jalan');
        if (pil) pil.classList.add('sp-nav-pil-tampil');
    }
    // Dipanggil di finally tiap request: indikator hanya sembunyi
    // saat request bersamaan sudah nol.
    function muatSelesai() {
        requestAktif = Math.max(0, requestAktif - 1);
        if (requestAktif > 0) return;
        if (pewaktuBatas) { clearTimeout(pewaktuBatas); pewaktuBatas = null; }
        if (menuDitekan) { menuDitekan.classList.remove('sp-menu-ditekan'); menuDitekan.removeAttribute('aria-busy'); menuDitekan = null; }
        document.body.classList.remove('sp-nav-memuat');
        sembunyiSkeleton();
        isi.classList.add('sp-nav-masuk');
        if (bilah) bilah.classList.remove('sp-nav-bilah-jalan');
        if (pil) pil.classList.remove('sp-nav-pil-tampil');
        setTimeout(function () { isi.classList.remove('sp-nav-masuk'); }, 160);
    }
    function muatBersih() { requestAktif = 1; muatSelesai(); }

    function urlUnduhan(url) {
        return /\.(pdf|csv|xlsx|xls|zip|png|jpe?g|webp|svg|mp4)$/i.test(url.pathname)
            || /\/(export|export-csv|backup-database)(\/|$)/.test(url.pathname);
    }
    function layak(url) {
        return url.origin === window.location.origin
            && !urlUnduhan(url)
            && !/^\/(login|logout)(\/|$)/.test(url.pathname);
    }

    // Tanda menu aktif disalin dari halaman tujuan tanpa mengganti DOM
    // sidebar, agar dropdown Alpine yang terbuka tidak berkedip/reset.
    function salinTandaMenu(doc) {
        ['#sidebar-utama nav a, #sidebar-utama nav button', '.sp-bottom-nav a'].forEach(function (pemilih) {
            var kini = document.querySelectorAll(pemilih);
            var baru = doc.querySelectorAll(pemilih);
            if (kini.length !== baru.length) return;
            kini.forEach(function (el, i) {
                el.className = baru[i].className;
                if (baru[i].hasAttribute('aria-current')) el.setAttribute('aria-current', 'page');
                else el.removeAttribute('aria-current');
            });
        });
        // Dropdown yang memuat halaman tujuan dibuka bila masih tertutup.
        doc.querySelectorAll('#sidebar-utama [data-open="1"]').forEach(function (elBaru, i) {
            var semua = document.querySelectorAll('#sidebar-utama [data-open]');
            var el = null;
            semua.forEach(function (calon) {
                var tautanBaru = elBaru.querySelector('a');
                var tautan = calon.querySelector('a');
                if (tautan && tautanBaru && tautan.getAttribute('href') === tautanBaru.getAttribute('href')) el = calon;
            });
            if (el && window.Alpine && Alpine.$data) {
                try { Alpine.$data(el).open = true; } catch (e) { /* abaikan */ }
            }
        });
        // Robot menu bawah berlari ke menu aktif yang baru.
        document.dispatchEvent(new CustomEvent('spensa:menu-aktif'));
    }

    function tukarIsi(doc, urlAkhir) {
        isi.querySelectorAll('canvas').forEach(function (c) {
            try {
                var grafik = window.Chart && Chart.getChart(c);
                if (grafik) grafik.destroy();
            } catch (e) { /* abaikan */ }
        });
        if (window.Alpine && Alpine.destroyTree) Alpine.destroyTree(isi);
        var isiBaru = doc.getElementById('konten-isi');
        isi.innerHTML = isiBaru.innerHTML;
        isi.className = isiBaru.className;
        if (doc.title) document.title = doc.title;
        var judulBaru = doc.getElementById('judul-halaman');
        var judulKini = document.getElementById('judul-halaman');
        if (judulBaru && judulKini) judulKini.textContent = judulBaru.textContent;
        var csrfBaru = doc.querySelector('meta[name="csrf-token"]');
        var csrfKini = document.querySelector('meta[name="csrf-token"]');
        if (csrfBaru && csrfKini) csrfKini.setAttribute('content', csrfBaru.getAttribute('content'));
        var fotoBaru = doc.querySelector('header img');
        var fotoKini = document.querySelector('header img');
        if (fotoBaru && fotoKini) fotoKini.src = fotoBaru.src;
        salinTandaMenu(doc);
        if (window.Alpine && Alpine.initTree) Alpine.initTree(isi);
        document.dispatchEvent(new CustomEvent('spensa:halaman', { detail: { url: urlAkhir } }));
        konten.scrollTop = 0;
    }

    // Mengembalikan URL akhir, atau melempar {spFallback,url} / error.
    function ambil(url, opsi) {
        opsi = opsi || {};
        var id = ++urutan;
        if (pengendali) pengendali.abort();
        pengendali = window.AbortController ? new AbortController() : null;
        muatMulai();
        // Batas keras: indikator Memuat tidak boleh nyangkut (P1 Ajeng).
        // Lewat 20 detik permintaan dibatalkan dan indikator disembunyikan.
        if (pewaktuBatas) clearTimeout(pewaktuBatas);
        pewaktuBatas = setTimeout(function () {
            if (pengendali) pengendali.abort();
        }, 20000);
        var kepala = { 'Accept': 'text/html', 'X-Spensa-Nav': '1' };
        return fetch(url, {
            method: opsi.method || 'GET',
            body: opsi.body || null,
            headers: kepala,
            credentials: 'same-origin',
            redirect: 'follow',
            signal: pengendali ? pengendali.signal : undefined
        }).then(function (res) {
            var tipe = res.headers.get('content-type') || '';
            var lampiran = res.headers.get('content-disposition') || '';
            if (res.status === 419) throw { spSesiHabis: true };
            if (tipe.indexOf('text/html') === -1 || /attachment/i.test(lampiran)) {
                throw { spFallback: true, url: res.url || url };
            }
            return res.text().then(function (teks) {
                if (id !== urutan) return null;
                var doc = new DOMParser().parseFromString(teks, 'text/html');
                if (!doc.getElementById('konten-isi')) {
                    throw { spFallback: true, url: res.url || url };
                }
                tukarIsi(doc, res.url || url);
                return res.url || url;
            });
        }).catch(function (err) {
            if (err && err.name === 'AbortError') return null;
            throw err;
        }).finally(function () {
            // Terikat request sungguhan: selesai/gagal/batal semua lewat sini.
            if (id === urutan && pewaktuBatas) { clearTimeout(pewaktuBatas); pewaktuBatas = null; }
            muatSelesai();
        });
    }

    function tutupSidebarMobile() {
        if (window.Alpine && Alpine.$data) {
            try { Alpine.$data(document.body).sidebarOpen = false; } catch (e) { /* abaikan */ }
        }
    }

    // Dipakai modul lain (mis. pilihan filter data-navigasi-param).
    window.spensaNav = function (url) {
        return ambil(url).then(function (urlAkhir) {
            if (urlAkhir) history.pushState({ spNav: 1 }, '', urlAkhir);
        }).catch(function (err) {
            if (err && err.spSesiHabis) { window.location.reload(); return; }
            window.location.href = (err && err.url) || url;
        });
    };
    // Muat ulang isi halaman ini saja (pengganti location.reload).
    window.spensaMuatUlang = function () {
        return ambil(window.location.href).catch(function () { window.location.reload(); });
    };

    // Umpan balik <100ms: tandai menu sejak disentuh, sebelum klik tuntas.
    document.addEventListener('pointerdown', function (e) {
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (a && !a.hasAttribute('data-no-ajax')) a.classList.add('sp-menu-ditekan');
    }, true);

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('download') || a.hasAttribute('data-no-ajax') || a.hasAttribute('data-logout')) return;
        var href = a.getAttribute('href');
        if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return;
        var url;
        try { url = new URL(a.href, window.location.href); } catch (err) { return; }
        if (!layak(url)) return;
        // Tautan jangkar ke halaman yang sama: biarkan perilaku bawaan.
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
        e.preventDefault();
        // Umpan balik sentuh seketika: menu langsung tampak aktif (P1 Ajeng).
        if (menuDitekan) menuDitekan.classList.remove('sp-menu-ditekan');
        menuDitekan = a;
        a.classList.add('sp-menu-ditekan');
        a.setAttribute('aria-busy', 'true');
        tutupSidebarMobile();
        window.spensaNav(url.href);
    });

    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        var form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.id === 'logout-form' || form.id === 'avatarUploadForm') return;
        if (form.hasAttribute('data-no-ajax')) return;
        if (form.target && form.target !== '_self') return;
        var url;
        // Tombol dengan formaction (mis. Coba Sebagai Siswa) harus ke alamat tombol itu,
        // bukan action form utama, kalau tidak pratinjau malah menyimpan soal.
        // Wajib cek atributnya: tombol TANPA formaction, properti formAction-nya
        // berisi URL halaman ini (bukan action form), sehingga form unduh PDF/CSV
        // ikut ditelan AJAX dan tidak pernah terunduh (temuan Wahyu 20 Des 2026).
        var alamatForm = (e.submitter && e.submitter.hasAttribute('formaction') && e.submitter.formAction)
            || form.action || window.location.href;
        try { url = new URL(alamatForm, window.location.href); } catch (err) { return; }
        if (!layak(url)) return;

        var metode = (form.getAttribute('method') || 'get').toLowerCase();
        e.preventDefault();
        e.__spNav = true; // animasi tombol kirim siswa tetap jalan

        if (metode === 'get') {
            var params = new URLSearchParams();
            new FormData(form).forEach(function (nilai, kunci) {
                if (typeof nilai === 'string') params.append(kunci, nilai);
            });
            var tujuan = url.origin + url.pathname + (params.toString() ? '?' + params.toString() : '');
            window.spensaNav(tujuan);
            return;
        }

        var data = new FormData(form);
        var tombol = e.submitter || form.querySelector('button[type="submit"], button:not([type])');
        if (tombol && tombol.name && !data.has(tombol.name)) data.append(tombol.name, tombol.value || '');
        var labelAsli = tombol ? tombol.innerHTML : null;
        if (tombol && !tombol.disabled) {
            tombol.disabled = true;
            if (!document.querySelector('.sp-bottom-nav')) tombol.textContent = 'Memproses…';
        }
        ambil(url.href, { method: 'POST', body: data }).then(function (urlAkhir) {
            if (urlAkhir) history.pushState({ spNav: 1 }, '', urlAkhir);
        }).catch(function (err) {
            if (tombol && document.body.contains(tombol)) {
                tombol.disabled = false;
                if (labelAsli !== null) tombol.innerHTML = labelAsli;
            }
            if (err && err.spSesiHabis) {
                alert('Sesi kedaluwarsa. Halaman dimuat ulang, silakan kirim lagi.');
                window.location.reload();
                return;
            }
            if (err && err.spFallback) {
                // Server sudah memproses; jangan kirim ulang.
                window.location.href = err.url || window.location.href;
                return;
            }
            alert('Koneksi bermasalah. Halaman dimuat ulang untuk memastikan data terakhir, data tidak dikirim dua kali.');
            window.location.reload();
        });
    });

    // Kembali dari cache browser (bfcache): indikator wajib bersih.
    window.addEventListener('pageshow', function () { muatBersih(); });
    window.addEventListener('popstate', function () {
        ambil(window.location.href).catch(function (err) {
            if (err && err.spSesiHabis) { window.location.reload(); return; }
            window.location.href = (err && err.url) || window.location.href;
        });
    });
})();
