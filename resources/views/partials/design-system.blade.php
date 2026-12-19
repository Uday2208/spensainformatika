{{-- Sistem desain SPENSA Informatika.
     Identitas: papan tulis hijau login, navy pendukung, kuning kapur, krem baca.
     Dipakai layout publik dan layout aplikasi agar konsisten. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">
<style>
    :root {
        --color-primary: #17663B;
        --color-primary-dark: #06472F;
        --color-secondary: #17365B;
        --color-accent: #FFF18A;
        --color-orange: #A84B0B;
        --color-cream: #FFFBE8;
        --color-white: #FFFFFF;
        --color-teal: #13B8A5;
        --sp-navy: var(--color-primary);
        --sp-navy-deep: var(--color-primary-dark);
        --sp-blue: var(--color-secondary);
        --sp-kunyit: var(--color-orange);
        --sp-paper: var(--color-cream);
        --sp-ink: #1C2E24;
        --sp-muted: #52665A;
        --sp-line: #DDE4D6;
    }

    html { scroll-behavior: smooth; }
    body {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        background-color: var(--sp-paper);
        color: var(--sp-ink);
        font-size: 15px;
        line-height: 1.55;
    }
    h1, h2, h3 { letter-spacing: -0.015em; }
    .sp-serif { font-family: 'Source Serif 4', Georgia, serif; }

    ::selection { background: var(--color-accent); color: var(--color-primary-dark); }

    /* --- Komponen bersama --- */
    .sp-section-label {
        font-size: 13px; font-weight: 700; color: var(--sp-kunyit);
    }
    .sp-solid-navy { background-color: var(--sp-navy); }
    .sp-solid-blue { background-color: var(--sp-blue); }
    .sp-solid-soft { background-color: #EDF5EE; }
    .sp-solid-green { background-color: var(--color-primary); }
    .sp-solid-cream { background-color: var(--color-cream); }
    .sp-solid-warm { background-color: #FFF8D6; }
    .sp-radius-lg { border-radius: 14px; }
    .sp-shadow { box-shadow: 0 1px 2px rgba(6,71,47,.07), 0 10px 28px -14px rgba(6,71,47,.28); }
    .sp-skip {
        position: absolute; left: -9999px; top: 0; z-index: 100;
        background: var(--sp-navy); color: #fff; padding: .75rem 1rem; font-weight: 700;
    }
    .sp-skip:focus { left: 0; }
    .sp-rule { border-top: 3px double var(--sp-navy); }
    .sp-card {
        background: #fff; border: 1px solid var(--sp-line);
        border-radius: 12px;
        transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }
    a.sp-card:hover, .sp-card-hover:hover {
        border-color: #B7DBC2; transform: translateY(-2px);
        box-shadow: 0 10px 26px -16px rgba(6,71,47,.35);
    }
    .sp-btn {
        display: inline-flex; align-items: center; gap: .5rem;
        background: var(--color-primary); color: #fff; font-weight: 700;
        font-size: 14px; padding: .65rem 1.25rem; border-radius: 9px;
        border-bottom: 3px solid var(--color-primary-dark);
        transition: background .15s ease, transform .12s ease;
    }
    .sp-btn:hover { background: var(--color-primary-dark); }
    .sp-btn:active { transform: translateY(1px); border-bottom-width: 2px; }
    .sp-btn-accent {
        background: var(--color-accent); color: var(--color-primary-dark);
        border-bottom-color: #E8C547;
    }
    .sp-btn-accent:hover { background: #FFEC6B; }

    /* Placeholder gambar artikel: pola garis buku tulis, bukan foto stok */
    .sp-thumb-empty {
        background:
            repeating-linear-gradient(to bottom, transparent 0 27px, rgba(6,71,47,.10) 27px 28px),
            #F3EFD8;
        display: flex; align-items: center; justify-content: center;
    }
    .sp-thumb-empty span {
        font-family: 'Source Serif 4', Georgia, serif;
        font-size: 56px; font-weight: 700; color: rgba(6,71,47,.35);
        line-height: 1;
    }

    /* --- Tabel akademik: seperti buku nilai, bukan kartu --- */
    table thead th {
        font-size: 11px; letter-spacing: .08em;
        text-transform: uppercase; color: var(--sp-muted);
        border-bottom: 2px solid var(--color-primary);
        background: transparent;
    }
    table tbody tr { border-bottom: 1px solid #E7EAD9; }
    table tbody tr:hover { background: var(--color-cream); }

    /* --- Form --- */
    input, select, textarea { font-family: inherit; }
    input:focus, select:focus, textarea:focus {
        outline: 3px solid rgba(19,184,165,.30);
        outline-offset: 0; border-color: var(--color-primary);
    }

    /* --- Sidebar aplikasi --- */
    .sp-sidebar { background: var(--color-primary-dark); }
    .sp-sidebar nav p { color: #B7DBC2; }
    .sp-sidebar nav a { transition: background-color .16s ease, color .16s ease, transform .16s ease; }
    .sp-sidebar nav a:hover { transform: translateX(2px); }

    /* ============================================================
       TAHAP 2 — KOMPATIBILITAS SEGALA DEVICE (360 s.d. 1440+)
       Berlaku semua view: publik, login, admin, guru, siswa.
       ============================================================ */
    *, *::before, *::after { box-sizing: border-box; }
    html { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; }
    body {
        overflow-x: clip;
        font-size: clamp(14.5px, 14px + .18vw, 16px);
    }
    img, video, canvas, svg, iframe { max-width: 100%; }
    img, video { height: auto; }
    .h-screen { height: 100dvh; }
    .min-h-screen { min-height: 100dvh; }
    .grid > *, .flex > * { min-width: 0; }
    p, li, td, th, h1, h2, h3, h4 { overflow-wrap: break-word; }
    main h1 { font-size: clamp(1.25rem, 1.05rem + 1.2vw, 1.75rem); line-height: 1.2; }
    main h2 { line-height: 1.25; }
    :focus-visible { outline: 3px solid rgba(19,184,165,.55); outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
    }

    /* --- Target sentuh minimum 44px --- */
    button, [role="button"], input[type="submit"], input[type="button"],
    a.sp-btn, .btn-compact {
        min-height: 44px;
    }
    a[class*="px-"][class*="py-"] {
        min-height: 44px; display: inline-flex; align-items: center;
    }
    nav a, .sp-sidebar a { min-height: 44px; }
    input[type="checkbox"], input[type="radio"] {
        width: 20px; height: 20px; flex-shrink: 0; accent-color: var(--color-primary);
    }
    label:has(> input[type="checkbox"]), label:has(> input[type="radio"]) {
        min-height: 44px; display: inline-flex; align-items: center; gap: .5rem; cursor: pointer;
    }

    /* --- Form: 16px di HP cegah zoom otomatis iOS, tinggi sentuh 44 --- */
    .input-compact, .btn-compact { border-radius: 8px; }
    input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]),
    select, textarea { min-height: 44px; max-width: 100%; }
    textarea { min-height: 96px; }
    @media (max-width: 767px) {
        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        select, textarea { font-size: 16px; }
        main form input:not([type="checkbox"]):not([type="radio"]):not([type="file"]):not([type="hidden"]),
        main form select, main form textarea { width: 100%; }
        main table input, main table select { width: auto; min-width: 64px; }
        main form .flex { flex-wrap: wrap; }
    }

    /* --- Tabel akademik: scroll horizontal jelas, header & kolom nama lengket --- */
    div.overflow-x-auto:has(> table) {
        overflow-x: auto; -webkit-overflow-scrolling: touch;
        overscroll-behavior-x: contain; scrollbar-width: thin;
        background:
            linear-gradient(to right, #fff 30%, rgba(255,255,255,0)) left / 32px 100% no-repeat local,
            linear-gradient(to left, #fff 30%, rgba(255,255,255,0)) right / 32px 100% no-repeat local,
            radial-gradient(farthest-side at 0 50%, rgba(6,71,47,.18), transparent) left / 14px 100% no-repeat scroll,
            radial-gradient(farthest-side at 100% 50%, rgba(6,71,47,.18), transparent) right / 14px 100% no-repeat scroll;
    }
    div.overflow-x-auto > table { border-collapse: separate; border-spacing: 0; }
    div.overflow-x-auto > table thead th {
        position: sticky; top: 0; z-index: 5;
        background: var(--sp-paper);
    }
    @media (max-width: 1023px) {
        div.overflow-x-auto > table th:first-child,
        div.overflow-x-auto > table td:first-child {
            position: sticky; left: 0; z-index: 4; background: #fff;
            box-shadow: 6px 0 8px -6px rgba(6,71,47,.25);
        }
        div.overflow-x-auto > table thead th:first-child { z-index: 6; background: var(--sp-paper); }
        table th, table td { padding-left: .65rem; padding-right: .65rem; }
    }

    /* --- Kolom aksi tabel: lengket kanan, selalu terlihat tanpa geser --- */
    div.overflow-x-auto > table th.sp-aksi,
    div.overflow-x-auto > table td.sp-aksi {
        position: sticky; right: 0; z-index: 4;
        width: 1%; white-space: nowrap;
        background: #fff;
        box-shadow: -6px 0 8px -6px rgba(6,71,47,.35);
        border-left: 1px solid #e2e8f0;
    }
    div.overflow-x-auto > table thead th.sp-aksi { z-index: 6; background: var(--sp-paper); }
    div.overflow-x-auto > table tbody tr:hover td.sp-aksi { background: #f8fafc; }
    td.sp-aksi form { margin: 0; }
    .sp-btn-aksi {
        display: inline-flex; align-items: center; justify-content: center;
        /* Target sentuh 44px (audit butir 41), sebelumnya 36px. */
        width: 44px; height: 44px; min-height: 44px; min-width: 44px; padding: 0;
        border: 1.5px solid; border-radius: 8px; line-height: 1;
        cursor: pointer; transition: background-color .15s ease, color .15s ease;
    }
    .sp-btn-aksi svg { width: 18px; height: 18px; flex-shrink: 0; }
    .sp-table-guru { min-width: 640px; }
    .sp-col-tgl { display: none; }
    @media (min-width: 1024px) { .sp-col-tgl { display: table-cell; } }
    .sp-btn-aksi-kelas { color: #065f46; background: #ecfdf5; border-color: #6ee7b7; }
    .sp-btn-aksi-kelas:hover { color: #064e3b; background: #d1fae5; }
    .sp-btn-aksi-reset { color: #92400e; background: #fffbeb; border-color: #fcd34d; }
    .sp-btn-aksi-reset:hover { color: #78350f; background: #fef3c7; }
    .sp-btn-aksi-ubah { color: #1e40af; background: #eff6ff; border-color: #93c5fd; }
    .sp-btn-aksi-ubah:hover { color: #1e3a8a; background: #dbeafe; }
    .sp-btn-aksi-hapus { color: #b91c1c; background: #fef2f2; border-color: #fca5a5; }
    .sp-btn-aksi-hapus:hover { color: #991b1b; background: #fee2e2; }
    @media (max-width: 767px) {
        div.overflow-x-auto > table td.sp-aksi,
        div.overflow-x-auto > table th.sp-aksi { padding-left: .35rem; padding-right: .35rem; }
    }

    /* --- Modal/dialog: tidak pernah melebihi layar --- */
    .fixed.inset-0 > [class*="max-w-"] {
        max-width: min(100%, calc(100vw - 1.5rem));
        max-height: calc(100dvh - 1.5rem);
        overflow-y: auto; overscroll-behavior: contain;
        margin-inline: auto;
    }
    @media (max-width: 639px) {
        .fixed.inset-0 { padding: .75rem; }
        .fixed.inset-0 > [class*="max-w-"] { width: 100%; }
    }

    /* --- Banner sambutan & kartu statistik: buletin, bukan kartu AI --- */
    .sp-banner {
        background: var(--color-primary-dark); color: #fff;
        border-top: 4px solid var(--color-accent);
        border-radius: 10px; box-shadow: none;
    }
    .sp-banner .absolute.opacity-10, .sp-banner [class*="blur-"] { display: none; }
    .sp-stat {
        border-radius: 8px; box-shadow: none;
        border-top: 3px solid var(--color-primary);
    }
    .sp-stat.flex > div:first-child, .sp-stat > div.flex > div:first-child { border-radius: 6px; }
    .sp-stat h3, .sp-stat .sp-stat-num {
        font-family: 'Source Serif 4', Georgia, serif; font-weight: 700;
        font-size: clamp(1.35rem, 1.15rem + .8vw, 1.6rem); line-height: 1.1;
    }
    .sp-stat p { font-size: 11px; }
    .sp-stat:nth-child(3n+2) { border-top-color: var(--color-secondary); }
    .sp-stat:nth-child(3n) { border-top-color: var(--color-orange); }

    /* --- Grid padat runtuh rapi di layar kecil --- */
    @media (max-width: 479px) {
        [class~="grid-cols-4"]:not(.sp-bottom-nav), [class~="grid-cols-5"]:not(.sp-bottom-nav), [class~="grid-cols-6"]:not(.sp-bottom-nav) {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        [class~="grid-cols-3"]:not([class*="sm:grid-cols"]):not([class*="md:grid-cols"]) {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .sp-stat { padding: .8rem; gap: .6rem; min-width: 0; }
        /* Ikon kartu saja yang dikecilkan. Struktur kartu admin membungkus isi
           dalam satu div flex, kartu guru ikonnya anak langsung; keduanya
           ditangani tanpa menyusutkan wadah teks (penyebab label per huruf). */
        .sp-stat.flex > div:first-child,
        .sp-stat > div.flex > div:first-child {
            width: 2.1rem; height: 2.1rem; flex-shrink: 0;
        }
        .sp-stat > div.flex { gap: .6rem; min-width: 0; }
        .sp-stat p, .sp-stat span {
            letter-spacing: normal; overflow-wrap: normal;
            word-break: normal; hyphens: none;
        }
    }
    @media (max-width: 639px) {
        main .p-5, main .p-6, main .p-8 { padding: 1rem; }
        main .px-6, main .px-8 { padding-left: 1rem; padding-right: 1rem; }
        main .text-3xl { font-size: 1.55rem; }
        main .text-4xl { font-size: 1.85rem; }
        main .text-5xl { font-size: 2.2rem; }
    }

    /* Nav bawah selalu 5 kolom sebaris, tidak ikut runtuh grid padat */
    .sp-bottom-nav { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    .sp-bottom-nav a { min-width: 0; }
    .sp-bottom-nav span { white-space: normal; text-align:center; line-height:1.1; overflow-wrap:anywhere; }

    /* --- Sidebar & header aplikasi --- */
    .sp-sidebar { width: min(85vw, 270px); }
    @media (min-width: 1024px) { .sp-sidebar { width: 260px; flex-shrink: 0; } }
    @media (max-width: 1023px) {
        .sp-sidebar { padding-bottom: env(safe-area-inset-bottom); }
        /* Siswa di HP memakai menu bawah; sidebar pinggir disembunyikan */
        .sp-sidebar-siswa, .sp-overlay-siswa, .sp-hamburger-siswa { display: none !important; }
    }
    header { padding-left: max(1rem, env(safe-area-inset-left)); padding-right: max(1rem, env(safe-area-inset-right)); }

    /* --- Cetak rekap --- */
    .print-only { display: none !important; }
    @media print {
        .sp-sidebar, header, nav, button, .no-print { display: none !important; }
        .print-only { display: block !important; }
        main { overflow: visible !important; padding: 0 !important; }
        body { background: #fff !important; font-size: 12px !important; }
        div.overflow-x-auto { overflow: visible !important; }
        table { width: 100% !important; border-collapse: collapse !important; }
        thead { display: table-header-group !important; }
        tr { page-break-inside: avoid !important; }
        th, td { border: 1px solid #94a3b8 !important; padding: 5px 7px !important; }
        @page { margin: 14mm; }
    }

    /* Perbaikan hasil uji visual breakpoint */
    .sp-sidebar nav a { display: flex; width: 100%; align-items: center; }
    table td { padding-top: .5rem; padding-bottom: .5rem; }
    .sp-stat p { line-height: 1.3; }
    /* Aksesibilitas: slate-400 bawaan kontrasnya 2,56:1, gagal WCAG AA */
    .text-slate-400 { color: #52665A !important; }
    .text-slate-300 { color: #64748b !important; }
    .text-gray-400 { color: #52665A !important; }
    .text-blue-200 { color: #D9EDDE !important; }

    /* --- QC 19 Des: tabel HP, kontras, badge, placeholder --- */
    div.overflow-x-auto:has(> table) { max-width: 100%; }
    div.overflow-x-auto > table { min-width: 100%; width: max-content; max-width: none; }
    .sp-geser-hint { display:none; }
    @media (max-width:1023px){
        .sp-geser-hint{display:flex;align-items:center;gap:.4rem;font-size:12px;font-weight:700;color:var(--color-primary-dark);background:var(--color-accent);border:1px solid #E8C547;border-radius:8px;padding:.45rem .7rem;margin:0 0 .5rem;width:fit-content;max-width:100%}
        main table select{min-width:118px}
        main table input[type="number"],main table input[type="text"]{min-width:72px}
    }
    .text-slate-500{color:#3F5548 !important}
    .text-gray-500{color:#3F5548 !important}
    ::placeholder{color:#52665A !important;opacity:1}
    input[type="file"]{max-width:100%}
    span[class*="rounded"]{white-space:normal;overflow-wrap:anywhere}
    /* Sel kosong colspan: jangan lengket kiri, teks utuh terlihat */
    div.overflow-x-auto > table td[colspan]{position:static !important;white-space:normal !important;overflow-wrap:break-word;box-shadow:none !important}
    @media (max-width:639px){
        .sp-badge-wrap{flex-wrap:wrap}
        input[type="file"]{font-size:13px}
    }
</style>
<script>
document.addEventListener("DOMContentLoaded",function(){
 document.querySelectorAll("div.overflow-x-auto > table").forEach(function(tb){
  var wrap=tb.parentElement;
  var ths=tb.querySelectorAll("thead th");
  ths.forEach(function(th,i){ if(/aksi/i.test(th.textContent)){ th.classList.add("sp-aksi"); tb.querySelectorAll("tbody tr").forEach(function(tr){ if(tr.children[i]) tr.children[i].classList.add("sp-aksi"); }); }});
  if((ths.length>4 || wrap.scrollWidth>wrap.clientWidth+8) && window.innerWidth<1024 && !wrap.previousElementSibling?.classList.contains("sp-geser-hint")){
   var h=document.createElement("p"); h.className="sp-geser-hint"; h.textContent="Geser tabel ke samping untuk kolom lain \u2192"; wrap.parentNode.insertBefore(h,wrap);
   wrap.addEventListener("scroll",function(){ if(wrap.scrollLeft>24) h.style.display="none"; },{passive:true});
  }
 });
 document.querySelectorAll("div").forEach(function(d){ if(!d.children.length && !d.textContent.replace(/[\u200d\ufe0f\s]/g,"") && /w-(9|10|12|14|16)/.test(d.className) && d.className.includes("items-center") && d.className.includes("justify-center")){ d.innerHTML='<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.25v11.5m0-11.5C10.5 4.75 8 4 5.5 4H4v13.5h1.5c2.5 0 5 .75 6.5 2.25m0-13.5c1.5-1.5 4-2.25 6.5-2.25H20v13.5h-1.5c-2.5 0-5 .75-6.5 2.25"/></svg>'; }});
 document.querySelectorAll("button").forEach(function(b){ if(!b.children.length && !b.textContent.replace(/[\u200d\ufe0f\s]/g,"")){ b.textContent="\u00d7"; b.setAttribute("aria-label","Tutup"); }});
 document.querySelectorAll("a[title]").forEach(function(a){ if(!a.children.length && !a.textContent.replace(/[\u200d\ufe0f\s]/g,"")){ a.innerHTML="&times;"; a.setAttribute("aria-label",a.title); }});
});
</script>
