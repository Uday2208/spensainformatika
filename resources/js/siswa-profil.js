// Profil siswa. Dipindah dari Blade siswa/profil (anti-slop tahap 19).
let compressedSiswaAvatarBlob = null;

function compressSiswaAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    compressedSiswaAvatarBlob = null;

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

                let srcX = 0, srcY = 0, srcSize = Math.min(img.width, img.height);
                if (img.width > img.height) {
                    srcX = (img.width - img.height) / 2;
                } else {
                    srcY = (img.height - img.width) / 2;
                }

                ctx.drawImage(img, srcX, srcY, srcSize, srcSize, 0, 0, targetSize, targetSize);

                canvas.toBlob(function(blob) {
                    if (blob && blob.size > 0) {
                        compressedSiswaAvatarBlob = blob;
                    }
                }, 'image/jpeg', 0.85);
            } catch (err) {
                compressedSiswaAvatarBlob = null;
            }
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function spInitProfilSiswa() {
    const profileForm = document.getElementById('siswaProfilForm');
    if (profileForm && !profileForm.dataset.spIkat) {
        profileForm.dataset.spIkat = '1';
        profileForm.addEventListener('submit', function(e) {
            const usernameInput = document.getElementById('siswaUsernameInput');
            const keterangan = document.getElementById('siswaProfilKeterangan');
            const adaPerubahan =
                (usernameInput && usernameInput.value.trim() !== usernameInput.dataset.usernameAwal) ||
                document.getElementById('password').value !== '' ||
                document.getElementById('siswaAvatarInput').files.length > 0;
            if (!adaPerubahan) {
                e.preventDefault();
                keterangan.textContent = 'Tidak ada perubahan data. Isi atau ubah data terlebih dahulu bila ingin menyimpan.';
                keterangan.className = 'text-xs font-semibold rounded-xl px-3 py-2 mt-3 bg-amber-50 border border-amber-200 text-amber-800';
                return;
            }
            if (usernameInput && usernameInput.value.trim() !== usernameInput.dataset.usernameAwal) {
                const yakin = confirm('Nama pengguna akan diganti menjadi "' + usernameInput.value.trim() + '". Masuk berikutnya wajib memakai nama pengguna baru ini. Catat nama pengguna baru agar tidak terkunci dari akun dan ujian. Lanjutkan?');
                if (!yakin) {
                    e.preventDefault();
                    return;
                }
            }
            const simpanBtn = document.getElementById('siswaSimpanBtn');
            if (simpanBtn) {
                simpanBtn.disabled = true;
                simpanBtn.innerText = 'Memproses...';
            }
            if (keterangan) {
                keterangan.textContent = 'Menyimpan data...';
                keterangan.className = 'text-xs font-semibold rounded-xl px-3 py-2 mt-3 bg-blue-50 border border-blue-200 text-blue-800';
            }
            if (compressedSiswaAvatarBlob) {
                e.preventDefault();
                const formData = new FormData(profileForm);
                formData.set('avatar', compressedSiswaAvatarBlob, 'avatar.jpg');

                const submitBtn = profileForm.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerText = 'Menyimpan...';
                }

                fetch(profileForm.action, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData,
                    redirect: 'manual'
                })
                .then(response => {
                    if (response.status === 200 || response.type === 'opaqueredirect' || response.status === 0) {
                        if (window.spensaMuatUlang) window.spensaMuatUlang(); else window.location.reload();
                    } else {
                        alert('Gagal menyimpan profil. Silakan coba lagi.');
                        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = 'Simpan Perubahan'; }
                    }
                })
                .catch(() => {
                    alert('Koneksi terputus. Silakan coba lagi.');
                    if (submitBtn) { submitBtn.disabled = false; submitBtn.innerText = 'Simpan Perubahan'; }
                });
            }
        });
    }
}
document.addEventListener('DOMContentLoaded', spInitProfilSiswa);
document.addEventListener('spensa:halaman', spInitProfilSiswa);

window.compressSiswaAvatar = compressSiswaAvatar;
