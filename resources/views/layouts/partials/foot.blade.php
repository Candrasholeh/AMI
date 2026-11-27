{{-- Notifikasi (toast) + inisialisasi ikon. Letakkan sebelum </body> --}}
@php
    $flash = null;
    if (session('success'))      $flash = ['success', session('success')];
    elseif (session('error'))    $flash = ['error', session('error')];
    elseif (session('info'))     $flash = ['info', session('info')];
    elseif (isset($errors) && $errors->any()) $flash = ['error', $errors->first()];

    $toastStyle = [
        'success' => ['border-emerald-600', 'check-circle-2', 'text-emerald-600', 'Berhasil'],
        'error'   => ['border-rose-600',    'alert-circle',   'text-rose-600',    'Perlu diperbaiki'],
        'info'    => ['border-sky-600',     'info',           'text-sky-600',     'Informasi'],
    ];
@endphp

@if($flash)
    @php [$border, $icon, $iconColor, $title] = $toastStyle[$flash[0]]; @endphp
    <div id="toast" role="status" aria-live="polite"
         class="fixed z-[60] top-4 inset-x-4 sm:inset-x-auto sm:right-5 sm:w-[24rem] flex items-start gap-3 bg-white text-slate-800 border border-slate-200 border-l-4 {{ $border }} rounded-xl shadow-2xl px-4 py-3.5 transition-opacity duration-300">
        <i data-lucide="{{ $icon }}" class="w-5 h-5 mt-0.5 flex-none {{ $iconColor }}"></i>
        <div class="flex-1 min-w-0">
            <p class="text-sm font-bold">{{ $title }}</p>
            <p class="text-sm text-slate-600 break-words">{{ $flash[1] }}</p>
        </div>
        <button type="button" onclick="document.getElementById('toast').remove()" class="p-1 -mr-1 text-slate-400 hover:text-slate-700 rounded-lg" aria-label="Tutup pesan">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>
@endif

<script>
    (function () {
        // Render ikon Lucide, termasuk ikon yang baru muncul dari Alpine (x-for, x-if, modal)
        var timer;
        function renderIcons() {
            if (window.lucide && document.querySelector('i[data-lucide]')) { lucide.createIcons(); }
        }
        renderIcons();
        document.addEventListener('DOMContentLoaded', renderIcons);
        new MutationObserver(function () {
            clearTimeout(timer);
            timer = setTimeout(renderIcons, 30);
        }).observe(document.body, { childList: true, subtree: true });

        // Tutup toast otomatis
        var toast = document.getElementById('toast');
        if (toast) {
            var isError = toast.className.indexOf('border-rose-600') !== -1;
            setTimeout(function () {
                toast.style.opacity = 0;
                setTimeout(function () { toast.remove(); }, 300);
            }, isError ? 8000 : 5000);
        }
    })();
</script>