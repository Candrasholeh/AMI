@extends('layouts.admin')

@section('title', 'Dashboard - SI-AMI UNIPDU')

@section('content')
@php
    // 3 tahap utama yang dipantau admin
    $kartu = [
        ['key' => 'auditi',  'label' => 'Auditi sedang mengisi',  'garis' => 'border-t-amber-400',   'angka' => 'text-amber-700'],
        ['key' => 'auditor', 'label' => 'Auditor sedang menilai', 'garis' => 'border-t-sky-500',     'angka' => 'text-sky-700'],
        ['key' => 'selesai', 'label' => 'Selesai tahun ' . $tahunIni,                'garis' => 'border-t-emerald-500', 'angka' => 'text-emerald-700'],
    ];
    $tampil = $berjalan->take(5);
@endphp

<div x-data="{ panduan: false }" x-effect="document.body.classList.toggle('overflow-hidden', panduan)" class="space-y-6">

    <!-- Judul -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-sub">Posisi seluruh kegiatan audit saat ini.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="panduan = true" class="btn btn-secondary">
                <i data-lucide="book-open" class="w-4 h-4"></i><span>Panduan AMI</span>
            </button>
            <a href="{{ route('audit.index') }}#tambah" class="btn btn-primary">
                <i data-lucide="plus" class="w-4 h-4"></i><span>Buat audit baru</span>
            </a>
        </div>
    </div>

    @if($total === 0)
        <div class="empty">
            <i data-lucide="inbox" class="w-10 h-10 mx-auto text-slate-300"></i>
            <p class="mt-2 font-semibold text-slate-700">Belum ada kegiatan audit.</p>
            <p class="text-sm">Buat kegiatan pertama agar ringkasan muncul di sini.</p>
        </div>
    @else

        @if($tanpaPertanyaan->count() > 0)
            <div class="alert bg-amber-50 border-amber-200 text-amber-900" role="alert">
                <i data-lucide="alert-triangle" class="w-5 h-5 flex-none mt-0.5"></i>
                <p>
                    <strong>{{ $tanpaPertanyaan->count() }} kegiatan belum punya pertanyaan</strong>, sehingga auditi belum bisa mengisi.
                    <a href="{{ route('audit.index', ['tahun' => 'semua']) }}#daftar-audit" class="font-semibold underline">Lihat kegiatan</a>
                </p>
            </div>
        @endif

        <!-- Tiga angka utama -->
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4" aria-label="Ringkasan tahap">
            @foreach($kartu as $k)
                <a href="{{ route('audit.index', ['tahap' => $k['key'], 'tahun' => $k['key'] === 'selesai' ? $tahunIni : 'semua']) }}#daftar-audit"
                   class="block rounded-2xl bg-white border border-slate-200 border-t-4 {{ $k['garis'] }} p-5 shadow-sm hover:shadow-md transition">
                    <p class="text-sm font-semibold text-slate-600">{{ $k['label'] }}</p>
                    <p class="mt-2 flex items-baseline gap-2">
                        <span class="text-5xl font-extrabold leading-none {{ $k['angka'] }}">{{ $counts[$k['key']] }}</span>
                        <span class="text-sm text-slate-500">kegiatan</span>
                    </p>
                </a>
            @endforeach
        </section>

        <p class="text-sm text-slate-500">
            Belum dimulai:
            <a href="{{ route('audit.index', ['tahap' => 'belum', 'tahun' => 'semua']) }}#daftar-audit" class="font-semibold text-brand-700 hover:underline">{{ $counts['belum'] }} kegiatan</a>
        </p>

        <!-- Sedang berjalan -->
        <section class="card overflow-hidden" aria-labelledby="berjalan">
            <div class="card-head">
                <h2 id="berjalan" class="section-title">Sedang berjalan</h2>
                @if($berjalan->count() > 5)
                    <a href="{{ route('audit.index', ['tahun' => 'semua']) }}#daftar-audit" class="text-sm font-semibold text-brand-700 hover:underline">Lihat semua ({{ $berjalan->count() }})</a>
                @endif
            </div>

            <ul class="divide-y divide-slate-100">
                @forelse($tampil as $a)
                    @php
                        $key    = $a->tahapKey();   // auditi | auditor
                        $sisa   = $a->sisaHari($key);
                        $pg     = $progress[$a->id_audit] ?? null;
                        $jumlah = $pg->total ?? 0;
                        $isi    = $key === 'auditi' ? ($pg->terisi ?? 0) : ($pg->dinilai ?? 0);
                        $persen = $jumlah > 0 ? (int) round($isi / $jumlah * 100) : 0;
                    @endphp
                    <li>
                        <a href="{{ route('audit.show', $a->id_audit) }}" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 hover:bg-slate-50 transition">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-900 break-words">{{ $a->nama_audit }}</p>
                                <p class="text-sm text-slate-500">
                                    {{ $a->prodi->nama_prodi ?? '-' }}
                                    <span class="mx-1">·</span>
                                    <span class="font-semibold {{ $key === 'auditi' ? 'text-amber-700' : 'text-sky-700' }}">{{ $key === 'auditi' ? 'Auditi mengisi' : 'Auditor menilai' }}</span>
                                </p>
                            </div>

                            <div class="sm:w-56 flex-none">
                                @if($jumlah > 0)
                                    <div class="flex items-center justify-between text-xs text-slate-600 mb-1">
                                        <span>{{ $key === 'auditi' ? 'Terisi' : 'Dinilai' }} {{ $isi }} dari {{ $jumlah }}</span>
                                        @if($sisa !== null)
                                            <span class="font-semibold {{ $sisa <= 3 ? 'text-rose-700' : 'text-slate-600' }}">{{ $sisa <= 0 ? 'Berakhir hari ini' : $sisa . ' hari lagi' }}</span>
                                        @endif
                                    </div>
                                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full {{ $key === 'auditi' ? 'bg-amber-500' : 'bg-sky-500' }}" style="width: {{ $persen }}%"></div>
                                    </div>
                                @else
                                    <p class="text-xs font-semibold text-rose-700">Belum ada pertanyaan</p>
                                @endif
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="px-6 py-8 text-center text-sm text-slate-500">Tidak ada kegiatan yang sedang berjalan.</li>
                @endforelse
            </ul>
        </section>
    @endif

    <!-- Jendela Panduan AMI (unggah / ganti / hapus) -->
    <div x-show="panduan" x-cloak x-transition.opacity.duration.150ms class="modal-wrap" role="dialog" aria-modal="true" aria-labelledby="panduan-judul">
        <div @click.outside="panduan = false" class="modal-panel sm:max-w-lg">
            <div class="modal-head">
                <h2 id="panduan-judul" class="section-title">Panduan AMI</h2>
                <button type="button" @click="panduan = false" class="btn-icon text-slate-500 hover:bg-slate-100" aria-label="Tutup">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="p-5 space-y-5">
                @if($panduan)
                    <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <span class="flex-none grid h-11 w-11 place-items-center rounded-xl bg-brand-100 text-brand-800">
                            <i data-lucide="file-text" class="w-5 h-5"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-slate-900 break-words">{{ $panduan['nama'] }}</p>
                            <p class="text-xs text-slate-500">
                                {{ strtoupper($panduan['ekstensi']) }} · {{ $panduan['ukuran_teks'] }}@if($panduan['diunggah']) · diunggah {{ $panduan['diunggah']->format('d M Y') }}@endif
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('panduan.unduh') }}" class="btn btn-secondary btn-sm">
                                    <i data-lucide="download" class="w-4 h-4"></i><span>Unduh</span>
                                </a>
                                <form action="{{ route('panduan.hapus') }}" method="POST"
                                      onsubmit="return confirm('Hapus file panduan? Auditor dan auditi tidak bisa lagi mengunduhnya.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i><span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <p class="text-sm text-slate-600">Belum ada file panduan. Unggah satu file agar auditor dan auditi bisa mengunduhnya dari Beranda.</p>
                @endif

                <form action="{{ route('panduan.simpan') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <label for="berkas-panduan" class="label">{{ $panduan ? 'Ganti dengan file baru' : 'Pilih file panduan' }}</label>
                        <input id="berkas-panduan" type="file" name="berkas" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx"
                               class="w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-3 file:min-h-[44px] file:border-0 file:bg-brand-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand-800 hover:file:bg-brand-200">
                        <p class="hint">PDF, Word, Excel, atau PowerPoint, maksimal 20 MB. Hanya satu file: file baru menggantikan yang lama.</p>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn btn-primary">
                            <i data-lucide="upload" class="w-4 h-4"></i><span>{{ $panduan ? 'Ganti file' : 'Unggah' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection