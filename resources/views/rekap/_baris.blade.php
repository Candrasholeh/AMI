@php
    // $b = data satu audit, $tone = 'sesuai' | 'belum', $batas = batas minimum
    $nilai = $b['nilai'];
    $angka = $tone === 'sesuai' ? 'text-blue-900' : 'text-sky-600';
@endphp
<li x-data="{ open: false }" class="rounded-xl border border-slate-200 bg-white">
    <button type="button" @click="open = !open" :aria-expanded="open.toString()"
            class="w-full flex items-center justify-between gap-3 p-3.5 text-left rounded-xl hover:bg-slate-50 transition">
        <span class="min-w-0">
            <span class="block font-bold text-slate-900 break-words">{{ $b['audit']->prodi->nama_prodi ?? '-' }}</span>
            <span class="block text-xs text-slate-500 break-words">{{ $b['audit']->nama_audit }}</span>
        </span>
        <span class="flex items-center gap-2 flex-none">
            <span class="text-2xl font-extrabold leading-none {{ $angka }}">{{ number_format($nilai, 2) }}</span>
            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 transition" :class="open && 'rotate-180'"></i>
        </span>
    </button>

    <!-- Rincian (muncul saat diklik) -->
    <div x-show="open" x-cloak class="border-t border-slate-100 px-3.5 py-3 space-y-3 text-sm">
        @if($tone === 'belum')
            <p class="font-semibold text-amber-700">Kurang {{ number_format($batas - $nilai, 2) }} dari batas {{ number_format($batas, 2) }}</p>
        @endif

        <div>
            <p class="text-xs font-semibold text-slate-500 mb-1">Nilai tiap bab</p>
            <ul class="space-y-1">
                @foreach($b['bab'] as $bab)
                    <li class="flex items-center justify-between gap-3">
                        <span class="text-slate-700">{{ preg_replace('/^Standar\s+/i', '', $bab['title']) }}</span>
                        <span class="font-bold {{ $bab['nilai'] >= $batas ? 'text-blue-900' : 'text-sky-600' }}">{{ number_format($bab['nilai'], 2) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>

        @if($b['kesimpulan'])
            <div>
                <p class="text-xs font-semibold text-slate-500 mb-1">Kesimpulan auditor</p>
                <p class="text-slate-800 whitespace-pre-line">{{ $b['kesimpulan'] }}</p>
            </div>
        @endif

        @unless($b['final'])
            <p class="text-xs text-slate-500">Penilaian masih berjalan, nilai masih bisa berubah.</p>
        @endunless

        <a href="{{ route('audit.show', $b['audit']->id_audit) }}" class="btn btn-secondary btn-sm">
            <i data-lucide="eye" class="w-4 h-4"></i><span>Buka audit</span>
        </a>
    </div>
</li>