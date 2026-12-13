@php $b = auth()->check() ? cache()->get(\App\Jobs\BuatBackupAudit::kunci(auth()->id())) : null; @endphp

@if(($b['status'] ?? null) === 'proses')
    <div class="card card-body space-y-3" role="status">
        <p class="font-bold text-slate-900">Backup sedang diproses: {{ $b['audit'] }}</p>
        <p class="text-sm text-slate-600">Tunggu beberapa saat, lalu klik Cek status.</p>
        <a href="{{ url()->current() }}" class="btn btn-primary">Cek status</a>
    </div>
@elseif(($b['status'] ?? null) === 'error')
    <div class="alert bg-amber-50 border-amber-200 text-amber-900">Backup gagal dibuat: {{ $b['pesan'] }}</div>
@elseif(($b['status'] ?? null) === 'selesai')
    @php $jmlGagal = count($b['gagal']); @endphp
    <div class="card card-body space-y-3" role="status">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="font-bold text-slate-900">Backup link: {{ $b['audit'] }}</p>
                <p class="text-sm text-slate-600">
                    <span class="font-semibold text-emerald-700">{{ $b['berhasil'] }} file berhasil</span>
                    <span class="text-slate-400">·</span>
                    <span class="font-semibold {{ $jmlGagal ? 'text-rose-700' : 'text-slate-600' }}">{{ $jmlGagal }} link gagal</span>
                </p>
            </div>
            @if($b['file'])
                <a href="{{ route('audit.backup.unduh', $b['file']) }}" class="btn btn-primary flex-none">
                    <i data-lucide="download" class="w-4 h-4"></i><span>Unduh ZIP</span>
                </a>
            @endif
        </div>

        @if($jmlGagal)
            <div class="alert bg-amber-50 border-amber-200 text-amber-900">
                <i data-lucide="alert-triangle" class="w-5 h-5 flex-none mt-0.5"></i>
                <div class="min-w-0">
                    <p class="font-semibold">Link berikut tidak bisa diunduh (daftar ini juga ada di LAPORAN_UNDUHAN.txt dalam ZIP):</p>
                    <ul class="mt-2 list-disc pl-5 space-y-2 text-sm">
                        @foreach($b['gagal'] as $g)
                            <li>
                                <span class="font-semibold">{{ $g['lokasi'] }}</span><br>
                                <span>{{ $g['alasan'] }}</span><br>
                                <a href="{{ $g['link'] }}" target="_blank" rel="noopener noreferrer" class="text-brand-700 underline break-all">{{ $g['link'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
@endif