@extends(Auth::user()->role === 'admin' ? 'layouts.admin' : 'layouts.app')

@section('title', 'Daftar Audit Mutu Internal')

@section('content')
@php $isAdmin = Auth::user()->role === 'admin'; @endphp

<div x-data="auditFormEngine()" x-effect="document.body.classList.toggle('overflow-hidden', showEditModal)"
     x-init="$nextTick(() => { if (location.hash === '#tambah') { document.getElementById('tambah')?.scrollIntoView(); } })"
     class="space-y-5">

    <!-- Judul halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="page-title">{{ $isAdmin ? 'Jadwal audit' : 'Kegiatan audit saya' }}</h1>
            <p class="page-sub">
                {{ $isAdmin
                    ? 'Jadwal seluruh kegiatan audit per bulan. Audit lama tersimpan otomatis, tinggal pilih tahunnya.'
                    : 'Pilih salah satu kegiatan di bawah. Kegiatan yang sudah lewat tenggat tetap tampil, tetapi dikunci dan hanya bisa dilihat.' }}
            </p>
        </div>
        @if($isAdmin)
            <button type="button" class="btn btn-primary sm:flex-none"
                    @click="showTambah = !showTambah; if (showTambah) { $nextTick(() => document.getElementById('tambah')?.scrollIntoView({ behavior: 'smooth' })); }">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span x-text="showTambah ? 'Tutup form' : 'Buat audit baru'">Buat audit baru</span>
            </button>
        @endif

        @if(!$isAdmin && $panduan)
            <a href="{{ route('panduan.unduh') }}" class="btn btn-secondary sm:flex-none" title="{{ $panduan['nama'] }}">
                <i data-lucide="download" class="w-4 h-4"></i>
                <span>Panduan AMI</span>
                <span class="text-xs font-normal text-slate-500">{{ strtoupper($panduan['ekstensi']) }} · {{ $panduan['ukuran_teks'] }}</span>
            </a>
        @endif
    </div>

    <!-- Form Tambah Audit Baru (khusus admin) -->
    @if($isAdmin)
        <form id="tambah" x-show="showTambah" x-cloak action="{{ route('audit.store') }}" method="POST" enctype="multipart/form-data" class="card scroll-mt-20">
            <div class="card-head">
                <h2 class="section-title">Tambah audit baru</h2>
                <div class="flex items-center gap-3">
                    <p class="text-xs text-slate-500">Kolom bertanda <span class="req font-bold">*</span> wajib diisi</p>
                    <button type="button" @click="showTambah = false" class="btn-icon text-slate-500 hover:bg-slate-100" aria-label="Tutup form">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>
            </div>
            @csrf

            <div class="card-body space-y-7">
                <!-- Informasi -->
                <section class="space-y-4">
                    <h3 class="text-sm font-bold text-brand-800">Nama kegiatan</h3>
                    <div>
                        <label for="nama_audit" class="label">Nama audit <span class="req">*</span></label>
                        <input id="nama_audit" type="text" name="nama_audit" required placeholder="Contoh: Audit Mutu Internal Ganjil 2026/2027" class="input">
                    </div>
                </section>

                <!-- Jadwal -->
                <section class="space-y-4">
                    <h3 class="text-sm font-bold text-brand-800">Jadwal</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="tanggal_mulai" class="label">Tanggal mulai <span class="req">*</span></label>
                            <input id="tanggal_mulai" type="date" name="tanggal_mulai" x-model="tanggalMulai" required class="input">
                        </div>
                        <div>
                            <label for="deadline_auditi" class="label">Tenggat auditi <span class="req">*</span></label>
                            <input id="deadline_auditi" type="date" name="deadline_auditi" x-model="deadlineAuditi" :min="tanggalMulai" required class="input">
                            <p class="hint">Auditi mengisi dari tanggal mulai sampai tenggat ini, setelah itu terkunci.</p>
                        </div>
                        <div>
                            <label for="deadline_auditor" class="label">Tenggat auditor <span class="req">*</span></label>
                            <input id="deadline_auditor" type="date" name="deadline_auditor" x-model="deadlineAuditor" :min="minAuditor" required class="input">
                            <p class="hint" x-show="auditorMulai" x-cloak>Auditor menilai mulai <strong x-text="auditorMulai"></strong> sampai tenggat ini, lalu terkunci.</p>
                            <p class="hint" x-show="!auditorMulai">Auditor mulai menilai sehari setelah tenggat auditi.</p>
                        </div>
                    </div>
                </section>

                <!-- Unit & auditor -->
                <section class="space-y-4">
                    <h3 class="text-sm font-bold text-brand-800">Unit yang diaudit dan auditor</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="fakultas_id" class="label">Fakultas <span class="req">*</span></label>
                            <select id="fakultas_id" name="fakultas_id" x-model="selectedFakultasId" @change="selectedProdiId = ''" required class="input">
                                <option value="">-- Pilih fakultas --</option>
                                <template x-for="fak in fakultasData" :key="fak.id">
                                    <option :value="fak.id" x-text="fak.nama_fakultas"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label for="prodi_id" class="label">Program studi <span class="req">*</span></label>
                            <select id="prodi_id" name="prodi_id" x-model="selectedProdiId" :disabled="!selectedFakultasId" required class="input">
                                <option value="">-- Pilih prodi --</option>
                                <template x-for="prodi in filteredProdis" :key="prodi.id">
                                    <option :value="prodi.id" x-text="prodi.nama_prodi"></option>
                                </template>
                            </select>
                            <p class="hint" x-show="!selectedFakultasId">Pilih fakultas terlebih dahulu.</p>
                        </div>
                        <div>
                            <label for="auditor_id" class="label">Auditor <span class="req">*</span></label>
                            <select id="auditor_id" name="auditor_id" required class="input">
                                <option value="">-- Pilih auditor --</option>
                                @foreach($auditors as $auditor)
                                    <option value="{{ $auditor->id }}">{{ $auditor->nama ?? $auditor->username }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </section>

                <!-- Surat (link Google Drive) -->
                <section class="space-y-4">
                    <div>
                        <h3 class="text-sm font-bold text-brand-800">Surat untuk auditi dan auditor</h3>
                        <p class="hint">Tempel link Google Drive. Setelah audit disimpan, surat otomatis tampil di halaman Jadwal masing-masing.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="link_surat_pemberitahuan" class="label">Surat pemberitahuan (untuk prodi/auditi)</label>
                            <input id="link_surat_pemberitahuan" type="url" name="link_surat_pemberitahuan" value="{{ old('link_surat_pemberitahuan') }}"
                                   placeholder="https://drive.google.com/..." class="input">
                        </div>

                        <div>
                            <label for="link_surat_tugas" class="label">Surat tugas (untuk auditor)</label>
                            <input id="link_surat_tugas" type="url" name="link_surat_tugas" value="{{ old('link_surat_tugas') }}"
                                   placeholder="https://drive.google.com/..." class="input">
                        </div>
                    </div>
                </section>

                <!-- Pertanyaan -->
                <section class="space-y-4">
                    <div>
                        <h3 class="text-sm font-bold text-brand-800">Pertanyaan audit (opsional)</h3>
                        <p class="hint">Pertanyaan juga bisa diimpor nanti dari halaman detail audit.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <label class="flex items-start gap-3 p-4 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer hover:bg-brand-50 hover:border-brand-200 transition">
                            <input type="checkbox" name="import_draft" value="1" checked class="mt-0.5 w-5 h-5 rounded border-slate-300 text-brand-700 focus:ring-brand-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">Pakai draf dari "Kelola Pertanyaan"</span>
                                <span class="block text-xs text-slate-500 mt-0.5">Pertanyaan yang sudah Anda susun ikut dimasukkan otomatis.</span>
                            </span>
                        </label>

                        <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl">
                            <label for="json_file" class="block text-sm font-semibold text-slate-800">Atau unggah file template JSON</label>
                            <input id="json_file" type="file" name="json_file" accept=".json"
                                   class="mt-2 w-full text-sm text-slate-600 file:mr-3 file:min-h-[40px] file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                        </div>
                    </div>
                </section>

                <div class="flex justify-end pt-1 border-t border-slate-100">
                    <button type="submit" class="btn btn-primary w-full sm:w-auto mt-5">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>Simpan audit</span>
                    </button>
                </div>
            </div>
        </form>
    @endif

    @if($isAdmin)
        <!-- ============ ADMIN: jadwal audit ============ -->
        @php
            $bln        = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
            $blnPanjang = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

            // "12 Mar – 20 Mar" (tahun disebut hanya bila berbeda)
            $rentang = function ($awal, $akhir) use ($bln) {
                if (!$awal || !$akhir) return '-';
                $a = $awal->day . ' ' . $bln[$awal->month] . ($awal->year !== $akhir->year ? ' ' . $awal->year : '');
                $b = $akhir->day . ' ' . $bln[$akhir->month] . ($awal->year !== $akhir->year ? ' ' . $akhir->year : '');
                return $a . ' – ' . $b;
            };

            $labelTahap = ['belum' => 'Belum dimulai', 'auditi' => 'Auditi mengisi', 'auditor' => 'Auditor menilai', 'selesai' => 'Selesai'];
            $tahapAktif = (string) request('tahap', '');
            $perBulan   = $audits->groupBy(fn ($a) => $a->tanggal_mulai ? $a->tanggal_mulai->format('Y-m') : 'tanpa-tanggal');
            $bulanIni   = now()->format('Y-m');
        @endphp

        <section id="daftar-audit" class="space-y-5 scroll-mt-20" aria-label="Jadwal audit">

            @include('audit._backup-hasil')

            <!-- Satu baris pengaturan: tahun + cari -->
            <form method="GET" action="{{ route('audit.index') }}#daftar-audit" class="flex flex-col sm:flex-row gap-3 sm:items-end" role="search">
                @if($tahapAktif !== '')<input type="hidden" name="tahap" value="{{ $tahapAktif }}">@endif

                <div>
                    <label for="filter-tahun" class="label">Tahun</label>
                    <select id="filter-tahun" name="tahun" onchange="this.form.submit()" class="input sm:w-44">
                        <option value="semua" @selected($tahun === null)>Semua tahun</option>
                        @if($tahun && !$daftarTahun->contains($tahun))
                            <option value="{{ $tahun }}" selected>{{ $tahun }}</option>
                        @endif
                        @foreach($daftarTahun as $th)
                            <option value="{{ $th }}" @selected($tahun === $th)>{{ $th }}{{ $th === (int) now()->year ? ' (tahun ini)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex-1">
                    <label for="filter-cari" class="label">Cari audit</label>
                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input id="filter-cari" type="search" name="search" value="{{ request('search') }}" placeholder="Ketik nama audit lalu Enter" class="input pl-10">
                    </div>
                </div>
            </form>

            @if($tahapAktif !== '')
                <p class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
                    Hanya menampilkan:
                    <span class="badge bg-brand-100 text-brand-800">{{ $labelTahap[$tahapAktif] ?? $tahapAktif }}</span>
                    <a href="{{ route('audit.index', array_filter(['tahun' => $tahun ?? 'semua', 'search' => request('search')])) }}#daftar-audit" class="font-semibold text-brand-700 hover:underline">Tampilkan semua</a>
                </p>
            @endif

            @forelse($perBulan as $kunci => $kelompok)
                @php
                    [$thn, $bl] = $kunci === 'tanpa-tanggal' ? [null, null] : array_map('intval', explode('-', $kunci));
                @endphp
                <div>
                    <h2 class="mb-2 flex items-center gap-2 text-base font-extrabold text-slate-900">
                        {{ $bl ? $blnPanjang[$bl] . ' ' . $thn : 'Tanpa tanggal mulai' }}
                        @if($kunci === $bulanIni)<span class="badge bg-brand-100 text-brand-800">Bulan ini</span>@endif
                    </h2>

                    <ol class="space-y-2">
                        @foreach($kelompok as $a)
                            @php
                                $key = $a->tahapKey();
                                $auditorMulai = $a->mulaiUntuk('auditor');
                                $bisaHapus = !isset($punyaIsian[$a->id_audit]);
                            @endphp
                            <li class="flex flex-col sm:flex-row sm:items-start gap-3 rounded-2xl border border-slate-200 bg-white p-3 sm:p-4 transition hover:border-brand-400 hover:shadow-sm">

                                <!-- Seluruh bagian kiri bisa diklik untuk membuka audit -->
                                <a href="{{ route('audit.show', $a->id_audit) }}" class="flex flex-1 min-w-0 items-start gap-3 sm:gap-4">
                                    <span class="flex-none w-14 rounded-xl border border-brand-100 bg-brand-50 py-2 text-center">
                                        <span class="block text-2xl font-extrabold leading-none text-brand-800">{{ $a->tanggal_mulai?->day ?? '-' }}</span>
                                        <span class="mt-0.5 block text-[11px] font-bold uppercase text-brand-700">{{ $a->tanggal_mulai ? $bln[$a->tanggal_mulai->month] : '' }}</span>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-bold text-slate-900 break-words">{{ $a->nama_audit }}</span>
                                        <span class="block text-sm text-slate-600 break-words">{{ $a->prodi->nama_prodi ?? 'Semua prodi' }} <span class="text-slate-400">·</span> <span class="text-slate-500">{{ $a->fakultas->nama_fakultas ?? 'Seluruh kampus' }}</span></span>
                                        <span class="block text-sm text-slate-600 break-words">Auditor: <span class="font-semibold text-slate-800">{{ $a->auditor->nama ?? $a->auditor->username ?? 'Belum ditentukan' }}</span></span>
                                        <span class="mt-1 flex flex-wrap gap-x-4 gap-y-0.5 text-xs">
                                            <span class="inline-flex items-center gap-1 {{ $a->link_surat_pemberitahuan ? 'text-emerald-700' : 'text-amber-700' }}">
                                                <i data-lucide="{{ $a->link_surat_pemberitahuan ? 'check-circle-2' : 'alert-circle' }}" class="w-3.5 h-3.5"></i>
                                                Surat pemberitahuan {{ $a->link_surat_pemberitahuan ? 'terkirim' : 'belum ada' }}
                                            </span>
                                            <span class="inline-flex items-center gap-1 {{ $a->link_surat_tugas ? 'text-emerald-700' : 'text-amber-700' }}">
                                                <i data-lucide="{{ $a->link_surat_tugas ? 'check-circle-2' : 'alert-circle' }}" class="w-3.5 h-3.5"></i>
                                                Surat tugas {{ $a->link_surat_tugas ? 'terkirim' : 'belum ada' }}
                                            </span>
                                            <span class="inline-flex items-center gap-1 {{ $a->link_laporan ? 'text-emerald-700' : 'text-slate-500' }}">
                                                <i data-lucide="{{ $a->link_laporan ? 'check-circle-2' : 'clock' }}" class="w-3.5 h-3.5"></i>
                                                Laporan auditi {{ $a->link_laporan ? 'sudah ada' : 'belum ada' }}
                                            </span>
                                        </span>
                                        <span class="mt-1 block text-xs text-slate-500">
                                            Auditi <span class="{{ $key === 'auditi' ? 'font-bold text-amber-700' : '' }}">{{ $rentang($a->tanggal_mulai, $a->deadline_auditi) }}</span>
                                            <span aria-hidden="true">→</span>
                                            Auditor <span class="{{ $key === 'auditor' ? 'font-bold text-sky-700' : '' }}">{{ $rentang($auditorMulai, $a->deadline_auditor) }}</span>
                                        </span>
                                    </span>
                                </a>

                                <!-- Tahap + satu tombol -->
                                <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 flex-none">
                                    <x-tahap-badge :audit="$a" />
                                    <div class="flex items-center gap-2">
                                        <form action="{{ route('audit.backup', $a->id_audit) }}" method="POST" x-data="{ loading: false }" @submit="loading = true" class="contents">
                        @csrf
                        <button type="submit" :disabled="loading" class="btn btn-secondary btn-sm" title="Unduh semua dokumen bukti (dari link Drive) sebagai ZIP">
                            <i data-lucide="archive" class="w-4 h-4"></i>
                            <span x-text="loading ? 'Memproses, harap tunggu...' : 'Backup link (ZIP)'"></span>
                        </button>
                    </form>
                                    </div>
                                    <button type="button" @click="openEditModal({{ Js::from($a) }}, {{ $bisaHapus ? 'true' : 'false' }})" class="btn btn-secondary btn-sm">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i><span>Ubah</span>
                                    </button>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @empty
                <div class="empty">
                    <i data-lucide="calendar-x" class="w-10 h-10 mx-auto text-slate-300"></i>
                    <p class="mt-2 font-semibold text-slate-700">Belum ada jadwal audit pada pilihan ini.</p>
                    <p class="text-sm">
                        {{ (request('search') || $tahapAktif !== '' || $tahun) ? 'Coba pilih tahun lain, atau klik "Buat audit baru".' : 'Klik "Buat audit baru" untuk membuat jadwal pertama.' }}
                    </p>
                </div>
            @endforelse
        </section>

        <!-- Modal Edit Audit -->
        <div x-show="showEditModal" x-cloak x-transition.opacity.duration.150ms class="modal-wrap" role="dialog" aria-modal="true" aria-labelledby="edit-title">
            <div @click.outside="showEditModal = false" class="modal-panel">
                <div class="modal-head sticky top-0 bg-white z-10">
                    <h2 id="edit-title" class="section-title">Edit kegiatan audit</h2>
                    <button type="button" @click="showEditModal = false" class="btn-icon text-slate-500 hover:bg-slate-100" aria-label="Tutup">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form :action="editForm.updateUrl" method="POST" class="p-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="label">Nama audit <span class="req">*</span></label>
                        <input type="text" name="nama_audit" x-model="editForm.nama_audit" required class="input">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="label">Tanggal mulai <span class="req">*</span></label>
                            <input type="date" name="tanggal_mulai" x-model="editForm.tanggal_mulai" required class="input">
                        </div>
                        <div>
                            <label class="label">Tenggat auditi <span class="req">*</span></label>
                            <input type="date" name="deadline_auditi" x-model="editForm.deadline_auditi" :min="editForm.tanggal_mulai" required class="input">
                        </div>
                        <div>
                            <label class="label">Tenggat auditor <span class="req">*</span></label>
                            <input type="date" name="deadline_auditor" x-model="editForm.deadline_auditor" :min="editMinAuditor" required class="input">
                            <p class="hint">Auditor mulai menilai sehari setelah tenggat auditi.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label">Fakultas <span class="req">*</span></label>
                            <select name="fakultas_id" x-model="editForm.fakultas_id" @change="editForm.prodi_id = ''" required class="input">
                                <option value="">-- Pilih fakultas --</option>
                                <template x-for="fak in fakultasData" :key="fak.id">
                                    <option :value="fak.id" x-text="fak.nama_fakultas"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="label">Program studi <span class="req">*</span></label>
                            <select name="prodi_id" x-model="editForm.prodi_id" :disabled="!editForm.fakultas_id" required class="input">
                                <option value="">-- Pilih prodi --</option>
                                <template x-for="prodi in editProdis" :key="prodi.id">
                                    <option :value="prodi.id" x-text="prodi.nama_prodi"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="label">Auditor <span class="req">*</span></label>
                        <select name="auditor_id" x-model="editForm.auditor_id" required class="input">
                            <option value="">-- Pilih auditor --</option>
                            @foreach($auditors as $auditor)
                                <option value="{{ $auditor->id }}">{{ $auditor->nama ?? $auditor->username }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label">Surat pemberitahuan (Drive)</label>
                            <input type="url" name="link_surat_pemberitahuan" x-model="editForm.link_surat_pemberitahuan" placeholder="https://drive.google.com/..." class="input">
                        </div>
                        <div>
                            <label class="label">Surat tugas (Drive)</label>
                            <input type="url" name="link_surat_tugas" x-model="editForm.link_surat_tugas" placeholder="https://drive.google.com/..." class="input">
                        </div>
                    </div>

                    <div class="sticky bottom-0 -mx-5 -mb-5 px-5 py-4 bg-white border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <button type="button" @click="showEditModal = false" class="btn btn-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan perubahan</button>
                    </div>
                </form>

                <!-- Hapus: hanya bila belum ada isian sama sekali -->
                <div class="border-t border-slate-100 px-5 py-4">
                    <template x-if="editForm.bisaHapus">
                        <form :action="editForm.hapusUrl" method="POST" @submit="if (!confirm('Hapus audit ini? Audit belum memiliki isian sehingga aman dihapus.')) $event.preventDefault()"
                              class="flex flex-wrap items-center justify-between gap-3">
                            @csrf
                            @method('DELETE')
                            <p class="text-sm text-slate-600">Audit ini belum ada isiannya, jadi masih bisa dihapus.</p>
                            <button type="submit" class="btn btn-danger btn-sm">
                                <i data-lucide="trash-2" class="w-4 h-4"></i><span>Hapus audit ini</span>
                            </button>
                        </form>
                    </template>
                    <p x-show="!editForm.bisaHapus" x-cloak class="text-sm text-slate-500">
                        Audit ini sudah ada isian atau penilaiannya, jadi tersimpan sebagai riwayat dan tidak bisa dihapus.
                    </p>
                </div>
            </div>
        </div>

    @else
        <!-- ============ AUDITI / AUDITOR: kartu kegiatan ============ -->
        <section class="card overflow-hidden" aria-labelledby="daftar-audit">
            <div class="card-head">
                <h2 id="daftar-audit" class="section-title">Daftar audit</h2>
                @if($daftarTahun->count() > 1)
                    <form method="GET" action="{{ route('audit.index') }}" class="flex items-center gap-2">
                        <label for="tahun-saya" class="text-sm font-semibold text-slate-600">Tahun</label>
                        <select id="tahun-saya" name="tahun" onchange="this.form.submit()" class="input w-auto">
                            <option value="semua" @selected($tahun === null)>Semua</option>
                            @foreach($daftarTahun as $th)
                                <option value="{{ $th }}" @selected($tahun === $th)>{{ $th }}</option>
                            @endforeach
                        </select>
                    </form>
                @else
                    <p class="text-sm text-slate-500">{{ $audits->count() }} kegiatan</p>
                @endif
            </div>

            <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @forelse($audits as $audit)
                    @php
                        $roleSaya     = Auth::user()->role;
                        $fase         = $audit->faseUntuk($roleSaya);
                        $mulaiDate    = $audit->mulaiUntuk($roleSaya);
                        $deadlineDate = $audit->batasUntuk($roleSaya);
                    @endphp
                    <a href="{{ route('audit.show', $audit->id_audit) }}"
                       class="group flex flex-col gap-4 p-5 border border-slate-200 rounded-2xl hover:border-brand-500 hover:shadow-md transition {{ $fase === 'terkunci' ? 'bg-slate-50' : 'bg-white' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-slate-500">
                                {{ $roleSaya === 'auditor' ? 'Penilaian mulai' : 'Mulai' }}
                                {{ $mulaiDate ? $mulaiDate->format('d M Y') : '-' }}
                            </span>
                        </div>

                        <div class="flex-1">
                            <h3 class="font-bold text-base text-slate-900 group-hover:text-brand-700 transition line-clamp-2">{{ $audit->nama_audit }}</h3>
                            <p class="mt-1 text-sm text-slate-600">
                                {{ $audit->fakultas->nama_fakultas ?? '-' }}<br>
                                <span class="text-slate-500">{{ $audit->prodi->nama_prodi ?? '-' }}</span>
                            </p>
                        </div>

                        <div class="flex items-end justify-between gap-3 pt-3 border-t border-slate-100">
                            <div class="min-w-0">
                                <p class="text-xs text-slate-500">{{ $roleSaya === 'auditi' ? 'Batas pengisian auditi' : 'Batas penilaian auditor' }}</p>
                                <p class="font-bold text-slate-800">{{ $deadlineDate ? $deadlineDate->format('d M Y') : '-' }}</p>
                                <div class="mt-1.5">
                                    @if($fase === 'terkunci')
                                        <span class="badge bg-slate-200 text-slate-700"><i data-lucide="lock" class="w-3.5 h-3.5"></i> Terkunci</span>
                                    @elseif($fase === 'belum')
                                        <span class="badge bg-sky-100 text-sky-800"><i data-lucide="clock" class="w-3.5 h-3.5"></i> {{ $roleSaya === 'auditor' ? 'Menunggu auditi' : 'Belum dibuka' }}</span>
                                    @else
                                        <span class="badge badge-ok"><i data-lucide="pencil" class="w-3.5 h-3.5"></i> {{ $roleSaya === 'auditor' ? 'Bisa dinilai' : 'Bisa diisi' }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="flex-none inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700">
                                {{ $fase === 'terkunci' ? 'Lihat' : 'Buka' }}
                                <span class="w-8 h-8 rounded-full bg-brand-100 group-hover:bg-brand-700 text-brand-700 group-hover:text-white grid place-items-center transition">
                                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                                </span>
                            </span>
                        </div>
                    </a>
                @empty
                    <div class="col-span-full empty">
                        <i data-lucide="inbox" class="w-10 h-10 mx-auto text-slate-300"></i>
                        <p class="mt-2 font-semibold text-slate-700">Belum ada kegiatan audit yang berjalan.</p>
                        <p class="text-sm">Audit yang akan datang bisa dilihat di halaman <a href="{{ route('jadwal.index') }}" class="font-semibold text-brand-700 underline">Jadwal</a>.</p>
                    </div>
                @endforelse
            </div>
        </section>
    @endif

</div>

<script>
    function auditFormEngine() {
        const p2 = n => String(n).padStart(2, '0');
        const plusOneDay = (iso) => {
            if (!iso) return null;
            const d = new Date(iso + 'T00:00:00');
            d.setDate(d.getDate() + 1);
            return d;
        };

        return {
            // ---- Form tambah audit ----
            showTambah: location.hash === '#tambah' || {{ $errors->any() ? 'true' : 'false' }},
            selectedFakultasId: '',
            selectedProdiId: '',
            tanggalMulai: '',
            deadlineAuditi: '',
            deadlineAuditor: '',
            fakultasData: @json($fakultas),

            // Auditor mulai menilai sehari setelah tenggat auditi
            get minAuditor() {
                const d = plusOneDay(this.deadlineAuditi);
                return d ? d.getFullYear() + '-' + p2(d.getMonth() + 1) + '-' + p2(d.getDate()) : '';
            },
            get auditorMulai() {
                const d = plusOneDay(this.deadlineAuditi);
                return d ? d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '';
            },

            get filteredProdis() {
                if (!this.selectedFakultasId) return [];
                const found = this.fakultasData.find(f => f.id == this.selectedFakultasId);
                return found ? found.prodis : [];
            },

            // ---- Modal edit audit (admin) ----
            showEditModal: false,
            editForm: {
                id_audit: '', nama_audit: '', tanggal_mulai: '', deadline_auditi: '',
                deadline_auditor: '', fakultas_id: '', prodi_id: '', auditor_id: '', updateUrl: '',
                bisaHapus: false, hapusUrl: '',
                link_surat_pemberitahuan: '', link_surat_tugas: ''
            },

            openEditModal(audit, bisaHapus = false) {
                this.editForm.id_audit = audit.id_audit;
                this.editForm.nama_audit = audit.nama_audit;
                this.editForm.tanggal_mulai = audit.tanggal_mulai ? audit.tanggal_mulai.substring(0, 10) : '';
                this.editForm.deadline_auditi = audit.deadline_auditi ? audit.deadline_auditi.substring(0, 10) : '';
                this.editForm.deadline_auditor = audit.deadline_auditor ? audit.deadline_auditor.substring(0, 10) : '';
                this.editForm.fakultas_id = audit.fakultas_id || '';
                this.editForm.prodi_id = audit.prodi_id || '';
                this.editForm.auditor_id = audit.auditor_id || '';
                this.editForm.updateUrl = '/audit/' + audit.id_audit;
                this.editForm.hapusUrl = '/audit/' + audit.id_audit;
                this.editForm.bisaHapus = bisaHapus;
                this.editForm.link_surat_pemberitahuan = audit.link_surat_pemberitahuan || '';
                this.editForm.link_surat_tugas = audit.link_surat_tugas || '';
                this.showEditModal = true;
            },

            get editMinAuditor() {
                const d = plusOneDay(this.editForm.deadline_auditi);
                return d ? d.getFullYear() + '-' + p2(d.getMonth() + 1) + '-' + p2(d.getDate()) : '';
            },
            get editProdis() {
                if (!this.editForm.fakultas_id) return [];
                const found = this.fakultasData.find(f => f.id == this.editForm.fakultas_id);
                return found ? found.prodis : [];
            }
        }
    }
</script>
@endsection