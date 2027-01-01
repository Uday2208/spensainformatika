// JS layout aplikasi — diekstrak dari layouts/app.blade.php (anti-slop tahap 5).
     function handleAvatarUpload(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const textLabel = document.getElementById('avatarUploadText');

        if (!file.type.match(/^image\/(jpeg|png|jpg|webp)$/)) {
            alert('Format berkas tidak didukung. Gunakan format JPG, PNG, atau WebP.');
            input.value = '';
            return;
        }

        if (textLabel) textLabel.innerText = 'Mengompres...';

        const sendCompressedBlob = (blob) => {
            if (textLabel) textLabel.innerText = 'Menyimpan...';

            const formData = new FormData();
            formData.append('_token', document.querySelector('meta[name="csrf-token"]').content);
            formData.append('avatar', blob, 'avatar.jpg');

            fetch('/app/avatar', {
                method: 'POST',
                headers: { 
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (textLabel) textLabel.innerText = 'Berhasil!';
                    setTimeout(() => {
                        // Tanpa refresh penuh: perbarui foto di header/modal,
                        // tutup modal, muat ulang isi halaman saja.
                        var adaFoto = false;
                        if (data.avatar_url) {
                            document.querySelectorAll('header img, #avatarUploadForm img').forEach(function (img) {
                                img.src = data.avatar_url; adaFoto = true;
                            });
                        }
                        if (!adaFoto || !window.spensaMuatUlang) { window.location.reload(); return; }
                        if (window.Alpine && Alpine.$data) {
                            try { Alpine.$data(document.body).avatarModalOpen = false; } catch (e) {}
                        }
                        if (textLabel) textLabel.innerText = 'Pilih Foto';
                        input.value = '';
                        window.spensaMuatUlang();
                    }, 500);
                } else {
                    alert(data.message || 'Gagal menyimpan foto profil.');
                    if (textLabel) textLabel.innerText = 'Pilih Foto';
                    input.value = '';
                }
            })
            .catch(err => {
                // Fallback reload jika respon redirect
                window.location.reload();
            });
        };

        // Micro-Square Compression: 150x150px (hanya ~10KB - 15KB)
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = new Image();
            img.onload = function() {
                try {
                    const canvas = document.createElement('canvas');
                    const targetSize = 150;
                    canvas.width = targetSize;
                    canvas.height = targetSize;
                    const ctx = canvas.getContext('2d');

                    // Center Crop square
                    let srcX = 0, srcY = 0, srcSize = Math.min(img.width, img.height);
                    if (img.width > img.height) {
                        srcX = (img.width - img.height) / 2;
                    } else {
                        srcY = (img.height - img.width) / 2;
                    }

                    ctx.drawImage(img, srcX, srcY, srcSize, srcSize, 0, 0, targetSize, targetSize);

                    canvas.toBlob(function(blob) {
                        if (blob && blob.size > 0) {
                            sendCompressedBlob(blob);
                        } else {
                            alert('Gagal memproses gambar. Silakan coba lagi.');
                            if (textLabel) textLabel.innerText = 'Pilih Foto';
                            input.value = '';
                        }
                    }, 'image/jpeg', 0.85);
                } catch (err) {
                    alert('Gagal memproses gambar di peramban.');
                    if (textLabel) textLabel.innerText = 'Pilih Foto';
                    input.value = '';
                }
            };
            img.onerror = function() {
                alert('Berkas yang dipilih bukan gambar yang valid.');
                if (textLabel) textLabel.innerText = 'Pilih Foto';
                input.value = '';
            };
            img.src = e.target.result;
        };
        reader.onerror = function() {
            alert('Gagal membaca berkas dari perangkat.');
            if (textLabel) textLabel.innerText = 'Pilih Foto';
            input.value = '';
        };
        reader.readAsDataURL(file);
    }
 
// Tombol lihat/sembunyikan kata sandi untuk semua kolom password.
(function () {
    var mata = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>';
    var mataCoret = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a13.2 13.2 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.5 13.5 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>';
    function pasang(input) {
        if (input.dataset.tombolMata) return;
        input.dataset.tombolMata = '1';
        var bungkus = document.createElement('span');
        bungkus.style.cssText = 'position:relative;display:block;width:100%';
        input.parentNode.insertBefore(bungkus, input);
        bungkus.appendChild(input);
        input.style.paddingRight = '2.75rem';
        var tombol = document.createElement('button');
        tombol.type = 'button';
        tombol.innerHTML = mata;
        tombol.title = 'Lihat kata sandi';
        tombol.setAttribute('aria-label', 'Lihat kata sandi');
        tombol.style.cssText = 'position:absolute;right:0.35rem;top:50%;transform:translateY(-50%);display:flex;align-items:center;justify-content:center;width:2.25rem;height:2.25rem;border:0;background:transparent;color:#64748b;cursor:pointer;padding:0';
        tombol.addEventListener('click', function () {
            var terlihat = input.type === 'text';
            input.type = terlihat ? 'password' : 'text';
            tombol.innerHTML = terlihat ? mata : mataCoret;
            tombol.title = terlihat ? 'Lihat kata sandi' : 'Sembunyikan kata sandi';
            tombol.setAttribute('aria-label', tombol.title);
            input.focus();
        });
        bungkus.appendChild(tombol);
    }
    function pindai() {
        document.querySelectorAll('input[type="password"]').forEach(pasang);
    }
    pindai();
    /* Hanya pindai bila simpul baru benar-benar memuat kolom password,
       agar perubahan DOM lain (animasi, ketikan) tidak memicu pindaian
       seluruh halaman berulang-ulang. */
    var terjadwal = false;
    new MutationObserver(function (mutasi) {
        if (terjadwal) return;
        var perlu = mutasi.some(function (m) {
            return Array.prototype.some.call(m.addedNodes, function (n) {
                return n.nodeType === 1 && (n.matches('input[type="password"]') ||
                    (n.querySelector && n.querySelector('input[type="password"]')));
            });
        });
        if (!perlu) return;
        terjadwal = true;
        setTimeout(function () { terjadwal = false; pindai(); }, 50);
    }).observe(document.body, { childList: true, subtree: true });
})();
// Pengunci fokus modal (audit butir 41): Tab berputar di dalam dialog
// yang sedang tampil (aria-modal), Escape menutup lewat tombol tutup
// pertama bila ada.
document.addEventListener('keydown', function (e) {
    var dialog = Array.prototype.slice.call(document.querySelectorAll('[aria-modal="true"]'))
        .filter(function (d) { var s=getComputedStyle(d); return s.display!=='none'&&s.visibility!=='hidden'&&d.getClientRects().length; }).pop();
    if (!dialog) return;
    if (e.key === 'Escape') {
        var tutup = dialog.querySelector('[aria-label="Tutup"], [aria-label="Tutup menu"]');
        if (tutup) tutup.click();
        return;
    }
    if (e.key !== 'Tab') return;
    var fokus = Array.prototype.slice.call(dialog.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter(function (el) { var s=getComputedStyle(el); return s.display!=='none'&&s.visibility!=='hidden'&&el.getClientRects().length; });
    if (!fokus.length) return;
    var pertama = fokus[0], terakhir = fokus[fokus.length - 1];
    if (e.shiftKey && document.activeElement === pertama) { e.preventDefault(); terakhir.focus(); }
    else if (!e.shiftKey && document.activeElement === terakhir) { e.preventDefault(); pertama.focus(); }
});

window.handleAvatarUpload = handleAvatarUpload;
// Fokus masuk modal saat dialog tampil (audit aksesibilitas).
(function(){var terakhir=null;new MutationObserver(function(){
 var d=Array.prototype.slice.call(document.querySelectorAll('[aria-modal="true"]')).filter(function(x){var s=getComputedStyle(x);return s.display!=='none'&&x.getClientRects().length;}).pop();
 if(d&&d!==terakhir){terakhir=d;var f=d.querySelector('input:not([type=hidden]):not([disabled]),select:not([disabled]),textarea:not([disabled]),button:not([disabled]),a[href]');if(f)setTimeout(function(){f.focus();},30);}
 if(!d)terakhir=null;
}).observe(document.body,{attributes:true,attributeFilter:['style','class'],subtree:true});})();

// Delegasi aksi tanpa handler inline (anti-slop CSP tahap 21):
// Blade memakai data-confirm/data-autosubmit/data-aksi/dll, bukan
// onsubmit/onclick/onchange, agar 'unsafe-inline' bisa dihapus kelak.
(function () {
    function panggil(nama, arg, el) {
        var fn = window[nama];
        if (typeof fn !== 'function') return;
        if (arg === undefined) fn(el);
        else if (arg === 'true') fn(true);
        else if (/^-?\d+$/.test(arg)) fn(parseInt(arg, 10));
        else fn(arg);
    }
    // Konfirmasi sebelum kirim: batal = preventDefault, handler animasi
    // kirim memeriksa defaultPrevented sehingga tombol tidak terkunci.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        var pesan = form.getAttribute('data-confirm');
        if (pesan !== null && !window.confirm(pesan)) { e.preventDefault(); return; }
        var fn = form.getAttribute('data-confirm-fn');
        if (fn && typeof window[fn] === 'function' && !window[fn]()) e.preventDefault();
    }, true);
    document.addEventListener('change', function (e) {
        var el = e.target;
        if (el.hasAttribute && el.hasAttribute('data-autosubmit') && el.form) { if (el.form.requestSubmit) el.form.requestSubmit(); else el.form.submit(); }
        var ubah = el.getAttribute && el.getAttribute('data-aksi-ubah');
        if (ubah) panggil(ubah, undefined, el);
        var param = el.getAttribute && el.getAttribute('data-navigasi-param');
        if (param) {
            var url = el.getAttribute('data-navigasi-url') || window.location.pathname;
            var tujuan = el.value ? url + '?' + param + '=' + encodeURIComponent(el.value) : url;
            if (window.spensaNav) window.spensaNav(tujuan); else window.location.href = tujuan;
        }
    });
    document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-aksi],[data-dialog-buka],[data-dialog-tutup],[data-logout]');
        if (!el) return;
        if (el.hasAttribute('data-logout')) {
            e.preventDefault();
            var f = document.getElementById('logout-form');
            if (f) f.submit();
            return;
        }
        var buka = el.getAttribute('data-dialog-buka');
        if (buka) { var d = document.getElementById(buka); if (d && d.showModal) d.showModal(); return; }
        var tutup = el.getAttribute('data-dialog-tutup');
        if (tutup) { var d2 = document.getElementById(tutup); if (d2 && d2.close) d2.close(); return; }
        // Popup latar: hanya bila klik tepat pada latar, bukan isinya.
        if (el.hasAttribute('data-aksi-latar') && e.target !== el) return;
        panggil(el.getAttribute('data-aksi'), el.getAttribute('data-aksi-arg') ?? undefined, el);
    });
    // Gambar gagal muat: sembunyikan/hapus tanpa onerror inline.
    document.addEventListener('error', function (e) {
        var el = e.target;
        if (!(el instanceof HTMLImageElement)) return;
        var mode = el.getAttribute('data-img-error');
        if (mode === 'hide') el.style.display = 'none';
        else if (mode === 'remove') el.remove();
    }, true);
})();

// Nilai gaya dinamis dari server lewat data-* (CSP style-src 'self'
// tanpa 'unsafe-inline': atribut style= dilarang, CSSOM dari JS boleh).
(function () {
    function terapkan() {
        document.querySelectorAll('[data-bar-persen]').forEach(function (el) {
            var n = parseFloat(el.getAttribute('data-bar-persen'));
            el.style.width = (isNaN(n) ? 0 : Math.max(0, Math.min(100, n))) + '%';
        });
        document.querySelectorAll('[data-durasi-animasi]').forEach(function (el) {
            var n = parseFloat(el.getAttribute('data-durasi-animasi'));
            if (!isNaN(n) && n > 0) el.style.animationDuration = n + 's';
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', terapkan);
    else terapkan();
    document.addEventListener('spensa:halaman', terapkan);
})();
