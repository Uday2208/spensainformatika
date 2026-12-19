{{--
    Animasi dashboard siswa Paket A+B+C.
    Ringan: CSS/SVG murni tanpa library, hanya transform & opacity,
    durasi pendek, berhenti saat tab tidak aktif, hormat reduced-motion
    dan pilihan "Kurangi animasi" siswa (localStorage sp-kurangi-animasi).
--}}
<style>
/* ---------- Robot Kapur ---------- */
.sp-robot{display:inline-block;line-height:0;will-change:transform}
.sp-robot svg{width:100%;height:100%;overflow:visible}
.sp-robot .sp-robot-mata{transform-origin:48px 40px;animation:sp-kedip 4.6s infinite}
.sp-robot .sp-robot-tangan-kanan{transform-origin:62px 68px}
.sp-robot-sambut{animation:sp-masuk .7s ease-out both}
.sp-robot-sambut .sp-robot-tangan-kanan{animation:sp-lambai .55s ease-in-out .5s 4}
.sp-robot-diam{animation:sp-napas 3.2s ease-in-out infinite}
.sp-robot-lompat{animation:sp-lompat .55s ease-in-out}
.sp-robot-lari .sp-robot-kaki-kiri{animation:sp-langkah .28s ease-in-out infinite alternate;transform-origin:42px 82px}
.sp-robot-lari .sp-robot-kaki-kanan{animation:sp-langkah .28s ease-in-out infinite alternate-reverse;transform-origin:54px 82px}
.sp-robot-lari{animation:sp-goyang-lari .28s ease-in-out infinite alternate}
[data-sp-robot-sentuh]{cursor:pointer;border-radius:9999px}
[data-sp-robot-sentuh]:focus-visible{outline:3px solid #E8C547;outline-offset:3px}
@keyframes sp-kedip{0%,92%,100%{transform:scaleY(1)}95%{transform:scaleY(.08)}}
@keyframes sp-lambai{0%,100%{transform:rotate(0)}50%{transform:rotate(-26deg)}}
@keyframes sp-masuk{from{opacity:0;transform:translateX(-26px)}to{opacity:1;transform:translateX(0)}}
@keyframes sp-napas{0%,100%{transform:translateY(0)}50%{transform:translateY(-3px)}}
@keyframes sp-lompat{0%,100%{transform:translateY(0) scale(1)}40%{transform:translateY(-14px) scale(1.04)}70%{transform:translateY(0) scale(.97)}}
@keyframes sp-langkah{from{transform:rotate(-24deg)}to{transform:rotate(24deg)}}
@keyframes sp-goyang-lari{from{transform:translateY(0) rotate(-2deg)}to{transform:translateY(-4px) rotate(2deg)}}

/* ---------- Gelembung kata ---------- */
.sp-gelembung{position:relative;animation:sp-pop .45s ease-out .45s both}
.sp-gelembung::before{content:"";position:absolute;left:-7px;top:22px;border:7px solid transparent;border-right-color:#FFFBE8;border-left:0}
@keyframes sp-pop{from{opacity:0;transform:scale(.85) translateY(6px)}to{opacity:1;transform:scale(1) translateY(0)}}

/* ---------- Robot berlari ke menu terpilih ---------- */
/* Menu bawah WAJIB fixed di bawah: jangan pakai position:relative,
   itu menimpa class fixed Tailwind dan membuat menu meregang
   menutupi seluruh layar (temuan Wahyu 19 Des). Robot absolute
   tetap menempel karena nav fixed adalah containing block-nya. */
.sp-bottom-nav{position:fixed!important;left:0;right:0;bottom:0;top:auto;height:auto;max-height:calc(72px + env(safe-area-inset-bottom))}
.sp-robot-menu{position:absolute;top:-30px;left:0;width:36px;height:36px;pointer-events:none;z-index:5;opacity:0;transition:transform .75s cubic-bezier(.45,.05,.35,1),opacity .2s ease;will-change:transform}
.sp-robot-menu.sp-robot-menu-tampil{opacity:1}
.sp-robot-menu .sp-robot{width:36px;height:36px}
.sp-robot-menu.sp-menghadap-kiri .sp-robot{transform:scaleX(-1)}
.sp-centang-gambar path{stroke-dasharray:26;stroke-dashoffset:26;animation:sp-gambar .5s ease-out .25s forwards}
@keyframes sp-gambar{to{stroke-dashoffset:0}}

/* ---------- Perayaan & umpan balik ---------- */
.sp-raya{position:relative}
.sp-bintang,.sp-pesawat,.sp-robot-menu{pointer-events:none!important}
.sp-bintang{position:absolute;pointer-events:none;font-size:15px;line-height:1;animation:sp-bintang-terbang 1.1s ease-out both;z-index:5}
@keyframes sp-bintang-terbang{0%{opacity:1;transform:translate(0,0) scale(.6) rotate(0)}100%{opacity:0;transform:translate(var(--sp-dx),var(--sp-dy)) scale(1.15) rotate(140deg)}}
.sp-umpan-benar{animation:sp-pop .35s ease-out both}
.sp-umpan-salah{animation:sp-goyang-lembut .35s ease-in-out both}
@keyframes sp-goyang-lembut{0%,100%{transform:translateX(0)}30%{transform:translateX(-4px)}65%{transform:translateX(4px)}}

/* ---------- Menu bawah ---------- */
.sp-bottom-nav a svg{transition:transform .25s ease}
.sp-bottom-nav a:active svg,.sp-bottom-nav a.sp-menu-bergerak svg{animation:sp-menu-lompat .4s ease-in-out}
.sp-bottom-nav a[aria-current="page"] svg{transform:translateY(-2px) scale(1.12)}
@keyframes sp-menu-lompat{0%,100%{transform:translateY(0) scale(1)}45%{transform:translateY(-6px) scale(1.18) rotate(-5deg)}}

/* ---------- Kehadiran: stempel & rangkaian ---------- */
.sp-stempel{animation:sp-stempel-tekan .55s cubic-bezier(.2,1.4,.4,1) .3s both}
@keyframes sp-stempel-tekan{from{opacity:0;transform:scale(1.9) rotate(-9deg)}to{opacity:1;transform:scale(1) rotate(-2deg)}}
.sp-api{animation:sp-api-goyang 1.6s ease-in-out infinite;transform-origin:50% 90%}
@keyframes sp-api-goyang{0%,100%{transform:scale(1) rotate(-3deg)}50%{transform:scale(1.12) rotate(3deg)}}

/* ---------- Progres & lencana ---------- */
.sp-progres-isi{transform-origin:left center;animation:sp-progres-isi 1s cubic-bezier(.3,.7,.3,1) .2s both}
@keyframes sp-progres-isi{from{transform:scaleX(0)}to{transform:scaleX(1)}}
.sp-lencana{animation:sp-pop .5s ease-out both}
.sp-lencana-kilau{position:relative;overflow:hidden}
.sp-lencana-kilau::after{content:"";position:absolute;top:0;bottom:0;width:38%;left:-45%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.65),transparent);animation:sp-kilau 1.1s ease-out .5s both}
@keyframes sp-kilau{to{left:115%}}

/* ---------- Keadaan kosong & kartu ---------- */
.sp-kosong-ikon{animation:sp-melayang 3s ease-in-out infinite}
@keyframes sp-melayang{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
.sp-kartu{transition:transform .22s ease,box-shadow .22s ease}
.sp-kartu:hover,.sp-kartu:focus-within{transform:translateY(-4px)}
.sp-kartu:active{transform:translateY(-1px) scale(.99)}
.sp-lencana-baru{animation:sp-pop .4s ease-out both}
.sp-jam-dekat{animation:sp-goyang-lembut .5s ease-in-out 1s 2}

/* ---------- Kirim: robot berlari & pesawat kertas ---------- */
.sp-kirim-robot{display:inline-block;width:26px;height:26px;vertical-align:-7px;margin-right:6px}
.sp-titik-kapur span{display:inline-block;animation:sp-titik 1s ease-in-out infinite}
.sp-titik-kapur span:nth-child(2){animation-delay:.18s}
.sp-titik-kapur span:nth-child(3){animation-delay:.36s}
@keyframes sp-titik{0%,100%{opacity:.25;transform:translateY(0)}50%{opacity:1;transform:translateY(-3px)}}
.sp-pesawat{position:absolute;pointer-events:none;font-size:26px;line-height:1;z-index:20;animation:sp-pesawat-terbang 1s ease-in both}
@keyframes sp-pesawat-terbang{0%{opacity:1;transform:translate(0,0) rotate(0)}100%{opacity:0;transform:translate(190px,-130px) rotate(24deg)}}

/* ---------- Latar papan tulis halus ---------- */
.sp-papan{position:relative;overflow:hidden}
.sp-papan-bintang{position:absolute;color:#FFF18A;opacity:.5;pointer-events:none;animation:sp-kelip 5s ease-in-out infinite}
@keyframes sp-kelip{0%,100%{opacity:.15;transform:scale(.8)}50%{opacity:.65;transform:scale(1.1)}}

/* ---------- Berhenti saat tab tidak aktif ---------- */
body.sp-tab-sembunyi .sp-robot *,body.sp-tab-sembunyi .sp-robot,
body.sp-tab-sembunyi .sp-papan-bintang,body.sp-tab-sembunyi .sp-kosong-ikon,


/* ---------- Kurangi animasi: pilihan siswa / sistem ---------- */
@media (prefers-reduced-motion: reduce){
  .sp-robot,.sp-robot *,.sp-gelembung,.sp-stempel,.sp-api,.sp-progres-isi,.sp-lencana,.sp-lencana-kilau::after,
  .sp-kosong-ikon,.sp-papan-bintang,.sp-jam-dekat,.sp-centang-gambar path,
  .sp-bottom-nav a:active svg{animation:none!important}
  .sp-robot-menu{transition:none}
  .sp-centang-gambar path{stroke-dashoffset:0}
  .sp-kartu{transition:none}
}
body.sp-kurangi-animasi .sp-robot,body.sp-kurangi-animasi .sp-robot *,
body.sp-kurangi-animasi .sp-gelembung,
body.sp-kurangi-animasi .sp-stempel,body.sp-kurangi-animasi .sp-api,
body.sp-kurangi-animasi .sp-progres-isi,body.sp-kurangi-animasi .sp-lencana,
body.sp-kurangi-animasi .sp-lencana-kilau::after,body.sp-kurangi-animasi .sp-kosong-ikon,
body.sp-kurangi-animasi .sp-papan-bintang,body.sp-kurangi-animasi .sp-jam-dekat,
body.sp-kurangi-animasi .sp-centang-gambar path{animation:none!important}
body.sp-kurangi-animasi .sp-robot-menu{transition:none}
body.sp-kurangi-animasi .sp-centang-gambar path{stroke-dashoffset:0}
</style>

