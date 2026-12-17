{{-- Sistem desain SPENSA Informatika.
     Identitas: biru seragam SMP, kertas hangat, aksen kunyit.
     Dipakai layout publik dan layout aplikasi agar konsisten. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">
<style>
    :root {
        --sp-navy: #173a63; /* biru seragam */
        --sp-navy-deep: #10294a;
        --sp-blue: #1d4e89;
        --sp-kunyit: #c07a12; /* aksen, dipakai hemat */
        --sp-paper: #faf8f3; /* latar kertas hangat */
        --sp-ink: #22303f;
        --sp-muted: #5d6b7a;
        --sp-line: #e3ddd0;
    }

    html { scroll-behavior: smooth; }
    body {
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        background-color: var(--sp-paper) !important;
        color: var(--sp-ink);
        font-size: 15px;
        line-height: 1.55;
    }
    h1, h2, h3 { letter-spacing: -0.015em; }
    .sp-serif { font-family: 'Source Serif 4', Georgia, serif; }

    ::selection { background: #f3dfae; }

    /* --- Ratakan pola generik: gradasi jadi warna solid --- */
    [class*="bg-gradient"] { background-image: none !important; }
    .from-blue-900, .from-blue-800 { background-color: var(--sp-navy) !important; }
    .from-blue-700, .from-blue-600 { background-color: var(--sp-blue) !important; }
    .from-blue-50, .from-indigo-50 { background-color: #eef3f8 !important; }
    .from-amber-50 { background-color: #fdf6e9 !important; }
    /* lingkaran blur dekoratif di banner */
    .blur-2xl, .blur-3xl { display: none !important; }

    /* --- Radius dan bayangan lebih tenang --- */
    .rounded-3xl { border-radius: 14px !important; }
    .rounded-2xl { border-radius: 10px !important; }
    .rounded-xl { border-radius: 8px !important; }
    .shadow-xl, .shadow-2xl { box-shadow: 0 1px 2px rgba(23,58,99,.06), 0 8px 24px -12px rgba(23,58,99,.18) !important; }
    .shadow-lg { box-shadow: 0 1px 2px rgba(23,58,99,.06), 0 6px 16px -8px rgba(23,58,99,.16) !important; }

    /* --- Komponen bersama --- */
    .sp-eyebrow {
        font-size: 11px; font-weight: 700; letter-spacing: .14em;
        text-transform: uppercase; color: var(--sp-kunyit);
    }
    .sp-rule { border-top: 3px double var(--sp-navy); }
    .sp-card {
        background: #fff; border: 1px solid var(--sp-line);
        border-radius: 10px;
    }
    .sp-btn {
        display: inline-flex; align-items: center; gap: .5rem;
        background: var(--sp-navy); color: #fff; font-weight: 700;
        font-size: 14px; padding: .65rem 1.25rem; border-radius: 8px;
        transition: background .15s ease;
    }
    .sp-btn:hover { background: var(--sp-navy-deep); }

    /* Placeholder gambar artikel: pola garis buku tulis, bukan foto stok */
    .sp-thumb-empty {
        background:
            repeating-linear-gradient(to bottom, transparent 0 27px, rgba(23,58,99,.10) 27px 28px),
            #f1ecdf;
        display: flex; align-items: center; justify-content: center;
    }
    .sp-thumb-empty span {
        font-family: 'Source Serif 4', Georgia, serif;
        font-size: 56px; font-weight: 700; color: rgba(23,58,99,.35);
        line-height: 1;
    }

    /* --- Tabel akademik: seperti buku nilai, bukan kartu --- */
    table thead th {
        font-size: 11px !important; letter-spacing: .08em;
        text-transform: uppercase; color: var(--sp-muted) !important;
        border-bottom: 2px solid var(--sp-navy) !important;
        background: transparent !important;
    }
    table tbody tr { border-bottom: 1px solid #eee7d8; }
    table tbody tr:hover { background: #fbf8f1; }

    /* --- Form --- */
    input, select, textarea { font-family: inherit; }
    input:focus, select:focus, textarea:focus {
        outline: 2px solid rgba(29,78,137,.35) !important;
        outline-offset: 0; border-color: var(--sp-blue) !important;
    }

    /* --- Sidebar aplikasi --- */
    .sp-sidebar { background: var(--sp-navy) !important; }
    .sp-sidebar nav p { color: #9db8d6 !important; }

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
    .h-screen { height: 100dvh !important; }
    .min-h-screen { min-height: 100dvh !important; }
    .grid > *, .flex > * { min-width: 0; }
    p, li, td, th, h1, h2, h3, h4 { overflow-wrap: break-word; }
    main h1 { font-size: clamp(1.25rem, 1.05rem + 1.2vw, 1.75rem); line-height: 1.2; }
    main h2 { line-height: 1.25; }
    :focus-visible { outline: 2px solid var(--sp-kunyit); outline-offset: 2px; }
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
        width: 20px; height: 20px; flex-shrink: 0; accent-color: var(--sp-navy);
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
        select, textarea { font-size: 16px !important; }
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
            radial-gradient(farthest-side at 0 50%, rgba(23,58,99,.18), transparent) left / 14px 100% no-repeat scroll,
            radial-gradient(farthest-side at 100% 50%, rgba(23,58,99,.18), transparent) right / 14px 100% no-repeat scroll;
    }
    div.overflow-x-auto > table { border-collapse: separate; border-spacing: 0; }
    div.overflow-x-auto > table thead th {
        position: sticky; top: 0; z-index: 5;
        background: var(--sp-paper) !important;
    }
    @media (max-width: 1023px) {
        div.overflow-x-auto > table th:first-child,
        div.overflow-x-auto > table td:first-child {
            position: sticky; left: 0; z-index: 4; background: #fff;
            box-shadow: 6px 0 8px -6px rgba(23,58,99,.25);
        }
        div.overflow-x-auto > table thead th:first-child { z-index: 6; background: var(--sp-paper) !important; }
        table th, table td { padding-left: .65rem !important; padding-right: .65rem !important; }
    }

    /* --- Modal/dialog: tidak pernah melebihi layar --- */
    .fixed.inset-0 > [class*="max-w-"] {
        max-width: min(100%, calc(100vw - 1.5rem));
        max-height: calc(100dvh - 1.5rem);
        overflow-y: auto; overscroll-behavior: contain;
        margin-inline: auto;
    }
    @media (max-width: 639px) {
        .fixed.inset-0 { padding: .75rem !important; }
        .fixed.inset-0 > [class*="max-w-"] { width: 100%; }
    }

    /* --- Banner sambutan & kartu statistik: buletin, bukan kartu AI --- */
    .sp-banner {
        background: var(--sp-navy) !important; color: #fff;
        border-top: 4px solid var(--sp-kunyit);
        border-radius: 10px !important; box-shadow: none !important;
    }
    .sp-banner .absolute.opacity-10, .sp-banner [class*="blur-"] { display: none !important; }
    .sp-stat {
        border-radius: 8px !important; box-shadow: none !important;
        border-top: 3px solid var(--sp-navy) !important;
    }
    .sp-stat.flex > div:first-child, .sp-stat > div.flex > div:first-child { border-radius: 6px !important; }
    .sp-stat h3, .sp-stat .sp-stat-num {
        font-family: 'Source Serif 4', Georgia, serif; font-weight: 700;
        font-size: clamp(1.35rem, 1.15rem + .8vw, 1.6rem); line-height: 1.1;
    }
    .sp-stat p { font-size: 11px !important; }

    /* --- Grid padat runtuh rapi di layar kecil --- */
    @media (max-width: 479px) {
        [class~="grid-cols-4"], [class~="grid-cols-5"], [class~="grid-cols-6"] {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
        [class~="grid-cols-3"]:not([class*="sm:grid-cols"]):not([class*="md:grid-cols"]) {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
        .sp-stat { padding: .8rem !important; gap: .6rem !important; min-width: 0; }
        /* Ikon kartu saja yang dikecilkan. Struktur kartu admin membungkus isi
           dalam satu div flex, kartu guru ikonnya anak langsung; keduanya
           ditangani tanpa menyusutkan wadah teks (penyebab label per huruf). */
        .sp-stat.flex > div:first-child,
        .sp-stat > div.flex > div:first-child {
            width: 2.1rem !important; height: 2.1rem !important; flex-shrink: 0;
        }
        .sp-stat > div.flex { gap: .6rem !important; min-width: 0; }
        .sp-stat p, .sp-stat span {
            letter-spacing: normal !important; overflow-wrap: normal;
            word-break: normal; hyphens: none;
        }
    }
    @media (max-width: 639px) {
        main .p-5, main .p-6, main .p-8 { padding: 1rem !important; }
        main .px-6, main .px-8 { padding-left: 1rem !important; padding-right: 1rem !important; }
        main .text-3xl { font-size: 1.55rem !important; }
        main .text-4xl { font-size: 1.85rem !important; }
        main .text-5xl { font-size: 2.2rem !important; }
    }

    /* --- Sidebar & header aplikasi --- */
    .sp-sidebar { width: min(85vw, 270px); }
    @media (min-width: 1024px) { .sp-sidebar { width: 260px; flex-shrink: 0; } }
    @media (max-width: 1023px) {
        .sp-sidebar { padding-bottom: env(safe-area-inset-bottom); }
    }
    header { padding-left: max(1rem, env(safe-area-inset-left)); padding-right: max(1rem, env(safe-area-inset-right)); }

    /* --- Cetak rekap --- */
    .print-only { display: none !important; }
    @media print {
        .sp-sidebar, header, nav, button, .no-print { display: none !important; }
        .print-only { display: block !important; }
        main { overflow: visible !important; padding: 0 !important; }
        body { background: #fff !important; font-size: 12px; }
        div.overflow-x-auto { overflow: visible !important; }
        table { width: 100% !important; border-collapse: collapse !important; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #94a3b8 !important; padding: 5px 7px !important; }
        @page { margin: 14mm; }
    }

    /* Perbaikan hasil uji visual breakpoint */
    .sp-sidebar nav a { display: flex; width: 100%; align-items: center; }
    table td { padding-top: .5rem !important; padding-bottom: .5rem !important; }
    .sp-stat p { line-height: 1.3; }
</style>
