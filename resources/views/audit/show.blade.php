@extends(Auth::user()->role === 'admin' ? 'layouts.admin' : 'layouts.app')

@section('title', 'Detail Audit - ' . $audit->nama_audit)

@section('content')
@php
    $role     = Auth::user()->role;
    $dlAuditi = $audit->deadline_auditi ? $audit->deadline_auditi->format('d M Y') : '-';
    $dlAuditor = $audit->deadline_auditor ? $audit->deadline_auditor->format('d M Y') : '-';
    $mulaiAuditi  = $audit->tanggal_mulai ? $audit->tanggal_mulai->format('d M Y') : '-';
    $mulaiAuditor = $audit->mulaiUntuk('auditor') ? $audit->mulaiUntuk('auditor')->format('d M Y') : '-';

    // Penguncian: 'belum' | 'buka' | 'terkunci' (null untuk admin)
    $fase    = $role === 'admin' ? null : $audit->faseUntuk($role);
    $canEdit = $fase === 'buka';
    $auditorBelumMulai = $audit->faseUntuk('auditor') === 'belum';

    // Arti skor, sesuai Form Daftar Tilik
    $skorArti = [
        0 => 'Tidak dilaksanakan dan tidak tersedia bukti',
        1 => 'Belum terpenuhi / bukti tidak memadai',
        2 => 'Terpenuhi sebagian / pelaksanaan belum sepenuhnya sesuai standar',
        3 => 'Terpenuhi dan sesuai standar, tetapi bukti/dokumentasi belum lengkap',
        4 => 'Terpenuhi, bukti lengkap, sesuai standar, dan dilaksanakan secara konsisten',
    ];
@endphp

<div x-data="{ 
    activeStandar: Number((function () { try { return sessionStorage.getItem('std-{{ $audit->id_audit }}'); } catch (e) { return 0; } })() || 0),
    get currentStandar() { return Math.min(this.activeStandar, {{ max(0, $audit->standars->count() - 1) }}); },
    setStandar(i) { this.activeStandar = i; try { sessionStorage.setItem('std-{{ $audit->id_audit }}', i); } catch (e) {} },
    skorLabel: {{ json_encode($skorArti, JSON_UNESCAPED_UNICODE) }},
    skorTone: [
        'bg-rose-50 text-rose-800 border-rose-200',
        'bg-rose-50 text-rose-800 border-rose-200',
        'bg-amber-50 text-amber-900 border-amber-200',
        'bg-sky-50 text-sky-800 border-sky-200',
        'bg-emerald-50 text-emerald-800 border-emerald-200'
    ],
    showImportModal: false, 
    showPreviewModal: false, 
    rawPreviewUrl: '',
    hasUnsavedChanges: false,
    hasUnsavedLaporan: false,
    isSubmitting: false,

    get isDirty() {
        return !this.isSubmitting && (this.hasUnsavedChanges || this.hasUnsavedLaporan);
    },

    markDirty() {
        this.hasUnsavedChanges = true;
    },
    
    // Convert URL biasa menjadi URL Preview/Embed khusus Iframe
    get embedPreviewUrl() {
        let url = this.rawPreviewUrl;
        if (!url) return '';
        
        // 1. YouTube (Convert ke format /embed/)
        let ytMatch = url.match(/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([\w-]{11})/);
        if (ytMatch && ytMatch[1]) {
            return 'https://www.youtube.com/embed/' + ytMatch[1];
        }

        // 2. Google Drive File (Convert ke format /preview)
        let gdriveMatch = url.match(/drive\.google\.com\/file\/d\/([^\/]+)/);
        if (gdriveMatch && gdriveMatch[1]) {
            return 'https://drive.google.com/file/d/' + gdriveMatch[1] + '/preview';
        }

        // 3. Google Docs / Sheets / Slides (Convert ke format /preview)
        let gdocsMatch = url.match(/docs\.google\.com\/(document|spreadsheets|presentation)\/d\/([^\/]+)/);
        if (gdocsMatch && gdocsMatch[1] && gdocsMatch[2]) {
            return 'https://docs.google.com/' + gdocsMatch[1] + '/d/' + gdocsMatch[2] + '/preview';
        }

        return url;
    }
}"
x-init="
    window.addEventListener('beforeunload', (e) => {
        if (isDirty) {
            e.preventDefault();
            e.returnValue = 'PERUBAHAN BELUM TERSIMPAN!!, Apakah Anda yakin tidak ingin menyimpan perubahan?';
            return e.returnValue;
        }
    });

    document.addEventListener('click', (e) => {
        if (!isDirty) return;
        const link = e.target.closest('a[href]');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (link.target === '_blank' || href.startsWith('#') || href.startsWith('javascript:')) return;
        if (!confirm('PERUBAHAN BELUM TERSIMPAN!!, Apakah Anda yakin tidak ingin menyimpan perubahan?')) {
            e.preventDefault();
        }
    }, true);
"
x-effect="document.body.classList.toggle('overflow-hidden', showImportModal || showPreviewModal)" class="space-y-5">

    <!-- Kepala halaman -->
    <div class="card card-body">
        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div class="flex items-start gap-3 min-w-0">
                <a href="{{ $role === 'admin' ? route('admin.dashboard') : route('audit.index') }}" class="btn-icon flex-none bg-white border border-slate-300 text-slate-600 hover:bg-slate-50" title="Kembali" aria-label="Kembali">
                    <i data-lucide="arrow-left" class="w-5 h-5"></i>
                </a>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="page-title break-words">{{ $audit->nama_audit }}</h1>
                        @if($fase === 'terkunci')
                            <span class="badge bg-slate-200 text-slate-700"><i data-lucide="lock" class="w-3.5 h-3.5"></i> Terkunci</span>
                        @elseif($fase === 'belum')
                            <span class="badge bg-sky-100 text-sky-800"><i data-lucide="clock" class="w-3.5 h-3.5"></i> {{ $role === 'auditor' ? 'Menunggu auditi' : 'Belum dibuka' }}</span>
                        @elseif($fase === 'buka')
                            <span class="badge badge-ok"><i data-lucide="pencil" class="w-3.5 h-3.5"></i> {{ $role === 'auditor' ? 'Terbuka untuk penilaian' : 'Terbuka untuk pengisian' }}</span>
                        @endif
                    </div>
                    <dl class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-x-8 gap-y-2 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Fakultas</dt>
                            <dd class="font-semibold text-slate-800">{{ $audit->fakultas->nama_fakultas ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Program studi</dt>
                            <dd class="font-semibold text-slate-800">{{ $audit->prodi->nama_prodi ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Auditor</dt>
                            <dd class="font-semibold text-slate-800">{{ $audit->auditor->nama ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 lg:flex-none">
                @if(($role === 'auditi' || $role === 'admin') && $audit->link_surat_pemberitahuan)
                    <a href="{{ $audit->link_surat_pemberitahuan }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary flex-1 sm:flex-none">
                        <i data-lucide="mail" class="w-4 h-4"></i>
                        <span>Surat pemberitahuan</span>
                    </a>
                @endif
                @if(($role === 'auditor' || $role === 'admin') && $audit->link_surat_tugas)
                    <a href="{{ $audit->link_surat_tugas }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary flex-1 sm:flex-none">
                        <i data-lucide="mail" class="w-4 h-4"></i>
                        <span>Surat tugas</span>
                    </a>
                @endif
                <a href="{{ route('audit.exportWord', $audit->id_audit) }}" class="btn btn-secondary flex-1 sm:flex-none">
                    <i data-lucide="download" class="w-4 h-4"></i>
                    <span>Unduh Word</span>
                </a>

                @if($role === 'admin')
                    <form action="{{ route('audit.backup', $audit->id_audit) }}" method="POST" x-data="{ loading: false }" @submit="loading = true" class="contents">
                        @csrf
                        <button type="submit" :disabled="loading" class="btn btn-secondary flex-1 sm:flex-none" title="Unduh semua dokumen bukti (dari link Drive) sebagai ZIP">
                            <i data-lucide="archive" class="w-4 h-4"></i>
                            <span x-text="loading ? 'Memproses, harap tunggu...' : 'Backup link (ZIP)'"></span>
                        </button>
                    </form>
                    <button type="button" @click="showImportModal = true" class="btn btn-primary flex-1 sm:flex-none">
                        <i data-lucide="file-input" class="w-4 h-4"></i>
                        <span>Import pertanyaan</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if($role === 'admin')
        @include('audit._backup-hasil')
    @endif

    <!-- Panduan singkat sesuai peran & status kunci -->
    @if($role === 'auditi' && $fase === 'terkunci')
        <div class="alert bg-slate-100 border-slate-300 text-slate-800" role="status">
            <i data-lucide="lock" class="w-5 h-5 flex-none mt-0.5"></i>
            <div>
                <p class="font-semibold">Pengisian sudah ditutup</p>
                <p>Tenggat auditi berakhir pada <strong>{{ $dlAuditi }}</strong>. Isian Anda terkunci dan hanya bisa dilihat.</p>
            </div>
        </div>
    @elseif($role === 'auditi' && $fase === 'belum')
        <div class="alert bg-sky-50 border-sky-200 text-sky-900" role="status">
            <i data-lucide="clock" class="w-5 h-5 flex-none mt-0.5"></i>
            <div>
                <p class="font-semibold">Pengisian belum dibuka</p>
                <p>Anda bisa mengisi mulai <strong>{{ $mulaiAuditi }}</strong> sampai <strong>{{ $dlAuditi }}</strong>.</p>
            </div>
        </div>
    @elseif($role === 'auditor' && $fase === 'belum')
        <div class="alert bg-sky-50 border-sky-200 text-sky-900" role="status">
            <i data-lucide="clock" class="w-5 h-5 flex-none mt-0.5"></i>
            <div>
                <p class="font-semibold">Penilaian belum dibuka</p>
                <p>Anda boleh melihat isian auditi, tetapi baru bisa menilai mulai <strong>{{ $mulaiAuditor }}</strong>, yaitu setelah tenggat auditi (<strong>{{ $dlAuditi }}</strong>) berakhir.</p>
            </div>
        </div>
    @elseif($role === 'auditor' && $fase === 'terkunci')
        <div class="alert bg-slate-100 border-slate-300 text-slate-800" role="status">
            <i data-lucide="lock" class="w-5 h-5 flex-none mt-0.5"></i>
            <div>
                <p class="font-semibold">Penilaian sudah ditutup</p>
                <p>Tenggat auditor berakhir pada <strong>{{ $dlAuditor }}</strong>. Nilai dan catatan terkunci dan hanya bisa dilihat.</p>
            </div>
        </div>
    @else
        <div class="alert alert-info" role="note">
            <i data-lucide="info" class="w-5 h-5 flex-none mt-0.5"></i>
            <div>
                <p class="font-semibold">Panduan singkat</p>
                @if($role === 'auditi')
                    <p>Tempel link dokumen bukti pada setiap indikator (boleh lebih dari satu), lalu tekan <strong>Simpan perubahan</strong>. Batas pengisian: <strong>{{ $dlAuditi }}</strong>. Setelah itu isian terkunci.</p>
                @elseif($role === 'auditor')
                    <p>Buka dokumen bukti dari auditi, pilih skor 0 sampai 4 (4 = nilai tertinggi), tulis catatan bila perlu, lalu tekan <strong>Simpan perubahan</strong>. Batas penilaian: <strong>{{ $dlAuditor }}</strong>. Setelah itu nilai terkunci.</p>
                    <details class="mt-2">
                        <summary class="cursor-pointer font-semibold">Arti skor 0 sampai 4</summary>
                        <ul class="mt-1.5 space-y-0.5 list-none">
                            <li><strong>0</strong> = Tidak dilaksanakan dan tidak tersedia bukti</li>
                            <li><strong>1</strong> = Belum terpenuhi / bukti tidak memadai</li>
                            <li><strong>2</strong> = Terpenuhi sebagian / pelaksanaan belum sepenuhnya sesuai standar</li>
                            <li><strong>3</strong> = Terpenuhi dan sesuai standar, tetapi bukti/dokumentasi belum lengkap</li>
                            <li><strong>4</strong> = Terpenuhi, bukti lengkap, sesuai standar, dan dilaksanakan secara konsisten</li>
                        </ul>
                    </details>
                @else
                    <p>Auditi mengisi <strong>{{ $mulaiAuditi }} – {{ $dlAuditi }}</strong>. Auditor menilai <strong>{{ $mulaiAuditor }} – {{ $dlAuditor }}</strong>. Setelah tenggat lewat, halaman ini terkunci bagi auditi dan auditor.</p>
                @endif
            </div>
        </div>
    @endif

    <!-- Tab pilihan standar (Tri Dharma) -->
    @if($audit->standars->count() > 1)
        <div class="card p-1.5 flex gap-1.5 overflow-x-auto" role="tablist" aria-label="Pilih standar">
            @foreach($audit->standars as $sIdx => $standar)
                <button type="button" role="tab" @click="setStandar({{ $sIdx }})"
                        :aria-selected="(currentStandar === {{ $sIdx }}).toString()"
                        :class="currentStandar === {{ $sIdx }} ? 'bg-brand-700 text-white shadow' : 'text-slate-700 hover:bg-slate-100'"
                        class="flex-none min-h-[44px] px-4 rounded-xl text-sm font-bold transition whitespace-nowrap">
                    {{ $standar->title }}
                </button>
            @endforeach
        </div>
    @endif

    <!-- Laporan pelaksanaan audit (link Drive dari auditi): hanya auditi pengirim dan admin yang melihat -->
    @php
        $laporanBuka = $audit->tanggal_mulai && now()->toDateString() >= $audit->tanggal_mulai->toDateString();
        $bolehLapor  = $role === 'auditi' && Auth::user()->prodi_id && Auth::user()->prodi_id == $audit->prodi_id;
        // Carbon::parse supaya tetap aman walau kolom belum di-cast sebagai tanggal oleh model
        $tglLaporan  = $audit->laporan_diunggah_pada ? \Illuminate\Support\Carbon::parse($audit->laporan_diunggah_pada) : null;
        $laporanBaru = $audit->link_laporan && $tglLaporan && $tglLaporan->gt(now()->subDays(7));
    @endphp
    @if($role === 'auditi' || $role === 'admin')
    <section id="laporan" class="card card-body space-y-3 scroll-mt-20" aria-labelledby="laporan-judul">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 id="laporan-judul" class="section-title inline-flex items-center gap-2">
                <i data-lucide="file-check" class="w-5 h-5 text-brand-700"></i> Laporan pelaksanaan audit
            </h2>
            <span class="flex items-center gap-2">
                @if($laporanBaru && $role !== 'auditi')<span class="badge bg-brand-100 text-brand-800">Baru</span>@endif
                @if($audit->link_laporan)
                    <span class="badge badge-ok"><i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i> Sudah dilaporkan</span>
                @else
                    <span class="badge badge-wait"><i data-lucide="clock" class="w-3.5 h-3.5"></i> Belum dilaporkan</span>
                @endif
            </span>
        </div>

        @if($bolehLapor)
            @if($laporanBuka)
                <p class="text-sm text-slate-600">
                    Tempel link Google Drive laporan yang menunjukkan audit sudah dilaksanakan. Bisa diisi atau diganti
                    <strong>kapan saja</strong>, tanpa batas waktu. Laporan ini dapat dilihat oleh admin.
                </p>
                <form action="{{ route('audit.laporan', $audit->id_audit) }}" method="POST"
                      @input="hasUnsavedLaporan = true"
                      @change="hasUnsavedLaporan = true"
                      @submit="isSubmitting = true; hasUnsavedLaporan = false"
                      class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    @method('PUT')
                    <input type="url" name="link_laporan" value="{{ old('link_laporan', $audit->link_laporan) }}" required
                           pattern="https?://.+" title="Masukkan URL lengkap yang diawali http:// atau https://"
                           placeholder="https://drive.google.com/..." aria-label="Link laporan (Google Drive)" class="input">
                    <button type="submit" class="btn btn-primary sm:flex-none">
                        <i data-lucide="save" class="w-4 h-4"></i><span>{{ $audit->link_laporan ? 'Perbarui laporan' : 'Simpan laporan' }}</span>
                    </button>
                </form>
            @else
                <p class="text-sm text-slate-600">Pelaporan dibuka mulai <strong>{{ $audit->tanggal_mulai ? $audit->tanggal_mulai->format('d M Y') : '-' }}</strong>, saat audit dimulai.</p>
            @endif
        @elseif(!$audit->link_laporan)
            <p class="text-sm italic text-slate-500">Auditi belum mengirim laporan.</p>
        @endif

        @if($audit->link_laporan)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3">
                <p class="text-sm text-slate-600">
                    Laporan terakhir diperbarui
                    <strong class="text-slate-800">{{ $tglLaporan ? $tglLaporan->format('d M Y, H:i') : '-' }}</strong>
                </p>
                <a href="{{ $audit->link_laporan }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                    <i data-lucide="external-link" class="w-4 h-4"></i><span>Buka laporan</span>
                </a>
            </div>
        @endif
    </section>
    @endif

    <!-- Form Pembungkus Isian Auditi / Auditor -->
    <form id="auditForm" action="{{ route('audit.update', $audit->id_audit) }}" method="POST"
          @input="markDirty()"
          @change="markDirty()"
          @submit="isSubmitting = true; hasUnsavedChanges = false">
        @csrf
        @method('PUT')

        <div class="space-y-6">
            @forelse($audit->standars as $sIdx => $standar)
                @php
                    // Skor semua indikator, dikelompokkan per bab, untuk perhitungan rata-rata real-time
                    $standarScores = [];
                    foreach($standar->macros as $macroTmp) {
                        $standarScores[$macroTmp->id] = new \stdClass();
                        foreach($macroTmp->micros as $microTmp) {
                            foreach($microTmp->items as $itemTmp) {
                                $standarScores[$macroTmp->id]->{$itemTmp->id} = (int) old('items.'.$itemTmp->id.'.skor', $itemTmp->skor ?? 0);
                            }
                        }
                    }
                @endphp

                <!-- STANDAR: nilai standar = rata-rata dari nilai bab -->
                <section x-show="currentStandar === {{ $sIdx }}" x-data="{
                    macros: {{ json_encode($standarScores, JSON_FORCE_OBJECT) }},
                    fmt(n) { return Number(n).toFixed(2); },
                    avg(m) {
                        const keys = Object.keys(this.macros[m] || {});
                        if (keys.length === 0) return null;
                        return keys.reduce((a, k) => a + Number(this.macros[m][k] || 0), 0) / keys.length;
                    },
                    get average() {
                        const nilai = Object.keys(this.macros).map(m => this.avg(m)).filter(v => v !== null);
                        if (nilai.length === 0) return 0;
                        return nilai.reduce((a, v) => a + v, 0) / nilai.length;
                    }
                }" class="space-y-5">

                    <div class="rounded-2xl bg-brand-900 text-white px-4 sm:px-6 py-5 flex flex-wrap items-center justify-between gap-4 shadow-sm">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-brand-200">Standar {{ $sIdx + 1 }} dari {{ $audit->standars->count() }}</p>
                            <h2 class="text-lg sm:text-xl font-extrabold break-words">{{ $standar->title }}</h2>
                        </div>
                        @if($auditorBelumMulai)
                            <div class="rounded-xl bg-white/10 px-4 py-2 text-sm text-brand-100">Belum dinilai</div>
                        @else
                            <div class="rounded-xl bg-white/10 px-4 py-2 text-right" title="Rata-rata dari nilai setiap bab pada standar ini">
                                <p class="text-xs text-brand-200">Nilai standar (rata-rata bab)</p>
                                <p><span class="text-2xl font-extrabold text-gold-300" x-text="fmt(average)">0.00</span> <span class="text-sm text-brand-200">/ 4.00</span></p>
                            </div>
                        @endif
                    </div>

                    @foreach($standar->macros as $macro)
                        <section class="card overflow-hidden">
                            <!-- BAB -->
                            <div class="bg-brand-100 border-b border-brand-200 px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-3">
                                <h3 class="text-base sm:text-lg font-bold text-brand-900">{{ $macro->title }}</h3>
                                @if($auditorBelumMulai)
                                    <span class="text-sm text-brand-800">Belum dinilai</span>
                                @else
                                    <div class="inline-flex items-center gap-2 rounded-lg bg-brand-700 text-white px-3 py-1.5 text-sm" title="Rata-rata skor seluruh indikator pada bab ini">
                                        <span class="text-brand-100">Rata-rata bab</span>
                                        <span class="font-extrabold text-base" x-text="avg('{{ $macro->id }}') === null ? '0.00' : fmt(avg('{{ $macro->id }}'))">0.00</span>
                                        <span class="text-xs text-brand-200">/ 4.00</span>
                                    </div>
                                @endif
                            </div>

                            <div class="p-3 sm:p-5 space-y-5">
                        @foreach($macro->micros as $micro)
                            <div class="rounded-xl border border-slate-200 overflow-hidden">
                                <div class="bg-slate-100 px-4 py-3 border-b border-slate-200">
                                    <h3 class="font-bold text-slate-800">{{ $micro->title }}</h3>
                                </div>

                                <div class="divide-y divide-slate-200 bg-white">
                                    @foreach($micro->items as $itIdx => $item)
                                        @php
                                            // Pecah "Dokumen yang diperlukan" menjadi daftar (per baris atau per penomoran 1. 2. 3.)
                                            $docList = [];
                                            $docText = trim((string) $item->dokumen_pendukung);
                                            if ($docText !== '') {
                                                $docParts = preg_split('/\R+|\s+(?=\d{1,2}[\.\)]\s)/u', $docText);
                                                foreach ($docParts as $docPart) {
                                                    $docPart = trim(preg_replace('/^\d{1,2}[\.\)]\s*/u', '', trim($docPart)));
                                                    if ($docPart !== '') $docList[] = $docPart;
                                                }
                                            }
                                            $parsedLinks = [];
                                            $oldLinks = old('items.' . $item->id . '.links');
                                            if (is_array($oldLinks)) {
                                                $parsedLinks = array_values(array_map(fn ($v) => (string) ($v ?? ''), $oldLinks));
                                            } elseif (!empty($item->link_dokumen)) {
                                                $decoded = json_decode($item->link_dokumen, true);
                                                if (is_array($decoded)) {
                                                    $parsedLinks = array_values(array_filter($decoded));
                                                } else {
                                                    $parsedLinks = [$item->link_dokumen];
                                                }
                                            }
                                            if (empty($parsedLinks) && $role === 'auditi' && $canEdit) {
                                                $parsedLinks = [''];
                                            }
                                        @endphp

                                        <article class="p-4 sm:p-5 space-y-4">
                                            <!-- Pertanyaan -->
                                            <div class="flex gap-3">
                                                <span class="num-badge">{{ $itIdx + 1 }}</span>
                                                <div class="min-w-0 space-y-1.5">
                                                    <p class="font-semibold text-slate-900">{{ $item->indikator ?: '-' }}</p>
                                                    <div class="mt-2 rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-3">
                                                        <p class="text-xs font-bold text-slate-700">Dokumen yang diperlukan</p>
                                                        @if(count($docList) > 1)
                                                            <ol class="mt-1.5 list-decimal pl-5 space-y-1 text-sm text-slate-700 marker:font-semibold marker:text-slate-500">
                                                                @foreach($docList as $doc)
                                                                    <li class="pl-1">{{ $doc }}</li>
                                                                @endforeach
                                                            </ol>
                                                        @elseif(count($docList) === 1)
                                                            <p class="mt-1 text-sm text-slate-700">{{ $docList[0] }}</p>
                                                        @else
                                                            <p class="mt-1 text-sm italic text-slate-500">Tidak ada dokumen yang diminta.</p>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                <!-- Bukti dari auditi -->
                                                <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3.5 space-y-2.5">
                                                    <h4 class="flex items-center gap-1.5 text-sm font-bold text-sky-900">
                                                        <i data-lucide="link" class="w-4 h-4"></i>
                                                        Link dokumen bukti (auditi)
                                                    </h4>

                                                    @if($role === 'auditi' && $canEdit)
                                                        <div x-data="{ links: {{ json_encode($parsedLinks) }} }" class="space-y-2">
                                                            <template x-for="(link, index) in links" :key="index">
                                                                <div class="flex items-center gap-2">
                                                                    <input type="url"
                                                                           :name="'items[{{ $item->id }}][links][]'"
                                                                           x-model="links[index]"
                                                                           pattern="https?://.+"
                                                                           title="Masukkan URL lengkap yang diawali http:// atau https://"
                                                                           placeholder="https://drive.google.com/..."
                                                                           aria-label="Link dokumen bukti"
                                                                           class="input">
                                                                    <template x-if="links.length > 1">
                                                                        <button type="button" @click="if (links[index] && links[index].trim() !== '') { markDirty(); } links.splice(index, 1)" class="btn-icon flex-none text-slate-500 hover:text-rose-700 hover:bg-rose-50" title="Hapus link ini" aria-label="Hapus link ini">
                                                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                                                                        </button>
                                                                    </template>
                                                                </div>
                                                            </template>

                                                            <button type="button" @click="links.push('')" class="inline-flex items-center gap-1.5 min-h-[40px] text-sm font-bold text-sky-800 hover:text-sky-950">
                                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                                                                <span>Tambah link lain</span>
                                                            </button>
                                                        </div>
                                                    @else
                                                        @if(!empty($parsedLinks))
                                                            <div class="flex flex-wrap gap-2">
                                                                @foreach($parsedLinks as $lIdx => $linkUrl)
                                                                    <button type="button"
                                                                            @click="rawPreviewUrl = {{ Js::from($linkUrl) }}; showPreviewModal = true"
                                                                            class="btn btn-secondary btn-sm text-sky-800"
                                                                            title="Lihat {{ $linkUrl }}">
                                                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 flex-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                                        <span>Lihat dokumen {{ count($parsedLinks) > 1 ? ($lIdx + 1) : '' }}</span>
                                                                    </button>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <p class="text-sm italic text-slate-500">{{ $role === 'auditi' ? 'Belum ada dokumen yang dilampirkan.' : 'Auditi belum melampirkan dokumen.' }}</p>
                                                        @endif
                                                    @endif
                                                </div>

                                                <!-- Penilaian auditor -->
                                                <div class="rounded-xl border border-brand-200 bg-brand-50 p-3.5 space-y-3">
                                                    <h4 class="flex items-center gap-1.5 text-sm font-bold text-brand-900">
                                                        <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                                                        Penilaian auditor
                                                    </h4>

                                                    @if($role === 'auditor' && $canEdit)
                                                        <div x-data="{ currentSkor: {{ (int) old('items.'.$item->id.'.skor', $item->skor ?? 0) }} }" class="space-y-1.5">
                                                            <input type="hidden" name="items[{{ $item->id }}][skor]" :value="currentSkor">
                                                            <p class="text-xs font-semibold text-slate-600">Skor (0 sampai 4)</p>
                                                            <div class="flex gap-1.5" role="radiogroup" aria-label="Skor untuk indikator {{ $itIdx + 1 }}">
                                                                @for($val = 0; $val <= 4; $val++)
                                                                    <button type="button" role="radio"
                                                                            :aria-checked="(currentSkor === {{ $val }}).toString()"
                                                                            @click="if (currentSkor !== {{ $val }}) { currentSkor = {{ $val }}; macros['{{ $macro->id }}']['{{ $item->id }}'] = {{ $val }}; markDirty(); }"
                                                                            :class="currentSkor === {{ $val }} ? 'bg-brand-700 text-white border-brand-700 shadow' : 'bg-white text-slate-700 border-slate-300 hover:border-brand-500'"
                                                                            class="flex-1 min-h-[46px] rounded-lg border text-base font-bold transition">{{ $val }}</button>
                                                                @endfor
                                                            </div>
                                                        <p class="rounded-lg border px-3 py-2 text-xs font-semibold" :class="skorTone[currentSkor]">
                                                                <span x-text="'Skor ' + currentSkor + ' = '"></span><span x-text="skorLabel[currentSkor]"></span>
                                                            </p>
                                                        </div>

                                                        <div>
                                                            <label class="block text-xs font-semibold text-slate-600 mb-1">Catatan / temuan</label>
                                                            <textarea name="items[{{ $item->id }}][catatan]" placeholder="Tulis catatan atau temuan Anda..." rows="3" class="input">{{ old('items.'.$item->id.'.catatan', $item->catatan) }}</textarea>
                                                        </div>
                                                    @else
                                                        @php $skor = $item->skor; @endphp
                                                        <div>
                                                            <p class="text-xs font-semibold text-slate-600 mb-1">Skor</p>
                                                            @if(is_null($skor) || $auditorBelumMulai)
                                                                <p class="text-sm italic text-slate-500">Belum dinilai</p>
                                                            @else
                                                                <div class="flex items-center gap-3">
                                                                    <span class="text-lg font-extrabold text-brand-800">{{ $skor }}<span class="text-xs font-semibold text-slate-500"> / 4</span></span>
                                                                    <div class="flex flex-1 gap-1" aria-hidden="true">
                                                                        @for($i = 1; $i <= 4; $i++)
                                                                            <span class="h-2 flex-1 rounded-full {{ $skor >= $i ? 'bg-brand-600' : 'bg-slate-200' }}"></span>
                                                                        @endfor
                                                                    </div>
                                                                </div>
                                                            <p class="text-xs text-slate-700 rounded-lg bg-white/70 border border-brand-200 px-3 py-2"><strong>Arti skor {{ $skor }}:</strong> {{ $skorArti[$skor] ?? '' }}</p>
                                                            @endif
                                                        </div>
                                                        <div>
                                                            <p class="text-xs font-semibold text-slate-600 mb-1">Catatan / temuan</p>
                                                            @if($item->catatan && !$auditorBelumMulai)
                                                                <p class="text-sm text-slate-800 whitespace-pre-line">{{ $item->catatan }}</p>
                                                            @else
                                                                <p class="text-sm italic text-slate-500">Belum ada catatan.</p>
                                                            @endif
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                            </div>
                        </section>
                    @endforeach

                    <!-- Kesimpulan auditor untuk standar ini -->
                    <div class="card card-body space-y-2"
                         x-data="{ charCount: {{ mb_strlen(str_replace("\r\n", "\n", (string) old('standar_catatan.'.$standar->id, $standar->catatan ?? ''))) }} }">
                        <label for="kesimpulan-{{ $standar->id }}" class="flex items-center gap-2 text-base font-bold text-brand-900">
                            <i data-lucide="message-square" class="w-5 h-5 text-brand-700"></i>
                            Kesimpulan auditor: {{ $standar->title }}
                        </label>

                        @if($role === 'auditor' && $canEdit)
                            <textarea id="kesimpulan-{{ $standar->id }}" name="standar_catatan[{{ $standar->id }}]" rows="4"
                                      @input="charCount = $event.target.value.replace(/\r\n/g, '\n').length"
                                      class="input @error('standar_catatan.' . $standar->id) border-rose-500 focus:border-rose-500 focus:ring-rose-500 @enderror"
                                      placeholder="Contoh: Secara umum standar ini sudah cukup baik, namun masih ada yang perlu ditingkatkan, yaitu ...">{{ old('standar_catatan.'.$standar->id, $standar->catatan) }}</textarea>
                            @error('standar_catatan.' . $standar->id)
                                <p class="text-xs font-semibold text-rose-700">{{ $message }}</p>
                            @enderror
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="hint">Tulis kesimpulan keseluruhan untuk standar ini berdasarkan penilaian semua bab di atas.</p>
                                <p class="text-xs" :class="charCount > 5000 ? 'font-bold text-rose-700' : 'text-slate-500'">
                                    <span x-text="charCount.toLocaleString('id-ID')"></span> / 5.000 karakter
                                </p>
                            </div>
                        @elseif($standar->catatan && !$auditorBelumMulai)
                            <p class="text-sm text-slate-800 whitespace-pre-line">{{ $standar->catatan }}</p>
                        @else
                            <p class="text-sm italic text-slate-500">Belum ada kesimpulan dari auditor.</p>
                        @endif
                    </div>
                </section>
            @empty
                <div class="card empty">
                    <i data-lucide="help-circle" class="w-10 h-10 mx-auto text-slate-300"></i>
                    <p class="mt-2 font-semibold text-slate-700">Belum ada pertanyaan pada kegiatan audit ini.</p>
                    @if($role === 'admin')
                        <p class="text-sm mb-4">Masukkan pertanyaan dari draf atau file JSON agar auditi bisa mulai mengisi.</p>
                        <button type="button" @click="showImportModal = true" class="btn btn-primary">
                            <i data-lucide="file-input" class="w-4 h-4"></i>
                            <span>Import pertanyaan</span>
                        </button>
                    @else
                        <p class="text-sm">Pertanyaan akan muncul setelah admin memasukkannya.</p>
                    @endif
                </div>
            @endforelse
        </div>

        <!-- Tombol simpan selalu terlihat (auditi & auditor) -->
        @if($canEdit && $audit->macros->count() > 0)
            <div class="sticky bottom-20 lg:bottom-3 z-20 mt-6">
                <div class="card p-3 flex items-center justify-between gap-3 shadow-xl">
                    <p class="hidden sm:flex items-center gap-2 text-sm" :class="hasUnsavedChanges ? 'text-amber-700 font-semibold' : 'text-slate-600'">
                        <i data-lucide="info" class="w-4 h-4" :class="hasUnsavedChanges ? 'text-amber-600' : 'text-slate-400'"></i>
                        <span x-text="hasUnsavedChanges ? 'Ada perubahan yang belum disimpan.' : 'Perubahan baru tersimpan setelah Anda menekan tombol simpan.'"></span>
                    </p>
                    <button type="submit" class="btn btn-primary w-full sm:w-auto">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan perubahan</span>
                    </button>
                </div>
            </div>
        @endif
    </form>

    <!-- Modal Preview Dokumen (admin & auditor) -->
    <div x-show="showPreviewModal" x-cloak x-transition.opacity.duration.150ms class="modal-wrap" role="dialog" aria-modal="true" aria-label="Pratinjau dokumen">
        <div @click.outside="showPreviewModal = false; rawPreviewUrl = ''" class="bg-white w-full sm:max-w-5xl h-[92dvh] sm:h-[85vh] rounded-t-3xl sm:rounded-2xl shadow-2xl overflow-hidden flex flex-col">
            <div class="flex items-center justify-between gap-3 bg-brand-900 text-white px-4 sm:px-5 py-3 flex-none">
                <p class="min-w-0 truncate text-sm font-semibold" x-text="rawPreviewUrl"></p>
                <div class="flex items-center gap-2 flex-none">
                    <a :href="rawPreviewUrl" target="_blank" rel="noopener noreferrer" class="btn btn-sm bg-white/10 text-white hover:bg-white/20" title="Buka di tab baru">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                        <span class="hidden sm:inline">Buka di tab baru</span>
                    </a>
                    <button type="button" @click="showPreviewModal = false; rawPreviewUrl = ''" class="btn-icon text-white hover:bg-white/10" title="Tutup pratinjau" aria-label="Tutup pratinjau">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>
            </div>

            <div class="flex-1 bg-slate-100 relative overflow-hidden">
                <template x-if="embedPreviewUrl">
                    <iframe :src="embedPreviewUrl" class="w-full h-full border-0" allow="autoplay; encrypted-media; picture-in-picture"></iframe>
                </template>
                <p class="absolute inset-x-0 bottom-0 p-3 text-center text-xs text-slate-500 bg-white/80">Jika dokumen tidak tampil, gunakan tombol "Buka di tab baru".</p>
            </div>
        </div>
    </div>

    <!-- Modal Import Pertanyaan (khusus admin) -->
    @if($role === 'admin')
        <div x-show="showImportModal" x-cloak x-transition.opacity.duration.150ms class="modal-wrap" role="dialog" aria-modal="true" aria-labelledby="import-title">
            <div @click.outside="showImportModal = false" class="modal-panel sm:max-w-md">
                <div class="modal-head">
                    <h2 id="import-title" class="section-title">Import pertanyaan audit</h2>
                    <button type="button" @click="showImportModal = false" class="btn-icon text-slate-500 hover:bg-slate-100" aria-label="Tutup">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <div class="alert bg-amber-50 border-amber-200 text-amber-900">
                        <i data-lucide="alert-triangle" class="w-5 h-5 flex-none mt-0.5"></i>
                        <p>Mengimpor pertanyaan baru akan <strong>menggantikan</strong> pertanyaan lama pada audit ini.</p>
                    </div>

                    <form action="{{ route('audit.importQuestions', $audit->id_audit) }}" method="POST">
                        @csrf
                        <button type="submit" onclick="return confirm('Impor pertanyaan dari draf Kelola Pertanyaan?')" class="w-full min-h-[52px] p-3.5 bg-brand-50 hover:bg-brand-100 border border-brand-200 rounded-xl text-sm font-bold text-brand-800 transition flex items-center justify-between gap-3 text-left">
                            <span class="flex items-center gap-2.5">
                                <i data-lucide="database" class="w-5 h-5 flex-none"></i>
                                <span>Pakai draf dari "Kelola Pertanyaan"</span>
                            </span>
                            <i data-lucide="chevron-right" class="w-4 h-4 flex-none"></i>
                        </button>
                    </form>

                    <div class="flex items-center gap-3 text-xs font-semibold text-slate-400">
                        <span class="flex-1 border-t border-slate-200"></span>
                        <span>atau unggah file</span>
                        <span class="flex-1 border-t border-slate-200"></span>
                    </div>

                    <form action="{{ route('audit.importQuestions', $audit->id_audit) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label for="json_file_import" class="label">File template JSON</label>
                            <input id="json_file_import" type="file" name="json_file" accept=".json" required
                                   class="w-full text-sm text-slate-600 border border-slate-300 rounded-xl bg-white file:mr-3 file:min-h-[44px] file:py-2 file:px-4 file:border-0 file:text-sm file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                            <button type="button" @click="showImportModal = false" class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-primary">Unggah dan import</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection