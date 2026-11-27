@extends('layouts.admin')

@section('title', 'Kelola & Builder Pertanyaan Audit')

@section('content')
<div x-data="questionBuilderEngine()" x-effect="document.body.classList.toggle('overflow-hidden', showImport)" class="space-y-5">

    <!-- Judul halaman -->
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div>
            <h1 class="page-title">Kelola pertanyaan audit</h1>
            <p class="page-sub">Susun pertanyaan dengan urutan berikut, lalu simpan sebagai draf. Draf ini dipakai saat membuat audit baru.</p>
            <ol class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1.5 text-sm font-semibold">
                <li class="badge bg-brand-900 text-white">Standar</li>
                <li aria-hidden="true" class="text-slate-400">›</li>
                <li class="badge bg-brand-100 text-brand-800">Bab</li>
                <li aria-hidden="true" class="text-slate-400">›</li>
                <li class="badge bg-slate-200 text-slate-700">Sub bab</li>
                <li aria-hidden="true" class="text-slate-400">›</li>
                <li class="badge bg-white border border-slate-300 text-slate-700">Pertanyaan dan dokumen pendukung</li>
            </ol>
            <p class="hint">Contoh: Standar Pendidikan › Standar Luaran Pendidikan › Standar Kompetensi Lulusan › indikator.</p>
        </div>
        <button type="button" @click="openImport()" class="btn btn-secondary flex-none">
            <i data-lucide="file-input" class="w-4 h-4"></i>
            <span>Import JSON</span>
        </button>
    </div>

    <!-- Pemberitahuan hasil import (belum tersimpan) -->
    <div x-show="importNotice" x-cloak class="alert bg-amber-50 border-amber-200 text-amber-900" role="status">
        <i data-lucide="info" class="w-5 h-5 flex-none mt-0.5"></i>
        <div class="flex-1 min-w-0">
            <p class="font-semibold">Hasil import sudah dimuat, tetapi belum tersimpan</p>
            <p><span x-text="importNotice"></span> Periksa isinya, lalu tekan <strong>Simpan draf</strong>.</p>
        </div>
        <button type="button" @click="importNotice = ''" class="p-1 -mr-1 text-amber-700 hover:text-amber-950 rounded-lg" aria-label="Tutup pemberitahuan">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>

    <!-- Belum ada standar -->
    <div x-show="standars.length === 0" x-cloak class="empty">
        <i data-lucide="list-plus" class="w-10 h-10 mx-auto text-slate-300"></i>
        <p class="mt-2 font-semibold text-slate-700">Belum ada standar.</p>
        <p class="text-sm">Tekan tombol "Tambah standar" di bawah untuk mulai.</p>
    </div>

    <!-- Hirarki -->
    <div class="space-y-8">
        <template x-for="(standar, sIdx) in standars" :key="standar.id || sIdx">
            <section x-data="{ open: true }" class="rounded-2xl border-2 border-brand-900/15 bg-white shadow-sm overflow-hidden">

                <!-- STANDAR (tingkat 1) -->
                <div class="bg-brand-900 text-white p-4 sm:px-6 flex flex-col sm:flex-row sm:items-end gap-3">
                    <label class="flex-1 min-w-0">
                        <span class="block mb-1.5 text-xs font-semibold text-brand-200">
                            Standar <span x-text="sIdx + 1"></span>
                            <span class="font-normal">· <span x-text="standar.macros.length"></span> bab, <span x-text="countItems(standar)"></span> pertanyaan</span>
                        </span>
                        <input type="text" x-model="standar.title" placeholder="Contoh: Standar Pendidikan" class="input font-extrabold">
                    </label>
                    <div class="flex gap-2 self-start sm:self-auto">
                        <button type="button" @click="open = !open" class="btn btn-sm bg-white/10 text-white hover:bg-white/20" :aria-expanded="open.toString()">
                            <i data-lucide="chevrons-up-down" class="w-4 h-4"></i>
                            <span x-text="open ? 'Ciutkan' : 'Buka'"></span>
                        </button>
                        <button type="button" @click="removeStandar(sIdx)" class="btn btn-sm bg-white/10 text-white hover:bg-rose-600" title="Hapus standar beserta isinya">
                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                            <span>Hapus standar</span>
                        </button>
                    </div>
                </div>

                <div x-show="open" class="p-3 sm:p-5 space-y-6 bg-slate-50/60">
                    <template x-for="(macro, mIdx) in standar.macros" :key="macro.id || mIdx">
                        <section x-data="{ open: true }" class="card overflow-hidden">

                            <!-- BAB (tingkat 2) -->
                            <div class="bg-brand-100 border-b border-brand-200 p-4 flex flex-col sm:flex-row sm:items-end gap-3">
                                <label class="flex-1 min-w-0">
                                    <span class="block mb-1.5 text-xs font-semibold text-brand-800">Bab (mis. Luaran, Proses, Masukan)</span>
                                    <input type="text" x-model="macro.title" placeholder="Contoh: Standar Luaran Pendidikan" class="input font-bold">
                                </label>
                                <div class="flex gap-2 self-start sm:self-auto">
                                    <button type="button" @click="open = !open" class="btn btn-secondary btn-sm" :aria-expanded="open.toString()">
                                        <i data-lucide="chevrons-up-down" class="w-4 h-4"></i>
                                        <span x-text="open ? 'Ciutkan' : 'Buka'"></span>
                                    </button>
                                    <button type="button" @click="removeMacro(sIdx, mIdx)" class="btn btn-danger btn-sm" title="Hapus bab beserta isinya">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        <span>Hapus bab</span>
                                    </button>
                                </div>
                            </div>

                            <div x-show="open" class="p-3 sm:p-5 space-y-5">
                                <template x-for="(micro, mcIdx) in macro.micros" :key="micro.id || mcIdx">
                                    <div class="rounded-xl border border-slate-200 overflow-hidden">

                                        <!-- SUB BAB (tingkat 3) -->
                                        <div class="bg-slate-100 px-4 py-3 border-b border-slate-200 flex flex-col sm:flex-row sm:items-end gap-3">
                                            <label class="flex-1 min-w-0">
                                                <span class="block mb-1.5 text-xs font-semibold text-slate-600">Sub bab</span>
                                                <input type="text" x-model="micro.title" placeholder="Contoh: Standar Kompetensi Lulusan" class="input font-semibold">
                                            </label>
                                            <button type="button" @click="removeMicro(sIdx, mIdx, mcIdx)" class="btn btn-danger btn-sm self-start sm:self-auto" title="Hapus sub bab beserta isinya">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                <span>Hapus sub bab</span>
                                            </button>
                                        </div>

                                        <!-- PERTANYAAN (tingkat 4) -->
                                        <div class="divide-y divide-slate-200 bg-white">
                                            <template x-for="(item, itIdx) in micro.items" :key="item.id || itIdx">
                                                <div class="p-4 space-y-3">
                                                    <div class="flex items-center justify-between gap-3">
                                                        <div class="flex items-center gap-2">
                                                            <span class="num-badge" x-text="itIdx + 1"></span>
                                                            <span class="text-sm font-bold text-slate-700">Pertanyaan</span>
                                                        </div>
                                                        <button type="button" @click="removeItem(sIdx, mIdx, mcIdx, itIdx)" class="btn btn-danger btn-sm" title="Hapus pertanyaan ini">
                                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                            <span>Hapus</span>
                                                        </button>
                                                    </div>

                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                                        <label class="block">
                                                            <span class="label">Indikator evaluasi</span>
                                                            <textarea x-model="item.indikator" placeholder="Apa yang dinilai dari unit ini?" rows="3" class="input"></textarea>
                                                        </label>
                                                        <label class="block">
                                                            <span class="label">Dokumen pendukung yang diminta</span>
                                                            <textarea x-model="item.dokumen_pendukung" placeholder="Satu dokumen per baris, contoh:&#10;Rekap nilai mahasiswa&#10;Berita acara ujian" rows="3" class="input"></textarea>
                                                            <span class="hint">Tulis satu dokumen per baris agar tampil sebagai daftar bernomor.</span>
                                                        </label>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        <div class="p-3 bg-slate-50 border-t border-slate-200">
                                            <button type="button" @click="addItem(sIdx, mIdx, mcIdx)" class="btn btn-primary btn-sm w-full sm:w-auto">
                                                <i data-lucide="plus" class="w-4 h-4"></i>
                                                <span>Tambah pertanyaan</span>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                                <button type="button" @click="addMicro(sIdx, mIdx)" class="btn btn-secondary w-full sm:w-auto">
                                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                                    <span>Tambah sub bab</span>
                                </button>
                            </div>
                        </section>
                    </template>

                    <button type="button" @click="addMacro(sIdx)" class="w-full min-h-[48px] bg-brand-50 hover:bg-brand-100 text-brand-800 border border-brand-200 font-bold text-sm rounded-xl transition flex items-center justify-center gap-2">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        <span>Tambah bab pada standar ini</span>
                    </button>
                </div>
            </section>
        </template>

        <button type="button" @click="addStandar()" class="w-full min-h-[56px] bg-white hover:bg-brand-50 text-brand-700 border-2 border-dashed border-brand-200 hover:border-brand-500 font-bold text-sm rounded-2xl transition flex items-center justify-center gap-2">
            <i data-lucide="plus" class="w-5 h-5"></i>
            <span>Tambah standar</span>
        </button>
    </div>

    <!-- Modal Import JSON -->
    <div x-show="showImport" x-cloak x-transition.opacity.duration.150ms class="modal-wrap" role="dialog" aria-modal="true" aria-labelledby="import-json-title">
        <div @click.outside="closeImport()" class="modal-panel sm:max-w-lg">
            <div class="modal-head">
                <h2 id="import-json-title" class="section-title">Import pertanyaan dari file JSON</h2>
                <button type="button" @click="closeImport()" class="btn-icon text-slate-500 hover:bg-slate-100" aria-label="Tutup">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="p-5 space-y-4">
                <p class="text-sm text-slate-600">
                    Pilih file hasil <strong>Unduh template</strong> atau file JSON pertanyaan lain. Format lama (tanpa tingkat Standar) otomatis dimasukkan ke "Standar Pendidikan".
                </p>

                <div>
                    <label for="import-json-file" class="label">File JSON</label>
                    <input id="import-json-file" type="file" accept=".json,application/json" x-ref="importInput" @change="handleImportFile($event)"
                           class="w-full text-sm text-slate-600 border border-slate-300 rounded-xl bg-white file:mr-3 file:min-h-[44px] file:py-2 file:px-4 file:border-0 file:text-sm file:font-semibold file:bg-brand-100 file:text-brand-800 hover:file:bg-brand-200">
                </div>

                <div x-show="importError" x-cloak class="alert bg-rose-50 border-rose-200 text-rose-800" role="alert">
                    <i data-lucide="alert-circle" class="w-5 h-5 flex-none"></i>
                    <span x-text="importError"></span>
                </div>

                <div x-show="importPreview" x-cloak class="rounded-xl border border-brand-200 bg-brand-50 p-4 space-y-2">
                    <p class="text-sm font-bold text-brand-900">
                        File terbaca: <span x-text="importStats.standar"></span> standar,
                        <span x-text="importStats.bab"></span> bab,
                        <span x-text="importStats.item"></span> pertanyaan
                    </p>
                    <ul class="text-sm text-slate-700 space-y-0.5 list-disc pl-5">
                        <template x-for="s in (importPreview || [])" :key="s.id">
                            <li><span x-text="s.title"></span> <span class="text-slate-500">(<span x-text="countItems(s)"></span> pertanyaan)</span></li>
                        </template>
                    </ul>
                    <p class="text-xs text-slate-600">Hasil import belum tersimpan sampai Anda menekan Simpan draf.</p>
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-1">
                    <button type="button" @click="closeImport()" class="btn btn-secondary">Batal</button>
                    <button type="button" @click="applyImport('replace')" :disabled="!importPreview" class="btn btn-danger" title="Mengganti seluruh isi penyusun saat ini">
                        Ganti seluruh isi
                    </button>
                    <button type="button" @click="applyImport('append')" :disabled="!importPreview" class="btn btn-primary" title="Menambahkan hasil import setelah isi saat ini">
                        Tambahkan ke akhir
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bar aksi selalu terlihat -->
    <div class="sticky bottom-20 lg:bottom-4 z-20">
        <div class="card p-3 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <p class="hidden md:flex items-center gap-2 text-sm text-slate-600">
                <i data-lucide="info" class="w-4 h-4 text-slate-400 flex-none"></i>
                <span>Perubahan belum tersimpan sebelum Anda menekan <strong class="font-semibold">Simpan draf</strong>.</span>
            </p>

            <div class="grid grid-cols-2 sm:flex gap-2">
                <form action="{{ route('questions.exportJson') }}" method="POST" @submit="prepareSubmit()" class="contents">
                    @csrf
                    <input type="hidden" name="konten_json" x-ref="exportJsonInput" :value="JSON.stringify(standars)">
                    <button type="submit" class="btn btn-secondary" title="Unduh template pertanyaan final dalam format JSON">
                        <i data-lucide="file-output" class="w-4 h-4"></i>
                        <span>Unduh template</span>
                    </button>
                </form>

                <form action="{{ route('questions.saveDraft') }}" method="POST" @submit="prepareSubmit()" class="contents">
                    @csrf
                    <input type="hidden" name="konten_json" x-ref="draftJsonInput" :value="JSON.stringify(standars)">
                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan draf</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

<script>
    function questionBuilderEngine() {
        const uid = (prefix) => prefix + '-' + Date.now() + '-' + Math.floor(Math.random() * 10000);
        const newItem    = () => ({ id: uid('item'),    indikator: '', dokumen_pendukung: '' });
        const newMicro   = () => ({ id: uid('sub'),     title: 'Sub Bab Baru', items: [newItem()] });
        const newMacro   = () => ({ id: uid('bab'),     title: 'Bab Baru', micros: [newMicro()] });
        const newStandar = () => ({ id: uid('standar'), title: 'Standar Baru', macros: [newMacro()] });

        // Parser JSON ketat: menolak sintaks rusak maupun key duplikat dalam satu objek
        const parseJsonStrict = (text) => {
            let i = 0;
            const len = text.length;
            const ws = () => { while (i < len && /\s/.test(text[i])) i++; };
            const fail = (msg) => { throw new Error(msg); };

            const parseString = () => {
                if (text[i] !== '"') fail('Format string JSON tidak valid.');
                i++;
                let out = '';
                while (i < len) {
                    const ch = text[i++];
                    if (ch === '"') return out;
                    if (ch === '\\') {
                        if (i >= len) fail('Escape karakter JSON tidak lengkap.');
                        const esc = text[i++];
                        if (esc === '"' || esc === '\\' || esc === '/') out += esc;
                        else if (esc === 'b') out += '\b';
                        else if (esc === 'f') out += '\f';
                        else if (esc === 'n') out += '\n';
                        else if (esc === 'r') out += '\r';
                        else if (esc === 't') out += '\t';
                        else if (esc === 'u') {
                            const hex = text.slice(i, i + 4);
                            if (!/^[0-9a-fA-F]{4}$/.test(hex)) fail('Unicode escape JSON tidak valid.');
                            out += String.fromCharCode(parseInt(hex, 16));
                            i += 4;
                        } else {
                            fail('Escape karakter JSON tidak dikenali: \\' + esc);
                        }
                    } else if (ch.charCodeAt(0) < 0x20) {
                        fail('Karakter kontrol tidak diizinkan dalam string JSON.');
                    } else {
                        out += ch;
                    }
                }
                fail('String JSON tidak ditutup dengan tanda kutip.');
            };

            const parseNumber = () => {
                const match = /^-?(?:0|[1-9]\d*)(?:\.\d+)?(?:[eE][+-]?\d+)?/.exec(text.slice(i));
                if (!match) fail('Format angka JSON tidak valid.');
                i += match[0].length;
                return Number(match[0]);
            };

            const parseArray = () => {
                i++;
                ws();
                const arr = [];
                if (text[i] === ']') { i++; return arr; }
                while (true) {
                    ws();
                    arr.push(parseValue());
                    ws();
                    if (text[i] === ']') { i++; return arr; }
                    if (text[i] !== ',') fail('Diharapkan tanda koma (,) atau tutup kurung siku (]).');
                    i++;
                }
            };

            const parseObject = () => {
                i++;
                ws();
                const obj = {};
                const seen = new Set();
                if (text[i] === '}') { i++; return obj; }
                while (true) {
                    ws();
                    if (text[i] !== '"') fail('Key objek JSON harus berupa string dengan tanda kutip ganda.');
                    const key = parseString();
                    if (seen.has(key)) {
                        fail('Terdapat key duplikat "' + key + '" di dalam objek JSON.');
                    }
                    seen.add(key);
                    ws();
                    if (text[i] !== ':') fail('Diharapkan tanda titik dua (:) setelah key "' + key + '".');
                    i++;
                    ws();
                    obj[key] = parseValue();
                    ws();
                    if (text[i] === '}') { i++; return obj; }
                    if (text[i] !== ',') fail('Diharapkan tanda koma (,) atau tutup kurung kurawal (}).');
                    i++;
                }
            };

            const parseValue = () => {
                ws();
                if (i >= len) fail('Akhir file JSON tidak terduga.');
                const ch = text[i];
                if (ch === '{') return parseObject();
                if (ch === '[') return parseArray();
                if (ch === '"') return parseString();
                if (ch === '-' || (ch >= '0' && ch <= '9')) return parseNumber();
                if (text.startsWith('true', i)) { i += 4; return true; }
                if (text.startsWith('false', i)) { i += 5; return false; }
                if (text.startsWith('null', i)) { i += 4; return null; }
                fail('Token JSON tidak valid di posisi ' + i + '.');
            };

            const result = parseValue();
            ws();
            if (i !== len) fail('Terdapat karakter tambahan setelah akhir dokumen JSON.');
            return result;
        };

        const isPlainObject = (v) => v !== null && typeof v === 'object' && !Array.isArray(v);
        const assertAllowedKeys = (obj, allowed, context) => {
            for (const key of Object.keys(obj)) {
                if (!allowed.includes(key)) {
                    throw new Error(context + ' memiliki atribut tidak dikenali: "' + key + '".');
                }
            }
        };

        // Validasi atomik: seluruh tingkat harus valid tanpa cacat sedikit pun
        const normalizeImport = (raw) => {
            let data = raw;

            if (isPlainObject(data)) {
                assertAllowedKeys(data, ['aplikasi', 'versi', 'tanggal_export', 'pertanyaan'], 'Root JSON');
                if (!Array.isArray(data.pertanyaan) || data.pertanyaan.length === 0) {
                    throw new Error('Atribut "pertanyaan" wajib berupa daftar (array) dan tidak boleh kosong.');
                }
                if ('aplikasi' in data && (typeof data.aplikasi !== 'string' || data.aplikasi.trim() === '')) {
                    throw new Error('Atribut "aplikasi" pada root JSON tidak valid.');
                }
                data = data.pertanyaan;
            } else if (!Array.isArray(data) || data.length === 0) {
                throw new Error('Struktur utama JSON harus berupa objek template atau daftar standar yang tidak kosong.');
            }

            // Dukungan format lama (daftar bab langsung tanpa tingkat Standar)
            const first = data[0];
            if (isPlainObject(first) && 'micros' in first && !('macros' in first)) {
                data = [{ title: 'Standar Pendidikan', macros: data }];
            }

            return data.map((s, sIdx) => {
                if (!isPlainObject(s)) {
                    throw new Error('Standar ke-' + (sIdx + 1) + ' bukan objek JSON yang valid.');
                }
                assertAllowedKeys(s, ['id', 'title', 'macros'], 'Standar ke-' + (sIdx + 1));
                if (typeof s.title !== 'string' || s.title.trim() === '') {
                    throw new Error('Standar ke-' + (sIdx + 1) + ' tidak memiliki atribut "title" yang valid.');
                }
                if (!Array.isArray(s.macros) || s.macros.length === 0) {
                    throw new Error('Standar "' + s.title + '" harus memiliki minimal 1 bab ("macros").');
                }

                const macros = s.macros.map((m, mIdx) => {
                    if (!isPlainObject(m)) {
                        throw new Error('Bab ke-' + (mIdx + 1) + ' pada "' + s.title + '" bukan objek JSON yang valid.');
                    }
                    assertAllowedKeys(m, ['id', 'title', 'micros'], 'Bab ke-' + (mIdx + 1) + ' pada "' + s.title + '"');
                    if (typeof m.title !== 'string' || m.title.trim() === '') {
                        throw new Error('Bab ke-' + (mIdx + 1) + ' pada "' + s.title + '" tidak memiliki atribut "title" yang valid.');
                    }
                    if (!Array.isArray(m.micros) || m.micros.length === 0) {
                        throw new Error('Bab "' + m.title + '" harus memiliki minimal 1 sub bab ("micros").');
                    }

                    const micros = m.micros.map((mc, mcIdx) => {
                        if (!isPlainObject(mc)) {
                            throw new Error('Sub bab ke-' + (mcIdx + 1) + ' pada "' + m.title + '" bukan objek JSON yang valid.');
                        }
                        assertAllowedKeys(mc, ['id', 'title', 'items'], 'Sub bab ke-' + (mcIdx + 1) + ' pada "' + m.title + '"');
                        if (typeof mc.title !== 'string' || mc.title.trim() === '') {
                            throw new Error('Sub bab ke-' + (mcIdx + 1) + ' pada "' + m.title + '" tidak memiliki atribut "title" yang valid.');
                        }
                        if (!Array.isArray(mc.items) || mc.items.length === 0) {
                            throw new Error('Sub bab "' + mc.title + '" harus memiliki minimal 1 pertanyaan ("items").');
                        }

                        const items = mc.items.map((it, itIdx) => {
                            if (!isPlainObject(it)) {
                                throw new Error('Pertanyaan ke-' + (itIdx + 1) + ' pada "' + mc.title + '" bukan objek JSON yang valid.');
                            }
                            assertAllowedKeys(it, ['id', 'indikator', 'dokumen_pendukung'], 'Pertanyaan ke-' + (itIdx + 1) + ' pada "' + mc.title + '"');
                            if (typeof it.indikator !== 'string' || it.indikator.trim() === '') {
                                throw new Error('Pertanyaan ke-' + (itIdx + 1) + ' pada "' + mc.title + '" tidak memiliki atribut "indikator" yang valid.');
                            }
                            if (!('dokumen_pendukung' in it) || typeof it.dokumen_pendukung !== 'string') {
                                throw new Error('Pertanyaan ke-' + (itIdx + 1) + ' pada "' + mc.title + '" tidak memiliki atribut "dokumen_pendukung" yang valid.');
                            }

                            return {
                                id: uid('item'),
                                indikator: it.indikator,
                                dokumen_pendukung: it.dokumen_pendukung,
                            };
                        });

                        return {
                            id: uid('sub'),
                            title: mc.title,
                            items,
                        };
                    });

                    return {
                        id: uid('bab'),
                        title: m.title,
                        micros,
                    };
                });

                return {
                    id: uid('standar'),
                    title: s.title,
                    macros,
                };
            });
        };

        return {
            standars: @json($questions ?? []),

            // ---- Import JSON (dibaca di browser, belum disimpan ke server) ----
            showImport: false,
            importPreview: null,
            importError: '',
            importNotice: '',

            get importStats() {
                const s = this.importPreview || [];
                return {
                    standar: s.length,
                    bab: s.reduce((a, x) => a + x.macros.length, 0),
                    item: s.reduce((a, x) => a + this.countItems(x), 0),
                };
            },

            openImport() {
                this.importPreview = null;
                this.importError = '';
                this.showImport = true;
            },
            closeImport() {
                this.showImport = false;
                this.importPreview = null;
                this.importError = '';
                if (this.$refs.importInput) this.$refs.importInput.value = '';
            },

            handleImportFile(event) {
                this.importPreview = null;
                this.importError = '';
                const file = event.target.files && event.target.files[0];
                if (!file) return;

                if (!/\.json$/i.test(file.name)) {
                    this.importError = 'Impor ditolak: file harus berformat .json.';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    this.importError = 'Impor ditolak: ukuran file terlalu besar (maksimal 5 MB).';
                    return;
                }

                const reader = new FileReader();
                reader.onload = () => {
                    try {
                        const cleanText = String(reader.result).replace(/^\uFEFF/, '');
                        const raw = parseJsonStrict(cleanText);
                        this.importPreview = normalizeImport(raw);
                    } catch (e) {
                        this.importPreview = null;
                        this.importError = 'Impor ditolak: ' + (e && e.message ? e.message : 'Format JSON tidak sesuai.');
                    }
                };
                reader.onerror = () => { this.importError = 'Impor ditolak: file tidak dapat dibaca.'; };
                reader.readAsText(file);
            },

            applyImport(mode) {
                if (!this.importPreview) return;
                const stats = this.importStats;

                if (mode === 'replace') {
                    this.standars = this.importPreview;
                } else {
                    this.standars.push(...this.importPreview);
                }

                this.importNotice = (mode === 'replace' ? 'Seluruh isi diganti' : 'Ditambahkan ke akhir')
                    + ': ' + stats.standar + ' standar, ' + stats.bab + ' bab, ' + stats.item + ' pertanyaan.';
                this.closeImport();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },

            prepareSubmit() {
                const dataString = JSON.stringify(this.standars);
                if (this.$refs.draftJsonInput) this.$refs.draftJsonInput.value = dataString;
                if (this.$refs.exportJsonInput) this.$refs.exportJsonInput.value = dataString;
            },

            countItems(standar) {
                return (standar.macros || []).reduce((a, m) =>
                    a + (m.micros || []).reduce((b, mc) => b + (mc.items || []).length, 0), 0);
            },

            // ---- Standar ----
            addStandar() { this.standars.push(newStandar()); },
            removeStandar(sIdx) {
                if (confirm('Hapus Standar beserta seluruh bab, sub bab, dan pertanyaan di dalamnya?')) {
                    this.standars.splice(sIdx, 1);
                }
            },

            // ---- Bab ----
            addMacro(sIdx) { this.standars[sIdx].macros.push(newMacro()); },
            removeMacro(sIdx, mIdx) {
                if (confirm('Hapus Bab beserta seluruh isinya?')) {
                    this.standars[sIdx].macros.splice(mIdx, 1);
                }
            },

            // ---- Sub bab ----
            addMicro(sIdx, mIdx) { this.standars[sIdx].macros[mIdx].micros.push(newMicro()); },
            removeMicro(sIdx, mIdx, mcIdx) {
                if (confirm('Hapus Sub Bab beserta seluruh isinya?')) {
                    this.standars[sIdx].macros[mIdx].micros.splice(mcIdx, 1);
                }
            },

            // ---- Pertanyaan ----
            addItem(sIdx, mIdx, mcIdx) { this.standars[sIdx].macros[mIdx].micros[mcIdx].items.push(newItem()); },
            removeItem(sIdx, mIdx, mcIdx, itIdx) {
                this.standars[sIdx].macros[mIdx].micros[mcIdx].items.splice(itIdx, 1);
            }
        }
    }
</script>
@endsection