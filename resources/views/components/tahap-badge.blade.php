@props(['audit'])
@php
    $key = $audit->tahapKey();
    $cfg = [
        'belum'   => ['bg-slate-100 text-slate-700',   'calendar-clock'],
        'auditi'  => ['bg-amber-100 text-amber-900',   'pencil'],
        'auditor' => ['bg-sky-100 text-sky-800',       'clipboard-check'],
        'selesai' => ['bg-emerald-100 text-emerald-800', 'check-circle-2'],
    ][$key];
@endphp
<span class="badge {{ $cfg[0] }}">
    <i data-lucide="{{ $cfg[1] }}" class="w-3.5 h-3.5"></i>{{ $audit->tahapSaatIni() }}
</span>