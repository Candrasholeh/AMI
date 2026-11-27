@extends('layouts.admin')

@section('title', 'Rekapitulasi - SI-AMI UNIPDU')

@section('content')
@php
    $kunciStandar = array_keys($meta);
    $pendek = fn ($t) => preg_replace('/^Standar\s+/i', '', $t);
    $warna  = ['#1e3a8a', '#2563eb', '#38bdf8', '#0ea5e9', '#6366f1'];   // warna garis per standar
@endphp

<div x-data="{ std: 0, buka: false, metrik: '{{ request('metrik') === 'persen' ? 'persen' : 'nilai' }}', pilih(i) { if (this.std === i) { this.buka = !this.buka; } else { this.std = i; this.buka = true; } } }" class="space-y-6">

    <!-- Judul + pilih tahun -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Rekapitulasi</h1>
            <p class="page-sub">Berapa prodi yang sudah sesuai (nilai <strong>{{ number_format($batas, 2) }} ke atas</strong>) pada tiap standar. Klik kotak untuk melihat prodinya.</p>
        </div>
        @if($daftarTahun->count() > 0)
            <form method="GET" action="{{ route('rekap.index') }}" class="flex-none">
                <label for="rekap-tahun" class="label">Tahun</label>
                <select id="rekap-tahun" name="tahun" onchange="this.form.submit()" class="input sm:w-40">
                    @foreach($daftarTahun as $th)
                        <option value="{{ $th }}" @selected($th === $tahun)>{{ $th }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if(count($meta) === 0)
        <div class="empty">
            <i data-lucide="inbox" class="w-10 h-10 mx-auto text-slate-300"></i>
            <p class="mt-2 font-semibold text-slate-700">Belum ada data untuk direkap.</p>
            <p class="text-sm">Buat kegiatan audit dan pastikan sudah memiliki pertanyaan.</p>
        </div>
    @else

        <!-- ================= 3 KOTAK STANDAR ================= -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4" aria-label="Ringkasan per standar tahun {{ $tahun }}">
            @foreach($kunciStandar as $i => $key)
                @php
                    $tr  = $tren[$key][$tahun] ?? ['sesuai' => 0, 'dinilai' => 0, 'rata' => null, 'persen' => null];
                    $nS  = $tr['sesuai'];
                    $nD  = $tr['dinilai'];
                    $nB  = $nD - $nS;
                    $nBD = count($kotak[$key]['belumDinilai']);
                @endphp
                <button type="button" @click="pilih({{ $i }})"
                        :aria-expanded="(buka && std === {{ $i }}).toString()"
                        :class="buka && std === {{ $i }} ? 'border-blue-600 ring-4 ring-blue-100' : 'border-slate-200 hover:border-slate-400'"
                        class="text-left rounded-2xl border bg-white p-5 shadow-sm transition">
                    <p class="text-sm font-bold text-slate-700">{{ $meta[$key]['title'] }}</p>

                    @if($nD > 0)
                        <p class="mt-3 flex items-baseline gap-1">
                            <span class="text-5xl font-extrabold leading-none text-blue-900">{{ $nS }}</span>
                            <span class="text-2xl font-bold text-slate-400">/{{ $nD }}</span>
                            <span class="ml-2 text-sm text-slate-500">prodi sesuai</span>
                        </p>

                        <div class="mt-4 flex h-3.5 w-full overflow-hidden rounded-full bg-slate-100" role="img"
                             aria-label="{{ $nS }} prodi sesuai dan {{ $nB }} belum sesuai dari {{ $nD }} prodi">
                            @if($nS > 0)<div class="bg-blue-800" style="width: {{ $nS / $nD * 100 }}%"></div>@endif
                            @if($nB > 0)<div class="bg-blue-200" style="width: {{ $nB / $nD * 100 }}%"></div>@endif
                        </div>

                        <p class="mt-2.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-blue-800"></span>Sesuai {{ $nS }}</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-blue-200"></span>Belum sesuai {{ $nB }}</span>
                        </p>
                        <p class="mt-2 text-xs text-slate-500">Rata-rata nilai <strong class="text-slate-700">{{ number_format($tr['rata'], 2) }}</strong></p>
                    @else
                        <p class="mt-4 text-sm italic text-slate-500">Belum ada prodi yang dinilai.</p>
                    @endif

                    @if($nBD > 0)
                        <p class="mt-1 text-xs text-slate-500">{{ $nBD }} prodi belum dinilai</p>
                    @endif

                    <p class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-blue-700">
                        <span x-text="buka && std === {{ $i }} ? 'Tutup rincian' : 'Lihat prodi'">Lihat prodi</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition" :class="buka && std === {{ $i }} && 'rotate-180'"></i>
                    </p>
                </button>
            @endforeach
        </section>

        <!-- ================= RINCIAN PRODI (muncul saat kotak diklik) ================= -->
        @foreach($kunciStandar as $i => $key)
            @php $k = $kotak[$key]; @endphp
            <section x-show="buka && std === {{ $i }}" x-cloak class="space-y-4" aria-label="Rincian {{ $meta[$key]['title'] }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="section-title">{{ $meta[$key]['title'] }} · tahun {{ $tahun }}</h2>
                    <button type="button" @click="buka = false" class="btn btn-secondary btn-sm">Tutup</button>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                    <div class="card overflow-hidden">
                        <div class="card-head">
                            <h3 class="section-title inline-flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full bg-blue-800"></span> Sudah sesuai
                            </h3>
                            <span class="text-sm text-slate-500">{{ count($k['sesuai']) }} prodi</span>
                        </div>
                        <ul class="p-4 space-y-2.5">
                            @forelse($k['sesuai'] as $b)
                                @include('rekap._baris', ['b' => $b, 'tone' => 'sesuai', 'batas' => $batas])
                            @empty
                                <li class="px-1 py-3 text-sm italic text-slate-500">Belum ada.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="card overflow-hidden">
                        <div class="card-head">
                            <h3 class="section-title inline-flex items-center gap-2">
                                <span class="h-3 w-3 rounded-full bg-blue-200 ring-1 ring-blue-300"></span> Belum sesuai
                            </h3>
                            <span class="text-sm text-slate-500">{{ count($k['belum']) }} prodi</span>
                        </div>
                        <ul class="p-4 space-y-2.5">
                            @forelse($k['belum'] as $b)
                                @include('rekap._baris', ['b' => $b, 'tone' => 'belum', 'batas' => $batas])
                            @empty
                                <li class="px-1 py-3 text-sm italic text-slate-500">Tidak ada.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                @if(count($k['belumDinilai']) > 0)
                    <details class="card">
                        <summary class="cursor-pointer px-5 py-4 font-semibold text-slate-700">{{ count($k['belumDinilai']) }} prodi belum dinilai</summary>
                        <ul class="px-5 pb-4 space-y-1.5 text-sm">
                            @foreach($k['belumDinilai'] as $b)
                                <li class="text-slate-800">
                                    <a href="{{ route('audit.show', $b['audit']->id_audit) }}" class="font-semibold hover:underline">{{ $b['audit']->prodi->nama_prodi ?? '-' }}</a>
                                    <span class="text-slate-500">· {{ $b['audit']->nama_audit }} · {{ $b['alasan'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>
        @endforeach

        @if($tanpaPertanyaan > 0)
            <p class="text-sm text-slate-500">{{ $tanpaPertanyaan }} prodi pada tahun {{ $tahun }} belum punya pertanyaan, jadi tidak masuk rekapitulasi.</p>
        @endif

        <!-- ================= GRAFIK ================= -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">

            <!-- Grafik 1: nilai tiap prodi terhadap batas 3.00 -->
            <section class="card overflow-hidden" aria-labelledby="grafik-prodi">
                <div class="card-head">
                    <h2 id="grafik-prodi" class="section-title">Nilai tiap prodi · {{ $tahun }}</h2>
                    <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="Pilih standar untuk grafik">
                        @foreach($kunciStandar as $i => $key)
                            <button type="button" role="tab" @click="std = {{ $i }}"
                                    :aria-selected="(std === {{ $i }}).toString()"
                                    :class="std === {{ $i }} ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="min-h-[36px] rounded-lg px-3 text-xs font-bold transition">{{ \Illuminate\Support\Str::limit($pendek($meta[$key]['title']), 14, '') }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="p-4 sm:p-6 space-y-3">
                    @foreach($kunciStandar as $i => $key)
                        @php
                            $semuaBaris = collect($kotak[$key]['sesuai'])->merge($kotak[$key]['belum'])->sortByDesc('nilai')->values();
                        @endphp
                        <div x-show="std === {{ $i }}" x-cloak>
                            <p class="mb-3 text-sm font-semibold text-slate-700">{{ $meta[$key]['title'] }}</p>

                            @if($semuaBaris->isEmpty())
                                <p class="text-sm italic text-slate-500">Belum ada prodi yang dinilai pada tahun ini.</p>
                            @else
                                <div class="grid grid-cols-[minmax(0,8.5rem)_1fr_2.75rem] sm:grid-cols-[minmax(0,12rem)_1fr_3rem] gap-x-3 gap-y-2 items-center max-h-[30rem] overflow-y-auto pr-1">
                                    <span></span>
                                    <span class="relative h-5">
                                        <span class="absolute -translate-x-1/2 whitespace-nowrap text-[11px] font-bold text-amber-700" style="left: {{ $batas / 4 * 100 }}%">Batas {{ number_format($batas, 2) }}</span>
                                    </span>
                                    <span></span>

                                    @foreach($semuaBaris as $b)
                                        @php $ok = $b['nilai'] >= $batas; @endphp
                                        <span class="truncate text-sm text-slate-700" title="{{ $b['audit']->prodi->nama_prodi ?? '-' }}">{{ $b['audit']->prodi->nama_prodi ?? '-' }}</span>
                                        <span class="relative h-5 rounded bg-slate-100" role="img" aria-label="Nilai {{ number_format($b['nilai'], 2) }}">
                                            <span class="absolute inset-y-0 left-0 rounded {{ $ok ? 'bg-blue-800' : 'bg-blue-200' }}" style="width: {{ min(100, $b['nilai'] / 4 * 100) }}%"></span>
                                            <span class="absolute -inset-y-0.5 w-0.5 bg-amber-500" style="left: {{ $batas / 4 * 100 }}%"></span>
                                        </span>
                                        <span class="text-right text-sm font-bold {{ $ok ? 'text-blue-900' : 'text-sky-600' }}">{{ number_format($b['nilai'], 2) }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <p class="flex flex-wrap gap-x-4 gap-y-1 pt-2 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-blue-800"></span>Sesuai ({{ number_format($batas, 2) }} ke atas)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-blue-200 ring-1 ring-blue-300"></span>Belum sesuai</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-0.5 bg-amber-500"></span>Batas minimum</span>
                    </p>
                </div>
            </section>

            <!-- Grafik 2: perbandingan antar tahun -->
            <section class="card overflow-hidden" aria-labelledby="grafik-tahun">
                <div class="card-head">
                    <h2 id="grafik-tahun" class="section-title">Perbandingan antar tahun</h2>
                    <div class="inline-flex rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Pilih ukuran">
                        <button type="button" role="tab" @click="metrik = 'nilai'" :aria-selected="(metrik === 'nilai').toString()"
                                :class="metrik === 'nilai' ? 'bg-white text-blue-900 shadow-sm' : 'text-slate-600'"
                                class="min-h-[36px] rounded-lg px-3 text-xs font-bold transition">Rata-rata nilai</button>
                        <button type="button" role="tab" @click="metrik = 'persen'" :aria-selected="(metrik === 'persen').toString()"
                                :class="metrik === 'persen' ? 'bg-white text-blue-900 shadow-sm' : 'text-slate-600'"
                                class="min-h-[36px] rounded-lg px-3 text-xs font-bold transition">% prodi sesuai</button>
                    </div>
                </div>

                <div class="p-4 sm:p-6 space-y-3">
                    @if(count($tahunTren) === 0)
                        <p class="text-sm italic text-slate-500">Grafik muncul setelah ada prodi yang dinilai.</p>
                    @else
                        @if(count($tahunTren) > 1)
                            <!-- Pilih tahun yang ditampilkan di grafik -->
                            <form method="GET" action="{{ route('rekap.index') }}#grafik-tahun" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                                <input type="hidden" name="tahun" value="{{ $tahun }}">
                                <input type="hidden" name="g" value="1">
                                <input type="hidden" name="metrik" :value="metrik">
                                <fieldset>
                                    <legend class="text-xs font-semibold text-slate-600">Tahun yang ditampilkan di grafik</legend>
                                    <div class="mt-2 flex flex-wrap items-center gap-2">
                                        @foreach(array_reverse($tahunTren) as $th)
                                            <label class="cursor-pointer">
                                                <input type="checkbox" name="bandingkan[]" value="{{ $th }}" @checked(in_array($th, $tahunGrafik, true)) onchange="this.form.submit()" class="peer sr-only">
                                                <span class="inline-flex min-h-[36px] items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-bold text-slate-600 transition hover:border-slate-400 peer-checked:border-blue-800 peer-checked:bg-blue-800 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-blue-100">{{ $th }}</span>
                                            </label>
                                        @endforeach

                                        <span class="mx-1 hidden h-5 w-px bg-slate-300 sm:block"></span>
                                        <a href="{{ route('rekap.index', ['tahun' => $tahun, 'bandingkan' => $tahunTren]) }}#grafik-tahun" class="text-xs font-semibold text-blue-700 hover:underline">Semua tahun</a>
                                        @if(count($tahunTren) > 3)
                                            <a href="{{ route('rekap.index', ['tahun' => $tahun, 'bandingkan' => array_slice($tahunTren, -3)]) }}#grafik-tahun" class="text-xs font-semibold text-blue-700 hover:underline">3 tahun terakhir</a>
                                        @endif
                                    </div>
                                </fieldset>
                            </form>
                        @endif

                        @if(count($tahunGrafik) === 0)
                            <p class="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm italic text-slate-500">Centang minimal satu tahun untuk menampilkan grafik.</p>
                        @else
                        @php
                            $W = 640; $H = 300; $mL = 46; $mR = 28; $mT = 28; $mB = 40;
                            $pw = $W - $mL - $mR; $ph = $H - $mT - $mB; $n = count($tahunGrafik);
                            $px = fn ($i) => $n > 1 ? $mL + $pw * $i / ($n - 1) : $mL + $pw / 2;
                        @endphp

                        @foreach(['nilai', 'persen'] as $m)
                            @php
                                $maks  = $m === 'nilai' ? 4 : 100;
                                $py    = fn ($v) => $mT + $ph * (1 - $v / $maks);
                                $garis = $m === 'nilai' ? [0, 1, 2, 3, 4] : [0, 25, 50, 75, 100];
                            @endphp
                            <div x-show="metrik === '{{ $m }}'" x-cloak>
                                <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" role="img"
                                     aria-label="Grafik {{ $m === 'nilai' ? 'rata-rata nilai' : 'persentase prodi sesuai' }} tiap standar per tahun">
                                    @foreach($garis as $g)
                                        <line x1="{{ $mL }}" x2="{{ $W - $mR }}" y1="{{ $py($g) }}" y2="{{ $py($g) }}" stroke="#e2e8f0" stroke-width="1"/>
                                        <text x="{{ $mL - 8 }}" y="{{ $py($g) + 4 }}" text-anchor="end" font-size="11" fill="#64748b">{{ $m === 'nilai' ? number_format($g, 1) : $g . '%' }}</text>
                                    @endforeach

                                    @if($m === 'nilai')
                                        <line x1="{{ $mL }}" x2="{{ $W - $mR }}" y1="{{ $py($batas) }}" y2="{{ $py($batas) }}" stroke="#f59e0b" stroke-width="2" stroke-dasharray="6 4"/>
                                        <text x="{{ $W - $mR }}" y="{{ $py($batas) - 6 }}" text-anchor="end" font-size="11" font-weight="700" fill="#b45309">Batas {{ number_format($batas, 2) }}</text>
                                    @endif

                                    @foreach($tahunGrafik as $i => $th)
                                        <text x="{{ $px($i) }}" y="{{ $H - 14 }}" text-anchor="middle" font-size="12" font-weight="600" fill="#475569">{{ $th }}</text>
                                    @endforeach

                                    @foreach($kunciStandar as $si => $key)
                                        @php
                                            $titik = [];
                                            foreach ($tahunGrafik as $i => $th) {
                                                $v = $tren[$key][$th][$m === 'nilai' ? 'rata' : 'persen'] ?? null;
                                                if ($v !== null) {
                                                    $titik[] = ['x' => $px($i), 'y' => $py($v), 'v' => $v, 'th' => $th];
                                                }
                                            }
                                            $wr = $warna[$si % count($warna)];
                                        @endphp

                                        @if(count($titik) > 1)
                                            <polyline fill="none" stroke="{{ $wr }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"
                                                      points="{{ collect($titik)->map(fn ($t) => round($t['x'], 1) . ',' . round($t['y'], 1))->implode(' ') }}"/>
                                        @endif

                                        @foreach($titik as $t)
                                            <circle cx="{{ round($t['x'], 1) }}" cy="{{ round($t['y'], 1) }}" r="4.5" fill="{{ $wr }}" stroke="#ffffff" stroke-width="2">
                                                <title>{{ $pendek($meta[$key]['title']) }} {{ $t['th'] }}: {{ $m === 'nilai' ? number_format($t['v'], 2) : $t['v'] . '%' }}</title>
                                            </circle>
                                            @if($n <= 4)
                                                <text x="{{ round($t['x'], 1) }}" y="{{ round($t['y'], 1) - 9 }}" text-anchor="middle" font-size="10" font-weight="700" fill="{{ $wr }}">{{ $m === 'nilai' ? number_format($t['v'], 2) : $t['v'] . '%' }}</text>
                                            @endif
                                        @endforeach
                                    @endforeach
                                </svg>
                            </div>
                        @endforeach

                        <!-- Keterangan warna -->
                        <p class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                            @foreach($kunciStandar as $si => $key)
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $warna[$si % count($warna)] }}"></span>{{ $pendek($meta[$key]['title']) }}
                                </span>
                            @endforeach
                            <span class="inline-flex items-center gap-1.5" x-show="metrik === 'nilai'"><span class="h-0.5 w-4 bg-amber-500"></span>Batas minimum</span>
                        </p>

                        @if(count($tahunTren) < 2)
                            <p class="text-xs text-slate-500">Perbandingan akan terlihat setelah ada data penilaian minimal dua tahun.</p>
                        @elseif($n < 2)
                            <p class="text-xs text-slate-500">Centang minimal dua tahun supaya garis perbandingan terlihat.</p>
                        @endif

                        <!-- Angka lengkap (untuk dibaca teliti) -->
                        <details class="text-sm">
                            <summary class="cursor-pointer font-semibold text-slate-700">Lihat angka per tahun</summary>
                            <div class="mt-2 overflow-x-auto">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Tahun</th>
                                            @foreach($kunciStandar as $key)<th>{{ $pendek($meta[$key]['title']) }}</th>@endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach(array_reverse($tahunGrafik) as $th)
                                            <tr>
                                                <td class="font-bold text-slate-800">{{ $th }}</td>
                                                @foreach($kunciStandar as $key)
                                                    @php $r = $tren[$key][$th] ?? null; @endphp
                                                    <td>
                                                        @if($r && $r['dinilai'] > 0)
                                                            <span class="font-bold {{ $r['rata'] >= $batas ? 'text-blue-900' : 'text-sky-600' }}">{{ number_format($r['rata'], 2) }}</span>
                                                            <span class="text-xs text-slate-500">({{ $r['sesuai'] }}/{{ $r['dinilai'] }} sesuai)</span>
                                                        @else
                                                            <span class="text-slate-400">–</span>
                                                        @endif
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                        @endif
                    @endif
                </div>
            </section>
        </div>
    @endif
</div>
@endsection