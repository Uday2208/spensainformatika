// JS layout aplikasi — diekstrak dari layouts/app.blade.php (anti-slop tahap 5).
     function handleAvatarUpload(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];
        const textLabel = document.getElementById('avatarUploadText');

        if (!file.type.match(/^image\/(jpeg|png|jpg|webp)$/)) {
            alert('Format file tidak didukung. Gunakan format JPG, PNG, atau WebP.');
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
                        window.location.reload();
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
                    alert('Gagal memproses gambar di browser.');
                    if (textLabel) textLabel.innerText = 'Pilih Foto';
                    input.value = '';
                }
            };
            img.onerror = function() {
                alert('File yang dipilih bukan gambar yang valid.');
                if (textLabel) textLabel.innerText = 'Pilih Foto';
                input.value = '';
            };
            img.src = e.target.result;
        };
        reader.onerror = function() {
            alert('Gagal membaca file dari perangkat.');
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
        .filter(function (d) { return d.offsetParent !== null; }).pop();
    if (!dialog) return;
    if (e.key === 'Escape') {
        var tutup = dialog.querySelector('[aria-label="Tutup"], [aria-label="Tutup menu"]');
        if (tutup) tutup.click();
        return;
    }
    if (e.key !== 'Tab') return;
    var fokus = Array.prototype.slice.call(dialog.querySelectorAll(
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'))
        .filter(function (el) { return el.offsetParent !== null; });
    if (!fokus.length) return;
    var pertama = fokus[0], terakhir = fokus[fokus.length - 1];
    if (e.shiftKey && document.activeElement === pertama) { e.preventDefault(); terakhir.focus(); }
    else if (!e.shiftKey && document.activeElement === terakhir) { e.preventDefault(); pertama.focus(); }
});

window.handleAvatarUpload = handleAvatarUpload;
