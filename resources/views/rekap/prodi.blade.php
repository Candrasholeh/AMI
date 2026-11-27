@extends('layouts.app')

@section('title', 'Rekapitulasi Prodi - SI-AMI UNIPDU')

@section('content')
@php
    $kunci  = array_keys($meta);
    $pendek = fn ($t) => preg_replace('/^Standar\s+/i', '', $t);
    $warna  = ['#1e3a8a', '#2563eb', '#38bdf8', '#0ea5e9', '#6366f1'];   // warna garis per standar

    // Tampilan perubahan nilai: [teks, kelas warna, ikon], atau null bila tidak ada pembanding
    $ubah = function ($d) {
        if ($d === null) return null;
        if (abs($d) < 0.005) return ['Tetap', 'text-slate-500', 'minus'];
        return $d > 0
            ? ['Naik ' . number_format($d, 2), 'text-emerald-700', 'trending-up']
            : ['Turun ' . number_format(abs($d), 2), 'text-rose-700', 'trending-down'];
    };
@endphp

<div x-data="{ std: 0, buka: false, pilih(i) { if (this.std === i) { this.buka = !this.buka; } else { this.std = i; this.buka = true; } } }" class="space-y-6">

    <!-- Judul + pilih tahun -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Rekapitulasi prodi</h1>
            <p class="page-sub">
                Perkembangan nilai {{ $namaProdi ? $namaProdi : 'prodi Anda' }} dari tahun ke tahun, untuk melihat ada peningkatan atau tidak.
                Sesuai berarti nilai <strong>{{ number_format($batas, 2) }} ke atas</strong>.
            </p>
        </div>
        @if(count($tahunData) > 1)
            <form method="GET" action="{{ route('rekapprodi.index') }}" class="flex-none">
                <label for="rekap-tahun" class="label">Tahun</label>
                <select id="rekap-tahun" name="tahun" onchange="this.form.submit()" class="input sm:w-40">
                    @foreach(array_reverse($tahunData) as $th)
                        <option value="{{ $th }}" @selected($th === $tahun)>{{ $th }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if(!Auth::user()->prodi_id)
        <div class="empty">
            <i data-lucide="user-x" class="w-10 h-10 mx-auto text-slate-300"></i>
            <p class="mt-2 font-semibold text-slate-700">Akun Anda belum terhubung ke program studi.</p>
            <p class="text-sm">Hubungi admin untuk mengisi prodi pada akun Anda.</p>
        </div>

    @elseif($tahun === null)
        <div class="empty">
            <i data-lucide="bar-chart-3" class="w-10 h-10 mx-auto text-slate-300"></i>
            <p class="mt-2 font-semibold text-slate-700">Belum ada hasil penilaian untuk prodi Anda.</p>
            <p class="text-sm">
                {{ count($belumDinilai) > 0
                    ? 'Penilaian auditor belum dibuka. Hasilnya akan tampil di sini setelah auditor mulai menilai.'
                    : 'Rekapitulasi muncul setelah auditor menilai audit prodi Anda.' }}
            </p>
        </div>

    @else
        <!-- ================= RINGKASAN ================= -->
        @php
            $uUmum = $ubah($perubahan['umum']);
        @endphp
        <section class="card card-body flex flex-wrap items-center justify-between gap-5" aria-label="Ringkasan tahun {{ $tahun }}">
            <div>
                <p class="text-sm font-semibold text-slate-600">Nilai rata-rata prodi · {{ $tahun }}</p>
                <p class="mt-1 flex items-baseline gap-1.5">
                    <span class="text-5xl font-extrabold leading-none text-blue-900">{{ number_format($ringkas[$tahun], 2) }}</span>
                    <span class="text-xl font-bold text-slate-400">/ 4.00</span>
                </p>
            </div>

            <div class="max-w-md">
                @if($uUmum && $sebelumnya)
                    <p class="inline-flex items-center gap-2 text-lg font-extrabold {{ $uUmum[1] }}">
                        <i data-lucide="{{ $uUmum[2] }}" class="w-6 h-6"></i>
                        {{ $uUmum[0] }}
                    </p>
                    <p class="mt-1 text-sm text-slate-600">
                        dibandingkan {{ $sebelumnya }} (nilai sebelumnya {{ number_format($ringkas[$sebelumnya], 2) }}).
                    </p>
                @else
                    <p class="text-sm text-slate-600">
                        Ini tahun pertama yang sudah dinilai. Perbandingan akan muncul setelah ada hasil di tahun berikutnya.
                    </p>
                @endif
            </div>
        </section>

        <!-- ================= 3 KOTAK STANDAR ================= -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4" aria-label="Nilai tiap standar tahun {{ $tahun }}">
            @foreach($kunci as $i => $key)
                @php
                    $d      = $data[$tahun][$key] ?? null;
                    $sesuai = $d && $d['nilai'] >= $batas;
                    $u      = $d ? $ubah($perubahan['standar'][$key] ?? null) : null;
                @endphp
                <button type="button" @click="pilih({{ $i }})"
                        :aria-expanded="(buka && std === {{ $i }}).toString()"
                        :class="buka && std === {{ $i }} ? 'border-blue-600 ring-4 ring-blue-100' : 'border-slate-200 hover:border-slate-400'"
                        class="text-left rounded-2xl border bg-white p-5 shadow-sm transition">
                    <p class="text-sm font-bold text-slate-700">{{ $meta[$key]['title'] }}</p>

                    @if($d)
                        <p class="mt-3 flex items-baseline gap-1">
                            <span class="text-5xl font-extrabold leading-none text-blue-900">{{ number_format($d['nilai'], 2) }}</span>
                            <span class="text-xl font-bold text-slate-400">/4</span>
                        </p>

                        <p class="mt-2">
                            <span class="badge {{ $sesuai ? 'bg-blue-800 text-white' : 'bg-blue-100 text-blue-800' }}">
                                {{ $sesuai ? 'Sesuai' : 'Belum sesuai' }}
                            </span>
                        </p>

                        <!-- Bar nilai dengan garis batas minimum -->
                        <div class="relative mt-4 h-3 rounded-full bg-slate-100" role="img"
                             aria-label="Nilai {{ number_format($d['nilai'], 2) }} dari 4, batas minimum {{ number_format($batas, 2) }}">
                            <div class="h-full rounded-full {{ $sesuai ? 'bg-blue-800' : 'bg-blue-200' }}" style="width: {{ min(100, $d['nilai'] / 4 * 100) }}%"></div>
                            <span class="absolute -top-1 h-5 w-0.5 bg-amber-500" style="left: {{ $batas / 4 * 100 }}%" title="Batas minimum {{ number_format($batas, 2) }}"></span>
                        </div>
                        @unless($sesuai)
                            <p class="mt-1.5 text-xs font-semibold text-amber-700">Kurang {{ number_format($batas - $d['nilai'], 2) }} dari batas {{ number_format($batas, 2) }}</p>
                        @endunless

                        @if($u && $sebelumnya)
                            <p class="mt-3 inline-flex items-center gap-1.5 text-sm font-bold {{ $u[1] }}">
                                <i data-lucide="{{ $u[2] }}" class="w-4 h-4"></i>
                                {{ $u[0] }} dari {{ $sebelumnya }}
                            </p>
                        @endif
                    @else
                        <p class="mt-4 text-sm italic text-slate-500">Belum ada nilai pada tahun ini.</p>
                    @endif

                    <p class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-blue-700">
                        <span x-text="buka && std === {{ $i }} ? 'Tutup rincian' : 'Lihat rincian'">Lihat rincian</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition" :class="buka && std === {{ $i }} && 'rotate-180'"></i>
                    </p>
                </button>
            @endforeach
        </section>

        <!-- ================= RINCIAN (muncul saat kotak diklik) ================= -->
        @foreach($kunci as $i => $key)
            @php $d = $data[$tahun][$key] ?? null; @endphp
            <section x-show="buka && std === {{ $i }}" x-cloak class="card card-body space-y-4" aria-label="Rincian {{ $meta[$key]['title'] }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="section-title">{{ $meta[$key]['title'] }} · {{ $tahun }}</h2>
                    <button type="button" @click="buka = false" class="btn btn-secondary btn-sm">Tutup</button>
                </div>

                @if($d)
                    <div>
                        <p class="mb-2 text-xs font-semibold text-slate-500">Nilai tiap bab{{ $sebelumnya ? ' (perubahan dari ' . $sebelumnya . ')' : '' }}</p>
                        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                            @foreach($d['bab'] as $bab)
                                @php
                                    $kb  = mb_strtolower(trim($bab['title']));
                                    $ub  = $ubah($perubahan['bab'][$key][$kb] ?? null);
                                    $oke = $bab['nilai'] >= $batas;
                                @endphp
                                <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                                    <span class="min-w-0 text-sm font-semibold text-slate-800">{{ $pendek($bab['title']) }}</span>
                                    <span class="flex items-center gap-3">
                                        @if($ub)
                                            <span class="inline-flex items-center gap-1 text-xs font-bold {{ $ub[1] }}"><i data-lucide="{{ $ub[2] }}" class="w-3.5 h-3.5"></i>{{ $ub[0] }}</span>
                                        @endif
                                        <span class="text-lg font-extrabold {{ $oke ? 'text-blue-900' : 'text-sky-600' }}">{{ number_format($bab['nilai'], 2) }}</span>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div>
                        <p class="mb-1 text-xs font-semibold text-slate-500">Kesimpulan auditor</p>
                        @if($d['kesimpulan'])
                            <p class="text-sm text-slate-800 whitespace-pre-line">{{ $d['kesimpulan'] }}</p>
                        @else
                            <p class="text-sm italic text-slate-500">Belum ada kesimpulan dari auditor.</p>
                        @endif
                    </div>

                    @unless($d['final'])
                        <p class="text-xs text-slate-500">Penilaian masih berjalan, nilai masih bisa berubah.</p>
                    @endunless
                @else
                    <p class="text-sm italic text-slate-500">Belum ada nilai untuk standar ini pada tahun {{ $tahun }}.</p>
                @endif
            </section>
        @endforeach

        <!-- ================= GRAFIK PERBANDINGAN ANTAR TAHUN ================= -->
        <section class="card overflow-hidden" aria-labelledby="grafik-tahun">
            <div class="card-head">
                <h2 id="grafik-tahun" class="section-title">Perkembangan dari tahun ke tahun</h2>
            </div>

            <div class="p-4 sm:p-6 space-y-3">
                @php
                    $W = 640; $H = 300; $mL = 46; $mR = 28; $mT = 28; $mB = 40;
                    $pw = $W - $mL - $mR; $ph = $H - $mT - $mB; $n = count($tahunGrafik);
                    $px = fn ($i) => $n > 1 ? $mL + $pw * $i / ($n - 1) : $mL + $pw / 2;
                    $py = fn ($v) => $mT + $ph * (1 - $v / 4);
                @endphp

                @if(count($tahunData) > 1)
                    <!-- Pilih tahun yang ditampilkan di grafik -->
                    <form method="GET" action="{{ route('rekapprodi.index') }}#grafik-tahun" class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <input type="hidden" name="g" value="1">
                        <fieldset>
                            <legend class="text-xs font-semibold text-slate-600">Tahun yang ditampilkan di grafik</legend>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                @foreach(array_reverse($tahunData) as $th)
                                    <label class="cursor-pointer">
                                        <input type="checkbox" name="bandingkan[]" value="{{ $th }}" @checked(in_array($th, $tahunGrafik, true)) onchange="this.form.submit()" class="peer sr-only">
                                        <span class="inline-flex min-h-[36px] items-center rounded-lg border border-slate-200 bg-white px-3 text-xs font-bold text-slate-600 transition hover:border-slate-400 peer-checked:border-blue-800 peer-checked:bg-blue-800 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-blue-100">{{ $th }}</span>
                                    </label>
                                @endforeach

                                <span class="mx-1 hidden h-5 w-px bg-slate-300 sm:block"></span>
                                <a href="{{ route('rekapprodi.index', ['tahun' => $tahun, 'bandingkan' => $tahunData]) }}#grafik-tahun" class="text-xs font-semibold text-blue-700 hover:underline">Semua tahun</a>
                                @if(count($tahunData) > 3)
                                    <a href="{{ route('rekapprodi.index', ['tahun' => $tahun, 'bandingkan' => array_slice($tahunData, -3)]) }}#grafik-tahun" class="text-xs font-semibold text-blue-700 hover:underline">3 tahun terakhir</a>
                                @endif
                            </div>
                        </fieldset>
                    </form>
                @endif

                @if(count($tahunGrafik) === 0)
                    <p class="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-sm italic text-slate-500">Centang minimal satu tahun untuk menampilkan grafik.</p>
                @else

                <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" role="img" aria-label="Grafik nilai tiap standar per tahun">
                    @foreach([0, 1, 2, 3, 4] as $g)
                        <line x1="{{ $mL }}" x2="{{ $W - $mR }}" y1="{{ $py($g) }}" y2="{{ $py($g) }}" stroke="#e2e8f0" stroke-width="1"/>
                        <text x="{{ $mL - 8 }}" y="{{ $py($g) + 4 }}" text-anchor="end" font-size="11" fill="#64748b">{{ number_format($g, 1) }}</text>
                    @endforeach

                    <line x1="{{ $mL }}" x2="{{ $W - $mR }}" y1="{{ $py($batas) }}" y2="{{ $py($batas) }}" stroke="#f59e0b" stroke-width="2" stroke-dasharray="6 4"/>
                    <text x="{{ $W - $mR }}" y="{{ $py($batas) - 6 }}" text-anchor="end" font-size="11" font-weight="700" fill="#b45309">Batas {{ number_format($batas, 2) }}</text>

                    @foreach($tahunGrafik as $i => $th)
                        <text x="{{ $px($i) }}" y="{{ $H - 14 }}" text-anchor="middle" font-size="12" font-weight="600" fill="#475569">{{ $th }}</text>
                    @endforeach

                    @foreach($kunci as $si => $key)
                        @php
                            $titik = [];
                            foreach ($tahunGrafik as $i => $th) {
                                $v = $data[$th][$key]['nilai'] ?? null;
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
                                <title>{{ $pendek($meta[$key]['title']) }} {{ $t['th'] }}: {{ number_format($t['v'], 2) }}</title>
                            </circle>
                            @if($n <= 4)
                                <text x="{{ round($t['x'], 1) }}" y="{{ round($t['y'], 1) - 9 }}" text-anchor="middle" font-size="10" font-weight="700" fill="{{ $wr }}">{{ number_format($t['v'], 2) }}</text>
                            @endif
                        @endforeach
                    @endforeach
                </svg>

                <p class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">
                    @foreach($kunci as $si => $key)
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $warna[$si % count($warna)] }}"></span>{{ $pendek($meta[$key]['title']) }}
                        </span>
                    @endforeach
                    <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-4 bg-amber-500"></span>Batas minimum</span>
                </p>

                @if(count($tahunData) < 2)
                    <p class="text-xs text-slate-500">Grafik perbandingan akan terlihat setelah ada hasil penilaian minimal dua tahun.</p>
                @elseif($n < 2)
                    <p class="text-xs text-slate-500">Centang minimal dua tahun supaya garis perbandingan terlihat.</p>
                @endif

                <!-- Angka lengkap -->
                <details class="text-sm">
                    <summary class="cursor-pointer font-semibold text-slate-700">Lihat angka per tahun</summary>
                    <div class="mt-2 overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Tahun</th>
                                    @foreach($kunci as $key)<th>{{ $pendek($meta[$key]['title']) }}</th>@endforeach
                                    <th>Rata-rata</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(array_reverse($tahunGrafik) as $th)
                                    <tr>
                                        <td class="font-bold text-slate-800">{{ $th }}</td>
                                        @foreach($kunci as $key)
                                            @php $r = $data[$th][$key] ?? null; @endphp
                                            <td>
                                                @if($r)
                                                    <span class="font-bold {{ $r['nilai'] >= $batas ? 'text-blue-900' : 'text-sky-600' }}">{{ number_format($r['nilai'], 2) }}</span>
                                                @else
                                                    <span class="text-slate-400">–</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="font-bold text-slate-800">{{ number_format($ringkas[$th], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
                @endif
            </div>
        </section>

        @if(count($belumDinilai) > 0)
            <p class="text-sm text-slate-500">
                Audit tahun {{ implode(', ', array_keys($belumDinilai)) }} belum masuk tahap penilaian, jadi belum ada nilainya.
            </p>
        @endif
    @endif
</div>
@endsection