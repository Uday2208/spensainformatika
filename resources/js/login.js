// Login Robot Kapur. Dipindah dari Blade auth/login (anti-slop tahap 19).
(function () {
    var form = document.getElementById('login-form');
    var button = document.getElementById('login-submit');
    var label = document.getElementById('login-submit-label');
    var status = document.getElementById('login-status');
    var username = document.getElementById('username');
    var password = document.getElementById('password');
    var toggle = document.getElementById('rk-toggle-pw');
    var mascot = document.getElementById('rk-mascot');
    var bubble = document.getElementById('rk-bubble');
    var mouth = document.getElementById('rk-mouth');
    if (!form || !button) return;

    var board = document.getElementById('rk-board');
    var pupils = mascot ? mascot.querySelectorAll('.rk-pupil') : [];
    function gerakPupil(x, y) {
        pupils.forEach(function (pupil) {
            pupil.style.transform = 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px)';
        });
    }
    function pupilIkutiUsername() {
        if (!username) return;
        var panjang = Math.min(username.value.length, 18);
        /* Pupil menyapu kiri ke kanan mengikuti panjang ketikan,
           sambil menunduk melihat kolom username. */
        gerakPupil(-3 + (panjang / 18) * 6, 1.8);
    }
    function tandaiField(input) {
        var field = input.closest('.rk-field');
        if (!field) return;
        field.classList.toggle('is-filled', input.value.length > 0);
    }
    [username, password].forEach(function (input) {
        if (!input) return;
        tandaiField(input);
        input.addEventListener('focus', function () {
            var field = input.closest('.rk-field');
            if (field) field.classList.add('is-active');
        });
        input.addEventListener('blur', function () {
            var field = input.closest('.rk-field');
            if (field) field.classList.remove('is-active');
            tandaiField(input);
        });
        input.addEventListener('input', function () { tandaiField(input); });
    });
    var goyangTerakhir = 0;
    function goyangSalah() {
        if (!board) return;
        var kini = Date.now();
        if (kini - goyangTerakhir < 600) return;
        goyangTerakhir = kini;
        board.classList.remove('rk-shake');
        void board.offsetWidth;
        board.classList.add('rk-shake');
        setTimeout(function () { board.classList.remove('rk-shake'); }, 550);
    }
    var errorBox = document.getElementById('rk-error');
    function reaksiSalah(pesan) {
        if (mouth) mouth.setAttribute('d', 'M54 88 Q66 78 78 88');
        if (bubble) bubble.textContent = 'Hmm, belum cocok. Coba lagi ya.';
        if (errorBox && pesan) { errorBox.textContent = pesan; errorBox.hidden = false; }
        if (board) {
            board.classList.remove('rk-no');
            void board.offsetWidth;
            board.classList.add('rk-no');
            setTimeout(function () { board.classList.remove('rk-no'); }, 800);
        }
        goyangSalah();
    }
    if (form.dataset.adaError === '1') {
        reaksiSalah(null);
        if (bubble) bubble.textContent = 'Tidak apa-apa, periksa lagi pelan-pelan.';
    }
    form.addEventListener('invalid', goyangSalah, true);

    if (toggle && password) {
        toggle.addEventListener('click', function () {
            var show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            toggle.textContent = show ? 'Sembunyi' : 'Lihat';
            toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Lihat password');
            if (mascot) mascot.classList.toggle('rk-peek', show);
            password.focus();
        });
    }
    if (password && mascot) {
        password.addEventListener('focus', function () {
            gerakPupil(0, 0);
            mascot.classList.remove('rk-look');
            mascot.classList.add('rk-cover');
            if (board) { board.classList.remove('rk-point-user', 'rk-yes'); board.classList.add('rk-point-pass'); }
            if (bubble) bubble.textContent = 'Aku tutup mata, passwordmu rahasia.';
        });
        password.addEventListener('blur', function () {
            mascot.classList.remove('rk-cover', 'rk-peek');
            if (board) board.classList.remove('rk-point-pass');
            if (bubble) bubble.textContent = 'Sudah selesai? Yuk masuk!';
        });
    }
    if (username && mascot) {
        username.addEventListener('focus', function () {
            mascot.classList.add('rk-look');
            pupilIkutiUsername();
            if (board) { board.classList.remove('rk-point-pass', 'rk-yes'); board.classList.add('rk-point-user'); }
            if (bubble) bubble.textContent = username.value.trim()
                ? 'Halo, ' + username.value.trim() + '! Lanjut ke password ya.'
                : 'Tulis username / NISN kamu di sini.';
        });
        username.addEventListener('blur', function () {
            mascot.classList.remove('rk-look');
            gerakPupil(0, 0);
            if (board) board.classList.remove('rk-point-user');
        });
        username.addEventListener('input', function () {
            pupilIkutiUsername();
            if (username.value.trim()) {
                if (bubble) bubble.textContent = 'Halo, ' + username.value.trim() + '! Lanjut ke password ya.';
            }
        });
    }

    var robot = document.getElementById('login-robot');
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var submitting = false;
    var slowTimer = null;
    var unlockTimer = null;
    var robotFrame = null;
    /* Robot melintasi tombol dari kiri ke kanan selama proses login.
       Awal proses ia berlari cepat; bila login lambat (>2,5 detik)
       kecepatannya turun menjadi berjalan. Di ujung kanan ia berbalik
       arah (tetap di dalam tombol) selama proses masih berjalan.
       Hanya transform yang digerakkan, pointer-events tetap none. */
    function startRobot() {
        if (!robot || reduceMotion) return;
        stopRobot();
        var travel = Math.max(0, button.clientWidth - 62);
        if (travel <= 0) return;
        var x = 0;
        var dir = 1;
        var start = null;
        var last = null;
        function frame() {
            if (!submitting) return;
            var now = performance.now();
            if (start === null) { start = now; last = now; }
            var dt = Math.min(64, now - last);
            last = now;
            var elapsed = now - start;
            /* Lari: lintasan penuh ~1,4 detik. Berjalan: ~4,5 detik. */
            var speed = travel / (elapsed > 2500 ? 4500 : 1400);
            x += dir * speed * dt;
            if (x >= travel) { x = travel; dir = -1; }
            if (x <= 0) { x = 0; dir = 1; }
            robot.style.transform = 'translateY(-50%) translateX(' + x.toFixed(1) + 'px) scaleX(' + dir + ')';
        }
        robotFrame = window.setInterval(frame, 16);
    }
    function stopRobot() {
        if (robotFrame !== null) { window.clearInterval(robotFrame); robotFrame = null; }
        if (robot) robot.style.transform = '';
    }
    function lock() {
        submitting = true;
        button.disabled = true;
        button.setAttribute('aria-disabled', 'true');
        form.setAttribute('aria-busy', 'true');
        /* Robot berlari di awal proses; bila login lambat (>2,5 detik)
           gerakannya melambat menjadi berjalan. */
        button.classList.add('is-processing');
        button.classList.remove('is-slow');
        startRobot();
        slowTimer = setTimeout(function () {
            if (submitting) button.classList.add('is-slow');
        }, 2500);
        if (label) label.textContent = 'Memproses...';
        if (status) status.textContent = 'Memproses login, mohon tunggu.';
        form.querySelectorAll('input').forEach(function (input) { input.readOnly = true; });
        if (toggle) toggle.disabled = true;
        /* Pengaman: bila server/koneksi menggantung, tombol hidup lagi. */
        unlockTimer = setTimeout(function () { if (submitting) unlock(); }, 20000);
    }
    function unlock() {
        submitting = false;
        stopRobot();
        if (slowTimer) { clearTimeout(slowTimer); slowTimer = null; }
        if (unlockTimer) { clearTimeout(unlockTimer); unlockTimer = null; }
        button.disabled = false;
        button.removeAttribute('aria-disabled');
        button.classList.remove('is-processing', 'is-slow');
        form.removeAttribute('aria-busy');
        if (label) label.textContent = 'Masuk Kelas';
        if (status) status.textContent = '';
        form.querySelectorAll('input').forEach(function (input) { input.readOnly = false; });
        if (toggle) toggle.disabled = false;
    }
    form.addEventListener('submit', function (event) {
        if (submitting) { event.preventDefault(); return; }
        if (!form.checkValidity()) return;
        if (!window.fetch || !window.FormData) { lock(); return; }
        event.preventDefault();
        lock();
        if (errorBox) errorBox.hidden = true;
        if (board) board.classList.remove('rk-no', 'rk-yes');
        if (bubble) bubble.textContent = 'Sebentar, aku periksa...';
        var batal = window.AbortController ? new AbortController() : null;
        var batasWaktu = batal ? setTimeout(function () { batal.abort(); }, 20000) : null;
        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: batal ? batal.signal : undefined
        }).then(function (respons) {
            if (batasWaktu) clearTimeout(batasWaktu);
            if (respons.status === 419) { window.location.reload(); return null; }
            return respons.json().catch(function () { return null; }).then(function (data) {
                return { status: respons.status, data: data };
            });
        }).then(function (hasil) {
            if (!hasil) return;
            if (hasil.status >= 200 && hasil.status < 300 && hasil.data && hasil.data.ok) {
                /* Berhasil menurut server: robot lompat + jempol, lalu dashboard. */
                if (board) board.classList.remove('rk-point-user', 'rk-point-pass');
                if (mascot) mascot.classList.remove('rk-cover', 'rk-peek');
                stopRobot();
                button.classList.remove('is-processing', 'is-slow');
                if (board) board.classList.add('rk-yes');
                if (mouth) mouth.setAttribute('d', 'M54 82 Q66 92 78 82');
                if (bubble) bubble.textContent = 'Berhasil! Selamat masuk kelas' + (hasil.data.nama ? ', ' + hasil.data.nama : '') + '!';
                if (label) label.textContent = 'Berhasil!';
                if (status) status.textContent = 'Login berhasil, menuju beranda.';
                setTimeout(function () {
                    window.location.assign(hasil.data.redirect || '/');
                }, reduceMotion ? 150 : 950);
                return;
            }
            unlock();
            var pesan = (hasil.data && hasil.data.message) || 'Nama pengguna atau kata sandi salah.';
            if (password) password.value = '';
            reaksiSalah(pesan);
            if (password) password.focus();
            if (bubble) bubble.textContent = 'Hmm, belum cocok. Coba lagi ya.';
        }).catch(function () {
            if (batasWaktu) clearTimeout(batasWaktu);
            unlock();
            reaksiSalah('Koneksi bermasalah. Periksa internet lalu coba lagi.');
        });
    });
    form.addEventListener('keydown', function (event) {
        if (submitting && event.key === 'Enter') event.preventDefault();
    });
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) unlock();
    });
})();
