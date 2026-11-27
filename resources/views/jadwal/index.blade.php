@extends('layouts.app')

@section('title', 'Jadwal Audit - SI-AMI UNIPDU')

@section('content')
@php
    $roleSaya   = Auth::user()->role;   // auditor | auditi
    $bln        = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
    $blnPanjang = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

    // "3 Nov – 14 Nov 2026" (tahun disebut sekali bila sama)
    $rentang = function ($awal, $akhir) use ($bln) {
        if (!$awal || !$akhir) return '-';
        $a = $awal->day . ' ' . $bln[$awal->month] . ($awal->year !== $akhir->year ? ' ' . $awal->year : '');
        $b = $akhir->day . ' ' . $bln[$akhir->month] . ' ' . $akhir->year;
        return $a . ' – ' . $b;
    };

    $perBulan = $audits->groupBy(fn ($a) => $a->tanggal_mulai ? $a->tanggal_mulai->format('Y-m') : 'tanpa-tanggal');
    $bulanIni = now()->format('Y-m');
@endphp

<div class="space-y-5">

    <!-- Judul + pilih tahun -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Jadwal audit</h1>
            <p class="page-sub">
                {{ $roleSaya === 'auditor'
                    ? 'Jadwal audit yang ditugaskan kepada Anda, termasuk yang belum dimulai. Waktu auditi mengisi dan waktu Anda menilai ditampilkan berdampingan.'
                    : 'Jadwal audit untuk prodi Anda, termasuk yang belum dimulai. Waktu Anda mengisi dan waktu auditor menilai ditampilkan berdampingan.' }}
            </p>
        </div>

        @if($daftarTahun->count() > 0)
            <form method="GET" action="{{ route('jadwal.index') }}" class="flex-none">
                <label for="jadwal-tahun" class="label">Tahun</label>
                <select id="jadwal-tahun" name="tahun" onchange="this.form.submit()" class="input sm:w-44">
                    <option value="semua" @selected($tahun === null)>Semua tahun</option>
                    @if($tahun && !$daftarTahun->contains($tahun))
                        <option value="{{ $tahun }}" selected>{{ $tahun }}</option>
                    @endif
                    @foreach($daftarTahun as $th)
                        <option value="{{ $th }}" @selected($tahun === $th)>{{ $th }}{{ $th === (int) now()->year ? ' (tahun ini)' : '' }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if($tahunDepan->count() > 0)
        <p class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-xl bg-sky-50 border border-sky-200 px-4 py-3 text-sm text-sky-900">
            <i data-lucide="calendar-clock" class="w-4 h-4 flex-none"></i>
            <span>Ada jadwal di tahun berikutnya:</span>
            @foreach($tahunDepan as $th)
                <a href="{{ route('jadwal.index', ['tahun' => $th]) }}" class="font-bold underline">{{ $th }}</a>
            @endforeach
        </p>
    @endif

    @forelse($perBulan as $kunci => $kelompok)
        @php
            [$thn, $bl] = $kunci === 'tanpa-tanggal' ? [null, null] : array_map('intval', explode('-', $kunci));
        @endphp
        <section aria-label="{{ $bl ? $blnPanjang[$bl] . ' ' . $thn : 'Tanpa tanggal mulai' }}">
            <h2 class="mb-2 flex items-center gap-2 text-base font-extrabold text-slate-900">
                {{ $bl ? $blnPanjang[$bl] . ' ' . $thn : 'Tanpa tanggal mulai' }}
                @if($kunci === $bulanIni)<span class="badge bg-brand-100 text-brand-800">Bulan ini</span>@endif
            </h2>

            <ol class="space-y-3">
                @foreach($kelompok as $a)
                    @php
                        $key          = $a->tahapKey();
                        $fase         = $a->faseUntuk($roleSaya);   // belum | buka | terkunci (untuk giliran Anda)
                        $mulaiSaya    = $a->mulaiUntuk($roleSaya);
                        $auditorMulai = $a->mulaiUntuk('auditor');
                        $keterangan   = null;
                        $mendesak     = false;

                        if ($fase === 'belum') {
                            $hari = $mulaiSaya ? (int) round(now()->startOfDay()->diffInDays($mulaiSaya->copy()->startOfDay(), false)) : null;
                            if ($hari !== null) {
                                $keterangan = ($roleSaya === 'auditi' ? 'Mulai dalam ' : 'Giliran Anda mulai dalam ') . $hari . ' hari';
                            }
                        } elseif ($fase === 'buka') {
                            $sisa = $a->sisaHari($roleSaya);
                            if ($sisa !== null) {
                                $keterangan = $sisa <= 0 ? 'Berakhir hari ini' : 'Sisa ' . $sisa . ' hari';
                                $mendesak = $sisa <= 3;
                            }
                        } else {
                            $keterangan = 'Sudah berakhir';
                        }
                    @endphp

                    @php
                        // Surat sesuai peran: auditi menerima surat pemberitahuan, auditor menerima surat tugas
                        $linkSurat = $roleSaya === 'auditi' ? $a->link_surat_pemberitahuan : $a->link_surat_tugas;
                        $namaSurat = $roleSaya === 'auditi' ? 'Surat pemberitahuan' : 'Surat tugas';
                        $suratBaru = $linkSurat && $a->created_at && $a->created_at->gt(now()->subDays(7));
                    @endphp
                    <li class="rounded-2xl border border-slate-200 bg-white transition hover:border-brand-400 hover:shadow-sm">
                        <a href="{{ route('audit.show', $a->id_audit) }}" class="block p-3 sm:p-4">
                            <div class="flex items-start gap-3 sm:gap-4">

                                <!-- Tanggal mulai -->
                                <span class="flex-none w-14 rounded-xl border border-brand-100 bg-brand-50 py-2 text-center">
                                    <span class="block text-2xl font-extrabold leading-none text-brand-800">{{ $a->tanggal_mulai?->day ?? '-' }}</span>
                                    <span class="mt-0.5 block text-[11px] font-bold uppercase text-brand-700">{{ $a->tanggal_mulai ? $bln[$a->tanggal_mulai->month] : '' }}</span>
                                </span>

                                <div class="min-w-0 flex-1 space-y-3">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-900 break-words">{{ $a->nama_audit }}</p>
                                            @if($roleSaya === 'auditor')
                                                <p class="text-sm text-slate-600 break-words">{{ $a->prodi->nama_prodi ?? '-' }} <span class="text-slate-400">·</span> <span class="text-slate-500">{{ $a->fakultas->nama_fakultas ?? '-' }}</span></p>
                                            @else
                                                <p class="text-sm text-slate-600 break-words">Auditor: <span class="font-semibold text-slate-800">{{ $a->auditor->nama ?? $a->auditor->username ?? 'Belum ditentukan' }}</span></p>
                                            @endif
                                        </div>
                                        <div class="flex flex-col items-start sm:items-end gap-1">
                                            <x-tahap-badge :audit="$a" />
                                            @if($keterangan)
                                                <span class="text-xs font-semibold {{ $mendesak ? 'text-rose-700' : 'text-slate-500' }}">{{ $keterangan }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Dua tahap: tampil untuk auditi dan auditor sekaligus -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div class="rounded-xl border px-3 py-2 {{ $key === 'auditi' ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-slate-50' }}">
                                            <p class="flex flex-wrap items-center gap-2 text-xs font-bold {{ $key === 'auditi' ? 'text-amber-800' : 'text-slate-500' }}">
                                                Auditi mengisi
                                                @if($roleSaya === 'auditi')<span class="badge bg-brand-100 text-brand-800">Tugas Anda</span>@endif
                                            </p>
                                            <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $rentang($a->tanggal_mulai, $a->deadline_auditi) }}</p>
                                        </div>

                                        <div class="rounded-xl border px-3 py-2 {{ $key === 'auditor' ? 'border-sky-300 bg-sky-50' : 'border-slate-200 bg-slate-50' }}">
                                            <p class="flex flex-wrap items-center gap-2 text-xs font-bold {{ $key === 'auditor' ? 'text-sky-800' : 'text-slate-500' }}">
                                                Auditor menilai
                                                @if($roleSaya === 'auditor')<span class="badge bg-brand-100 text-brand-800">Tugas Anda</span>@endif
                                            </p>
                                            <p class="mt-0.5 text-sm font-semibold text-slate-800">{{ $rentang($auditorMulai, $a->deadline_auditor) }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </a>

                        <!-- Surat dari admin (link Drive) -->
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-3 sm:px-4 py-2.5">
                            <p class="flex items-center gap-2 text-sm">
                                <i data-lucide="mail" class="w-4 h-4 text-slate-400"></i>
                                <span class="font-semibold text-slate-800">{{ $namaSurat }}</span>
                                @if($suratBaru)<span class="badge bg-brand-100 text-brand-800">Baru</span>@endif
                            </p>
                            @if($linkSurat)
                                <a href="{{ $linkSurat }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                                    <i data-lucide="external-link" class="w-4 h-4"></i><span>Buka di Drive</span>
                                </a>
                            @else
                                <span class="text-xs italic text-slate-500">Belum dikirim oleh admin</span>
                            @endif
                        </div>

                        @if($roleSaya === 'auditi')
                            <!-- Laporan pelaksanaan (diisi auditi, dilihat admin) -->
                            @php
                                $adaLaporan  = (bool) $a->link_laporan;
                                $laporanBuka = $a->tanggal_mulai && now()->toDateString() >= $a->tanggal_mulai->toDateString();
                            @endphp
                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-3 sm:px-4 py-2.5">
                                <p class="flex flex-wrap items-center gap-2 text-sm">
                                    <i data-lucide="file-check" class="w-4 h-4 text-slate-400"></i>
                                    <span class="font-semibold text-slate-800">Laporan pelaksanaan</span>
                                    @if($adaLaporan)
                                        <span class="badge badge-ok">Sudah dilaporkan</span>
                                    @else
                                        <span class="badge badge-wait">Belum dilaporkan</span>
                                    @endif
                                </p>

                                @if($laporanBuka)
                                    <a href="{{ route('audit.show', $a->id_audit) }}#laporan" class="btn btn-secondary btn-sm">
                                        <i data-lucide="upload" class="w-4 h-4"></i><span>{{ $adaLaporan ? 'Lihat / perbarui' : 'Isi laporan' }}</span>
                                    </a>
                                @else
                                    <span class="text-xs italic text-slate-500">Dibuka mulai {{ $a->tanggal_mulai ? $a->tanggal_mulai->format('d M Y') : '-' }}</span>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>
    @empty
        <div class="empty">
            <i data-lucide="calendar-x" class="w-10 h-10 mx-auto text-slate-300"></i>
            <p class="mt-2 font-semibold text-slate-700">Belum ada jadwal audit pada pilihan ini.</p>
            <p class="text-sm">
                {{ $daftarTahun->count() > 0 ? 'Coba pilih tahun lain.' : 'Jadwal akan muncul setelah admin membuat kegiatan audit untuk Anda.' }}
            </p>
        </div>
    @endforelse
</div>
@endsection