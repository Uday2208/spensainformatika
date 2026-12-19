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
    if (form.dataset.adaError === '1') {
        if (mouth) mouth.setAttribute('d', 'M54 88 Q66 78 78 88');
        if (bubble) bubble.textContent = 'Tidak apa-apa, periksa lagi pelan-pelan.';
        goyangSalah();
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
            if (bubble) bubble.textContent = 'Aku tutup mata, kata sandimu rahasia.';
        });
        password.addEventListener('blur', function () {
            mascot.classList.remove('rk-cover', 'rk-peek');
            if (bubble) bubble.textContent = 'Sudah selesai? Yuk masuk!';
        });
    }
    if (username && mascot) {
        username.addEventListener('focus', function () {
            mascot.classList.add('rk-look');
            pupilIkutiUsername();
            if (bubble) bubble.textContent = 'Tulis username atau NISN kamu, aku lihat.';
        });
        username.addEventListener('blur', function () {
            mascot.classList.remove('rk-look');
            gerakPupil(0, 0);
        });
        username.addEventListener('input', function () {
            pupilIkutiUsername();
            if (username.value.trim().length >= 6) {
                mascot.classList.add('rk-wave');
                if (bubble) bubble.textContent = 'Bagus! Tinggal kata sandinya.';
                setTimeout(function () { mascot.classList.remove('rk-wave'); }, 2100);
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
        lock();
    });
    form.addEventListener('keydown', function (event) {
        if (submitting && event.key === 'Enter') event.preventDefault();
    });
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) unlock();
    });
})();
