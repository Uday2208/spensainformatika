// Animasi siswa + pengaman fetch timeout. Dipindah dari partial
// animasi-siswa.blade.php (anti-slop tahap 17); CSS tetap di partial.
(function(){
  "use strict";
  var kurangi = false;
  try { kurangi = localStorage.getItem('sp-kurangi-animasi') === '1'; } catch(e){}
  if (kurangi) document.body.classList.add('sp-kurangi-animasi');
  var gerakOK = !kurangi && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Semua fetch diberi batas 45 detik agar tombol/status tidak stuck
     selamanya saat koneksi menggantung (ujian, profil, nilai, AI).
     Fetch yang sudah punya signal sendiri (Latihan Sheet) dihormati. */
  if (window.fetch && window.AbortController && !window.__spFetchTimeout) {
    window.__spFetchTimeout = true;
    var fetchAsli = window.fetch.bind(window);
    window.fetch = function(input, init) {
      init = init || {};
      if (init.signal) return fetchAsli(input, init);
      var ctrl = new AbortController();
      init.signal = ctrl.signal;
      var timer = setTimeout(function(){ ctrl.abort(); }, 45000);
      return fetchAsli(input, init).finally(function(){ clearTimeout(timer); });
    };
  }

  document.addEventListener('visibilitychange', function(){
    document.body.classList.toggle('sp-tab-sembunyi', document.hidden);
  });

  function spInitAnimasiHalaman(){
  /* Robot disentuh: lompat + kata semangat bergantian */
  var kata = ['Sedikit-sedikit jadi bisa.','Salah itu bagian dari belajar.','Fokus satu langkah dulu.','Kamu sudah sejauh ini, lanjut!','Bertanya itu berani.'];
  var kataKe = 0;
  document.querySelectorAll('[data-sp-robot-sentuh]:not([data-sp-ikat])').forEach(function(robot){
    robot.dataset.spIkat='1';
    function sapa(){
      if (gerakOK) {
        robot.classList.remove('sp-robot-lompat');
        void robot.offsetWidth;
        robot.classList.add('sp-robot-lompat');
      }
      var gelembung = document.getElementById('sp-gelembung-teks');
      if (gelembung) gelembung.textContent = kata[kataKe++ % kata.length];
    }
    robot.addEventListener('click', sapa);
    robot.addEventListener('keydown', function(e){ if(e.key==='Enter'||e.key===' '){ e.preventDefault(); sapa(); } });
  });

  /* Perayaan bintang singkat, maks 10 partikel lalu dibersihkan */
  function rayakan(el){
    if (!gerakOK || !el) return;
    var kini = Date.now();
    if (el.__spRayaTerakhir && kini - el.__spRayaTerakhir < 2000) return;
    el.__spRayaTerakhir = kini;
    el.classList.add('sp-raya');
    for (var i=0;i<10;i++){
      var b = document.createElement('span');
      b.className = 'sp-bintang';
      b.textContent = i % 3 === 0 ? '✦' : '★';
      b.style.color = i % 2 ? '#E8C547' : '#13B8A5';
      b.style.left = (18 + Math.random()*60) + '%';
      b.style.top = '40%';
      b.style.setProperty('--sp-dx', (Math.random()*130-65) + 'px');
      b.style.setProperty('--sp-dy', (-30-Math.random()*70) + 'px');
      el.appendChild(b);
      (function(x){ setTimeout(function(){ x.remove(); }, 1250); })(b);
    }
  }

  /* Banner sukses (tugas terkumpul, masukan terkirim, dll) */
  document.querySelectorAll('[data-sp-sukses]:not([data-sp-ikat])').forEach(function(el){
    el.dataset.spIkat='1';
    el.classList.add('sp-umpan-benar');
    rayakan(el);
  });

  /* Umpan balik Latihan Sheet: benar = pop + bintang, salah = goyang lembut */
  ['umpan-balik','umpan-balik-tabel'].forEach(function(id){
    var el = document.getElementById(id);
    if (!el || !window.MutationObserver || el.dataset.spIkat) return;
    el.dataset.spIkat='1';
    var terakhir = '';
    new MutationObserver(function(){
      /* Bintang perayaan ikut mengubah textContent: abaikan agar tidak
         memicu perayaan berulang tanpa henti yang membekukan halaman. */
      var teks = el.textContent.replace(/[★✦]/g, '').trim();
      if (!teks || teks === terakhir || el.classList.contains('hidden')) return;
      terakhir = teks;
      el.classList.remove('sp-umpan-benar','sp-umpan-salah');
      void el.offsetWidth;
      if (/^Benar/i.test(teks)) { el.classList.add('sp-umpan-benar'); rayakan(el); }
      else { el.classList.add('sp-umpan-salah'); }
    }).observe(el, {childList:true, characterData:true, subtree:true, attributes:true, attributeFilter:['class']});
  });

  }
  document.addEventListener('DOMContentLoaded', spInitAnimasiHalaman);
  document.addEventListener('spensa:halaman', spInitAnimasiHalaman);

  /* Robot berlari di atas menu bawah menuju menu yang dipilih.
     Posisi menu sebelumnya diingat (sessionStorage) agar saat halaman
     baru terbuka robot terlihat berlari dari menu lama ke menu aktif. */
  var navBawah = document.querySelector('.sp-bottom-nav');
  var robotMenu = document.getElementById('sp-robot-menu');
  if (navBawah && robotMenu) {
    var tautanMenu = Array.prototype.slice.call(navBawah.querySelectorAll('a'));
    function posisiMenu(a){ return a.offsetLeft + a.offsetWidth/2 - 18; }
    function pindahRobot(a, berlari){
      if (!a) return;
      var x = posisiMenu(a);
      var kini = parseFloat(robotMenu.getAttribute('data-x') || x);
      robotMenu.classList.toggle('sp-menghadap-kiri', x < kini - 2);
      robotMenu.setAttribute('data-x', x);
      if (berlari && gerakOK && Math.abs(x - kini) > 4) {
        robotMenu.classList.add('sp-robot-lari');
        setTimeout(function(){ robotMenu.classList.remove('sp-robot-lari'); }, 800);
      }
      robotMenu.style.transform = 'translateX(' + x + 'px)';
      robotMenu.classList.add('sp-robot-menu-tampil');
    }
    var aktif = navBawah.querySelector('a[aria-current="page"]') || tautanMenu[0];
    var indeksLama = null;
    try { indeksLama = sessionStorage.getItem('sp-menu-robot'); } catch(e){}
    var awal = (indeksLama !== null && tautanMenu[+indeksLama]) ? tautanMenu[+indeksLama] : aktif;
    robotMenu.style.transition = 'none';
    pindahRobot(awal, false);
    requestAnimationFrame(function(){ requestAnimationFrame(function(){
      robotMenu.style.transition = '';
      pindahRobot(aktif, true);
    });});
    tautanMenu.forEach(function(a, i){
      a.addEventListener('click', function(){
        a.classList.add('sp-menu-bergerak');
        try { sessionStorage.setItem('sp-menu-robot', String(tautanMenu.indexOf(aktif))); } catch(e){}
        pindahRobot(a, true);
      });
    });
    document.addEventListener('spensa:menu-aktif', function(){
      var aktifBaru = navBawah.querySelector('a[aria-current="page"]');
      if (aktifBaru) { aktif = aktifBaru; pindahRobot(aktifBaru, true); }
    });
    var ubahUkuran;
    window.addEventListener('resize', function(){
      clearTimeout(ubahUkuran);
      ubahUkuran = setTimeout(function(){
        robotMenu.style.transition = 'none';
        pindahRobot(navBawah.querySelector('a[aria-current="page"]') || aktif, false);
        robotMenu.style.transition = '';
      }, 150);
    });
  }

  function spInitFormSiswa(){
  /* Kirim formulir: robot berlari + "Mengirim…" (bukan logout/pencarian) */
  document.querySelectorAll('form:not([data-sp-ikat])').forEach(function(form){
    form.dataset.spIkat='1';
    var metode = (form.getAttribute('method') || 'get').toLowerCase();
    if (metode !== 'post' || form.id === 'logout-form' || form.hasAttribute('data-sp-tanpa-animasi-kirim')) return;
    form.addEventListener('submit', function(e){
      /* Tunda sesaat: bila handler lain membatalkan kirim (konfirmasi
         hapus dibatalkan, validasi, form AJAX Alpine), tombol TIDAK
         boleh dinonaktifkan — itu membuat halaman terasa freeze. */
      setTimeout(function(){
      if (e.defaultPrevented && !e.__spNav) return;
      var tombol = form.querySelector('button[type="submit"], button:not([type])');
      if (!tombol || tombol.disabled) return;
      if (form.hasAttribute('data-sp-pesawat') && gerakOK) {
        var pesawat = document.createElement('span');
        pesawat.className = 'sp-pesawat';
        pesawat.textContent = '✈';
        pesawat.style.color = '#17663B';
        var r = tombol.getBoundingClientRect();
        pesawat.style.left = (r.left + window.scrollX) + 'px';
        pesawat.style.top = (r.top + window.scrollY) + 'px';
        document.body.appendChild(pesawat);
        setTimeout(function(){ pesawat.remove(); }, 1100);
      }
      var labelAsli = tombol.innerHTML;
      tombol.disabled = true;
      tombol.innerHTML = '<span class="sp-kirim-robot sp-robot sp-robot-lari" aria-hidden="true">' +
        '<svg viewBox="0 0 96 96" fill="none"><rect x="22" y="20" width="52" height="42" rx="12" fill="#FFFBE8" stroke="#06472F" stroke-width="4"/>' +
        '<circle cx="38" cy="40" r="5" fill="#17365B"/><circle cx="58" cy="40" r="5" fill="#17365B"/>' +
        '<path d="M38 52 Q48 59 58 52" stroke="#17663B" stroke-width="4" stroke-linecap="round" fill="none"/>' +
        '<rect x="34" y="64" width="28" height="18" rx="7" fill="#17663B"/></svg></span>' +
        'Mengirim<span class="sp-titik-kapur"><span>.</span><span>.</span><span>.</span></span>';
      /* Jaga-jaga: hidupkan lagi bila halaman tidak berpindah (validasi gagal) */
      setTimeout(function(){ if (document.body.contains(tombol)) { tombol.disabled = false; tombol.innerHTML = labelAsli; } }, 15000);
      }, 0);
    });
  });

  /* Pilihan kurangi animasi di Profil */
  var saklar = document.getElementById('sp-saklar-animasi');
  if (saklar && !saklar.dataset.spIkat) {
    saklar.dataset.spIkat='1';
    saklar.checked = kurangi;
    saklar.addEventListener('change', function(){
      try { localStorage.setItem('sp-kurangi-animasi', saklar.checked ? '1' : '0'); } catch(e){}
      document.body.classList.toggle('sp-kurangi-animasi', saklar.checked);
    });
  }
  }
  document.addEventListener('DOMContentLoaded', spInitFormSiswa);
  document.addEventListener('spensa:halaman', spInitFormSiswa);
})();
