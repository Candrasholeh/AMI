{{-- Head bersama untuk semua layout: font, Tailwind, ikon, Alpine, dan design system SI-AMI --}}
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0D3329">
<link rel="icon" type="image/png" href="{{ asset('images/logo-unipdu.png') }}">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
                colors: {
                    canvas: '#F3F6F4',
                    brand: {
                        50: '#EFF7F3', 100: '#D8ECE3', 200: '#B0D8C7', 300: '#82BDA5',
                        500: '#2E8A6E', 600: '#1F7058', 700: '#17594A', 800: '#124638', 900: '#0D3329'
                    },
                    gold: { 100: '#FBF0D5', 300: '#EBC76B', 500: '#C8932B', 700: '#855E12' }
                }
            }
        }
    };
</script>
<script src="https://unpkg.com/lucide@latest"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

<style>
    [x-cloak] { display: none !important; }
    html { -webkit-text-size-adjust: 100%; }
    :focus-visible { outline: 3px solid #2E8A6E; outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after { transition: none !important; animation: none !important; scroll-behavior: auto !important; }
    }

    /* ---------- Tabel desktop ---------- */
    .data-table { width: 100%; border-collapse: collapse; font-size: .875rem; text-align: left; }
    .data-table th { background: #f1f5f9; color: #475569; font-weight: 700; font-size: .8125rem; padding: .75rem 1rem; white-space: nowrap; }
    .data-table td { padding: .9rem 1rem; vertical-align: top; border-top: 1px solid #e2e8f0; }
    .data-table tbody tr:hover { background: #f6faf8; }
    .row-link { cursor: pointer; }

    /* ---------- Tabel otomatis jadi kartu di HP ---------- */
    @media (max-width: 767px) {
        .table-stack thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; }
        .table-stack, .table-stack tbody { display: block; width: 100%; }
        .table-stack tbody { padding: .75rem; background: #f8fafc; }
        .table-stack tr { display: block; background: #fff; border: 1px solid #e2e8f0; border-radius: 1rem; margin-bottom: .75rem; overflow: hidden; }
        .table-stack tr:last-child { margin-bottom: 0; }
        .table-stack td { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: .65rem 1rem; border-top: 1px solid #f1f5f9; text-align: right; }
        .table-stack td:first-child { border-top: 0; }
        .table-stack td::before { content: attr(data-label); flex: none; font-size: .75rem; font-weight: 700; color: #64748b; text-align: left; padding-top: .15rem; }
        .table-stack td.stack-full { display: block; text-align: left; }
        .table-stack td.stack-full::before, .table-stack td.stack-actions::before { display: none; }
        .table-stack td.stack-actions { display: block; background: #f8fafc; text-align: left; }
        .table-stack tbody tr:hover { background: #fff; }
    }
</style>

<style type="text/tailwindcss">
    @layer base {
        body { @apply font-sans text-[15px] leading-relaxed text-slate-800 bg-canvas antialiased; }
    }

    @layer components {
        /* Teks halaman */
        .page-title { @apply text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900; }
        .page-sub   { @apply mt-1 text-sm text-slate-600 max-w-2xl; }
        .section-title { @apply text-base font-bold text-slate-900; }
        .hint  { @apply mt-1.5 text-xs text-slate-500; }

        /* Kartu */
        .card      { @apply bg-white rounded-2xl border border-slate-200 shadow-sm; }
        .card-head { @apply flex flex-wrap items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-slate-100; }
        .card-body { @apply p-4 sm:p-6; }

        /* Form */
        .label { @apply block mb-1.5 text-sm font-semibold text-slate-700; }
        .req   { @apply text-rose-600; }
        .input {
            @apply w-full min-h-[44px] px-3.5 py-2.5 text-base sm:text-sm text-slate-900 bg-white border border-slate-300 rounded-xl
                   placeholder:text-slate-400 transition
                   focus:outline-none focus:border-brand-600 focus:ring-4 focus:ring-brand-100
                   disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed;
        }

        /* Tombol */
        .btn {
            @apply inline-flex items-center justify-center gap-2 min-h-[44px] px-4 py-2.5 rounded-xl text-sm font-semibold
                   transition active:scale-[.98] focus-visible:outline-none focus-visible:ring-4 disabled:opacity-50 disabled:cursor-not-allowed;
        }
        .btn-sm        { @apply min-h-[40px] px-3 py-1.5 text-[13px]; }
        .btn-primary   { @apply bg-brand-700 text-white shadow-sm hover:bg-brand-800 focus-visible:ring-brand-200; }
        .btn-secondary { @apply bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 focus-visible:ring-slate-200; }
        .btn-dark      { @apply bg-slate-800 text-white hover:bg-slate-900 focus-visible:ring-slate-300; }
        .btn-danger    { @apply bg-white text-rose-700 border border-rose-200 hover:bg-rose-50 focus-visible:ring-rose-100; }
        .btn-icon      { @apply inline-flex items-center justify-center w-11 h-11 rounded-xl transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-slate-200; }

        /* Lencana */
        .badge       { @apply inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold whitespace-nowrap; }
        .badge-ok    { @apply bg-emerald-100 text-emerald-800; }
        .badge-wait  { @apply bg-amber-100 text-amber-900; }
        .badge-late  { @apply bg-rose-100 text-rose-800; }
        .badge-admin   { @apply bg-brand-100 text-brand-800; }
        .badge-auditor { @apply bg-gold-100 text-gold-700; }
        .badge-auditi  { @apply bg-slate-100 text-slate-700; }

        /* Pesan */
        .alert      { @apply flex gap-3 rounded-xl border p-3.5 text-sm; }
        .alert-info { @apply bg-sky-50 border-sky-200 text-sky-900; }
        .empty      { @apply rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 px-6 py-10 text-center text-slate-500; }

        /* Modal: bottom-sheet di HP, dialog di layar besar */
        .modal-wrap  { @apply fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/60 sm:p-4; }
        .modal-panel { @apply bg-white w-full sm:max-w-xl rounded-t-3xl sm:rounded-2xl shadow-2xl max-h-[92dvh] overflow-y-auto; }
        .modal-head  { @apply flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-100; }

        /* Penomoran butir pertanyaan */
        .num-badge { @apply flex-none grid place-items-center w-8 h-8 rounded-lg bg-brand-100 text-brand-800 text-sm font-bold; }
    }
</style>