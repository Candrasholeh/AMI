<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\Fakultas;
use App\Models\User;
use App\Models\AuditItem;
use App\Models\AuditStandar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Support\QuestionTemplate;
use App\Support\PanduanAmi;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class AuditController extends Controller
{
    /**
     * Dashboard admin: hanya posisi kegiatan saat ini (berapa yang sedang diisi, dinilai, selesai)
     * dan daftar singkat kegiatan yang sedang berjalan. Daftar lengkap ada di menu Kelola Audit.
     */
    public function adminDashboard()
    {
        $all = Audit::with(['prodi'])->withCount('macros')->get();

        $counts = ['belum' => 0, 'auditi' => 0, 'auditor' => 0, 'selesai' => 0];
        $tahunIni = (int) now()->year;
        foreach ($all as $audit) {
            $key = $audit->tahapKey();
            // "Selesai" hanya dihitung untuk tahun berjalan; audit tahun lalu sudah menjadi riwayat
            if ($key === 'selesai' && $audit->tanggal_mulai?->year !== $tahunIni) {
                continue;
            }
            $counts[$key]++;
        }
        $total = $all->count();

        // Kegiatan yang sedang berjalan, tenggat terdekat di atas
        $berjalan = $all
            ->filter(fn ($a) => in_array($a->tahapKey(), ['auditi', 'auditor'], true))
            ->sortBy(fn ($a) => $a->batasUntuk($a->tahapKey())?->toDateString() ?? '9999-12-31')
            ->values();

        // Kegiatan aktif yang belum punya pertanyaan sama sekali
        $tanpaPertanyaan = $all->filter(fn ($a) => $a->macros_count === 0 && $a->tahapKey() !== 'selesai')->values();

        $progress = $this->hitungProgress($berjalan->take(5)->pluck('id_audit')->all());

        $panduan = PanduanAmi::info();

        return view('admin.dashboard', compact('counts', 'total', 'berjalan', 'tanpaPertanyaan', 'progress', 'tahunIni', 'panduan'));
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        // Batasan menurut peran. Audit yang sudah lewat tenggat TIDAK disembunyikan, hanya dikunci.
        $dasar = Audit::query();
        if ($user->role !== 'admin') {
            $dasar->whereDate('tanggal_mulai', '<=', now()->toDateString());

            if ($user->role === 'auditi') {
                if ($user->prodi_id) {
                    $dasar->where('prodi_id', $user->prodi_id);
                } else {
                    $dasar->whereRaw('1 = 0');
                }
            } elseif ($user->role === 'auditor') {
                $dasar->where('auditor_id', $user->id);
            }
        }

        // Audit lama tidak dihapus dan tidak perlu diarsipkan: cukup pilih tahunnya (tahun dari tanggal mulai).
        $daftarTahun = (clone $dasar)
            ->whereNotNull('tanggal_mulai')
            ->selectRaw('YEAR(tanggal_mulai) as tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun')
            ->map(fn ($t) => (int) $t);

        $tahunReq = $request->input('tahun');
        if ($tahunReq === 'semua') {
            $tahun = null;
        } elseif (is_numeric($tahunReq)) {
            $tahun = (int) $tahunReq;
        } else {
            // Bawaan: tahun berjalan; kalau tidak ada data, tahun terbaru yang ada
            $tahun = $daftarTahun->contains((int) now()->year) ? (int) now()->year : $daftarTahun->first();
        }

        $query = (clone $dasar)->with(['fakultas', 'prodi', 'auditor']);

        if ($tahun) {
            $query->whereYear('tanggal_mulai', $tahun);
        }
        if ($request->filled('search')) {
            $query->where('nama_audit', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('tahap')) {
            $query->tahap($request->tahap);
        }

        if ($user->role === 'admin') {
            // Terbaru di atas (tanggal, bulan, dan tahun terbaru paling atas)
            $audits = $query->orderByDesc('tanggal_mulai')->orderBy('nama_audit')->get();
            $punyaIsian = $this->idAuditDenganIsian($audits->pluck('id_audit')->all())->flip();
        } else {
            $audits = $query->orderBy('tanggal_mulai', 'desc')->get();
            $punyaIsian = collect();
        }

        $fakultas = Fakultas::with('prodis')->get();
        $auditors = User::where('role', 'auditor')->get();

        $panduan = PanduanAmi::info();

        return view('audit.index', compact('audits', 'fakultas', 'auditors', 'daftarTahun', 'tahun', 'punyaIsian', 'panduan'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_audit'       => 'required|string|max:255',
            'tanggal_mulai'    => 'required|date',
            'deadline_auditi'  => 'required|date|after_or_equal:tanggal_mulai',
            'deadline_auditor' => 'required|date|after:deadline_auditi',
            'fakultas_id'      => 'required|exists:fakultas,id',
            'prodi_id'         => 'required|exists:prodis,id',
            'auditor_id'       => 'required|exists:users,id',
            'link_surat_pemberitahuan' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            'link_surat_tugas'         => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            'import_draft'     => 'nullable|boolean',
            'json_file'        => 'nullable|file|mimes:json|max:5120',
        ], $this->pesanTanggal());

        // Validasi berkas JSON secara atomik sebelum membuat data audit di database
        $questions = null;
        if ($request->hasFile('json_file')) {
            try {
                $content   = file_get_contents($request->file('json_file')->getRealPath());
                $questions = $this->parseAndValidateQuestionJson($content);
            } catch (InvalidArgumentException $e) {
                return back()->withInput()->with('error', 'Impor JSON ditolak: ' . $e->getMessage());
            }
        } elseif ($request->boolean('import_draft')) {
            $draftPath = 'question_template_draft.json';
            if (Storage::exists($draftPath)) {
                $content = Storage::get($draftPath);
                $decoded = json_decode($content, true);
                $questions = $decoded['pertanyaan'] ?? $decoded;
            }
        }

        $audit = DB::transaction(function () use ($request, $questions) {
            $audit = Audit::create([
                'nama_audit'       => $request->nama_audit,
                'tanggal_mulai'    => $request->tanggal_mulai,
                'deadline_auditi'  => $request->deadline_auditi,
                'deadline_auditor' => $request->deadline_auditor,
                'fakultas_id'      => $request->fakultas_id,
                'prodi_id'         => $request->prodi_id,
                'auditor_id'       => $request->auditor_id,
                'link_surat_pemberitahuan' => $request->input('link_surat_pemberitahuan') ?: null,
                'link_surat_tugas'         => $request->input('link_surat_tugas') ?: null,
            ]);

            if (is_array($questions) && !empty($questions)) {
                $this->buatStrukturPertanyaan($audit, $questions);
            }

            return $audit;
        });

        if (is_array($questions) && !empty($questions)) {
            return $this->kembaliKeJadwal($audit, 'Kegiatan Audit berhasil ditambahkan beserta struktur pertanyaan!' . $this->pesanSurat($audit));
        }

        return $this->kembaliKeJadwal($audit, 'Kegiatan Audit berhasil ditambahkan!' . $this->pesanSurat($audit));
    }

    public function show($id)
    {
        $audit = Audit::with(['fakultas', 'prodi', 'auditor', 'standars.macros.micros.items'])->findOrFail($id);

        $this->authorizeAuditAccess($audit, Auth::user());

        return view('audit.show', compact('audit'));
    }

    /**
     * Memperbarui data audit (Mendukung Multi-Link Dokumen Auditi & Validasi Kesimpulan Standar)
     */
    public function update(Request $request, $id)
    {
        $audit = Audit::findOrFail($id);
        $user  = Auth::user();

        if ($request->has('nama_audit')) {
            if ($user->role !== 'admin') {
                abort(403, 'Hanya admin yang dapat mengubah data kegiatan audit.');
            }

            $request->validate([
                'nama_audit'       => 'required|string|max:255',
                'tanggal_mulai'    => 'required|date',
                'deadline_auditi'  => 'required|date|after_or_equal:tanggal_mulai',
                'deadline_auditor' => 'required|date|after:deadline_auditi',
                'fakultas_id'      => 'required|exists:fakultas,id',
                'prodi_id'         => 'required|exists:prodis,id',
                'auditor_id'       => 'required|exists:users,id',
                'link_surat_pemberitahuan' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
                'link_surat_tugas'         => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
            ], $this->pesanTanggal());

            $audit->update([
                'nama_audit'       => $request->nama_audit,
                'tanggal_mulai'    => $request->tanggal_mulai,
                'deadline_auditi'  => $request->deadline_auditi,
                'deadline_auditor' => $request->deadline_auditor,
                'fakultas_id'      => $request->fakultas_id,
                'prodi_id'         => $request->prodi_id,
                'auditor_id'       => $request->auditor_id,
                'link_surat_pemberitahuan' => $request->input('link_surat_pemberitahuan') ?: null,
                'link_surat_tugas'         => $request->input('link_surat_tugas') ?: null,
            ]);

            return $this->kembaliKeJadwal($audit->fresh(), 'Data kegiatan audit berhasil diperbarui!');
        }

        if ($request->has('items') || $request->has('standar_catatan')) {
            // Hanya auditi & auditor yang boleh mengisi/menilai
            if (!in_array($user->role, ['auditi', 'auditor'], true)) {
                return back()->with('error', 'Akun Anda tidak dapat mengisi atau menilai audit.');
            }

            // Auditi hanya untuk prodinya, auditor hanya untuk audit yang ditugaskan kepadanya
            $this->authorizeAuditAccess($audit, $user);

            // PENGUNCIAN BERDASARKAN TENGGAT
            $fase = $audit->faseUntuk($user->role);
            if ($fase === 'terkunci') {
                $batas = $audit->batasUntuk($user->role)?->format('d M Y');
                return back()->with('error', 'Waktu ' . ($user->role === 'auditi' ? 'pengisian' : 'penilaian') . " sudah berakhir pada {$batas}. Audit ini terkunci.");
            }
            if ($fase === 'belum') {
                $mulai = $audit->mulaiUntuk($user->role)?->format('d M Y');
                return back()->with('error', ($user->role === 'auditi' ? 'Pengisian' : 'Penilaian') . " baru dibuka mulai {$mulai}.");
            }

            // Validasi format URL auditi sebelum menyimpan apa pun ke database
            if ($user->role === 'auditi' && $request->has('items')) {
                $trimmedItems = [];
                foreach ((array) $request->input('items', []) as $itemId => $data) {
                    if (!is_array($data)) {
                        continue;
                    }
                    if (isset($data['links']) && is_array($data['links'])) {
                        $trimmedItems[$itemId]['links'] = array_map(
                            fn ($link) => is_string($link) ? (trim($link) === '' ? null : trim($link)) : $link,
                            $data['links']
                        );
                    }
                    if (array_key_exists('link_dokumen', $data)) {
                        $val = $data['link_dokumen'];
                        $trimmedItems[$itemId]['link_dokumen'] = is_string($val) ? (trim($val) === '' ? null : trim($val)) : $val;
                    }
                }

                $validator = Validator::make(
                    ['items' => $trimmedItems],
                    [
                        'items'                => ['nullable', 'array'],
                        'items.*.links'        => ['nullable', 'array'],
                        'items.*.links.*'      => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
                        'items.*.link_dokumen' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
                    ],
                    [
                        'items.*.links.*.url'        => 'Link dokumen bukti harus berupa alamat URL yang valid (contoh: https://drive.google.com/...).',
                        'items.*.links.*.regex'      => 'Link dokumen bukti harus diawali http:// atau https://.',
                        'items.*.links.*.max'        => 'Link dokumen bukti terlalu panjang (maksimal 2048 karakter).',
                        'items.*.link_dokumen.url'   => 'Link dokumen bukti harus berupa alamat URL yang valid (contoh: https://drive.google.com/...).',
                        'items.*.link_dokumen.regex' => 'Link dokumen bukti harus diawali http:// atau https://.',
                        'items.*.link_dokumen.max'   => 'Link dokumen bukti terlalu panjang (maksimal 2048 karakter).',
                    ]
                );

                if ($validator->fails()) {
                    return back()
                        ->withErrors($validator)
                        ->withInput()
                        ->with('error', 'Penyimpanan ditolak: ' . $validator->errors()->first());
                }
            }

            // Validasi batas karakter kesimpulan auditor per standar (maksimal 5.000 karakter)
            if ($user->role === 'auditor') {
                $normalizedStandarCatatan = [];
                foreach ((array) $request->input('standar_catatan', []) as $sId => $text) {
                    $normalizedStandarCatatan[$sId] = is_string($text)
                        ? str_replace("\r\n", "\n", $text)
                        : $text;
                }

                $validator = Validator::make(
                    ['standar_catatan' => $normalizedStandarCatatan],
                    [
                        'standar_catatan'   => ['nullable', 'array'],
                        'standar_catatan.*' => ['nullable', 'string', 'max:5000'],
                    ],
                    [
                        'standar_catatan.*.string' => 'Kesimpulan auditor harus berupa teks.',
                        'standar_catatan.*.max'    => 'Kesimpulan auditor per standar tidak boleh lebih dari 5.000 karakter.',
                    ]
                );

                if ($validator->fails()) {
                    return back()
                        ->withErrors($validator)
                        ->withInput()
                        ->with('error', 'Penyimpanan ditolak: ' . $validator->errors()->first());
                }
            }

            // Hanya item milik audit ini yang boleh diubah
            $audit->load('standars', 'macros.micros.items');
            $allowedIds = $audit->macros
                ->flatMap(fn ($macro) => $macro->micros)
                ->flatMap(fn ($micro) => $micro->items)
                ->pluck('id')
                ->all();

            foreach ((array) $request->input('items', []) as $itemId => $data) {
                if (!is_array($data) || !in_array((int) $itemId, $allowedIds, true)) {
                    continue;
                }

                $item = AuditItem::find($itemId);
                if (!$item) {
                    continue;
                }

                $itemData = [];

                if ($user->role === 'auditi') {
                    // Auditi hanya boleh mengisi link dokumen (http/https saja)
                    if (isset($data['links']) && is_array($data['links'])) {
                        $cleanLinks = array_values(array_filter(array_map('trim', $data['links']), function ($link) {
                            return $link !== '' && preg_match('#^https?://#i', $link);
                        }));
                        $itemData['link_dokumen'] = json_encode($cleanLinks);
                    } elseif (isset($data['link_dokumen']) && preg_match('#^https?://#i', trim($data['link_dokumen']))) {
                        $itemData['link_dokumen'] = trim($data['link_dokumen']);
                    }
                } else {
                    // Auditor hanya boleh mengisi skor (0-4) dan catatan
                    if (isset($data['skor'])) $itemData['skor'] = max(0, min(4, (int) $data['skor']));
                    if (isset($data['catatan'])) $itemData['catatan'] = $data['catatan'];
                }

                if (!empty($itemData)) $item->update($itemData);
            }

            // Kesimpulan auditor per standar
            if ($user->role === 'auditor') {
                $standarIds = $audit->standars->pluck('id')->all();

                foreach ((array) $request->input('standar_catatan', []) as $standarId => $catatan) {
                    if (!in_array((int) $standarId, $standarIds, true) || !is_string($catatan)) {
                        continue;
                    }

                    $cleanCatatan = trim(str_replace("\r\n", "\n", $catatan));
                    AuditStandar::where('id', (int) $standarId)
                        ->where('audit_id', $audit->id_audit)
                        ->update(['catatan' => $cleanCatatan !== '' ? $cleanCatatan : null]);
                }
            }
        }

        return back()->with('success', 'Perubahan data audit berhasil disimpan.');
    }

    public function importQuestions(Request $request, $id)
    {
        $audit = Audit::findOrFail($id);
        $questions = null;

        if ($request->hasFile('json_file')) {
            $request->validate([
                'json_file' => 'required|file|mimes:json|max:5120',
            ]);

            try {
                $content   = file_get_contents($request->file('json_file')->getRealPath());
                $questions = $this->parseAndValidateQuestionJson($content);
            } catch (InvalidArgumentException $e) {
                return back()->with('error', 'Impor JSON ditolak: ' . $e->getMessage());
            }
        } else {
            $draftPath = 'question_template_draft.json';
            if (!Storage::exists($draftPath)) {
                return back()->with('error', 'Draft pertanyaan belum dibuat. Silakan susun di menu Kelola Pertanyaan terlebih dahulu.');
            }
            $content = Storage::get($draftPath);
            $decoded = json_decode($content, true);
            $questions = $decoded['pertanyaan'] ?? $decoded;
        }

        if (!is_array($questions) || empty($questions)) {
            return back()->with('error', 'Format data pertanyaan tidak valid atau kosong.');
        }

        DB::transaction(function () use ($audit, $questions) {
            // Hapus struktur lama (indikator > sub bab > bab > standar)
            foreach ($audit->macros as $oldMacro) {
                foreach ($oldMacro->micros as $oldMicro) {
                    $oldMicro->items()->delete();
                }
                $oldMacro->micros()->delete();
            }
            $audit->macros()->delete();
            $audit->standars()->delete();

            $this->buatStrukturPertanyaan($audit, $questions);
        });

        return back()->with('success', 'Pertanyaan hasil perancangan berhasil di-import ke kegiatan audit ini!');
    }

    /**
     * Memastikan auditi hanya mengakses audit prodinya dan auditor hanya mengakses audit yang ditugaskan.
     */
    private function authorizeAuditAccess(Audit $audit, $user): void
    {
        if (!$user) {
            abort(403);
        }

        if ($user->role === 'auditi' && (!$user->prodi_id || $user->prodi_id != $audit->prodi_id)) {
            abort(403, 'Anda tidak memiliki akses ke audit program studi ini.');
        }

        if ($user->role === 'auditor' && $user->id != $audit->auditor_id) {
            abort(403, 'Anda tidak ditugaskan pada kegiatan audit ini.');
        }
    }

    /**
     * Validasi atomik atas berkas JSON pertanyaan (menolak sintaks rusak, key duplikat, dan key tidak sesuai skema).
     */
    private function parseAndValidateQuestionJson(string $rawContent): array
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);
        $decoded = $this->decodeJsonStrict($clean);

        if (!is_array($decoded) || empty($decoded)) {
            throw new InvalidArgumentException('Isi berkas JSON kosong atau tidak dikenali.');
        }

        if (!array_is_list($decoded)) {
            $this->assertAllowedKeys($decoded, ['aplikasi', 'versi', 'tanggal_export', 'pertanyaan'], 'Root JSON');

            if (!isset($decoded['pertanyaan']) || !is_array($decoded['pertanyaan']) || !array_is_list($decoded['pertanyaan']) || empty($decoded['pertanyaan'])) {
                throw new InvalidArgumentException('Atribut "pertanyaan" wajib berupa daftar (array) dan tidak boleh kosong.');
            }

            if (array_key_exists('aplikasi', $decoded) && (!is_string($decoded['aplikasi']) || trim($decoded['aplikasi']) === '')) {
                throw new InvalidArgumentException('Atribut "aplikasi" pada root JSON tidak valid.');
            }

            $standars = $decoded['pertanyaan'];
        } else {
            $standars = $decoded;
        }

        $first = $standars[0] ?? null;
        if (is_array($first) && !array_is_list($first) && array_key_exists('micros', $first) && !array_key_exists('macros', $first)) {
            $standars = [[
                'title'  => 'Standar Pendidikan',
                'macros' => $standars,
            ]];
        }

        foreach ($standars as $sIdx => $standar) {
            $sLabel = 'Standar ke-' . ($sIdx + 1);
            if (!is_array($standar) || array_is_list($standar)) {
                throw new InvalidArgumentException("{$sLabel} bukan objek JSON yang valid.");
            }
            $this->assertAllowedKeys($standar, ['id', 'title', 'macros'], $sLabel);

            if (!isset($standar['title']) || !is_string($standar['title']) || trim($standar['title']) === '') {
                throw new InvalidArgumentException("{$sLabel} tidak memiliki atribut \"title\" yang valid.");
            }
            if (!isset($standar['macros']) || !is_array($standar['macros']) || !array_is_list($standar['macros']) || empty($standar['macros'])) {
                throw new InvalidArgumentException("Standar \"{$standar['title']}\" harus memiliki minimal 1 bab (\"macros\").");
            }

            foreach ($standar['macros'] as $mIdx => $macro) {
                $mLabel = 'Bab ke-' . ($mIdx + 1) . " pada \"{$standar['title']}\"";
                if (!is_array($macro) || array_is_list($macro)) {
                    throw new InvalidArgumentException("{$mLabel} bukan objek JSON yang valid.");
                }
                $this->assertAllowedKeys($macro, ['id', 'title', 'micros'], $mLabel);

                if (!isset($macro['title']) || !is_string($macro['title']) || trim($macro['title']) === '') {
                    throw new InvalidArgumentException("{$mLabel} tidak memiliki atribut \"title\" yang valid.");
                }
                if (!isset($macro['micros']) || !is_array($macro['micros']) || !array_is_list($macro['micros']) || empty($macro['micros'])) {
                    throw new InvalidArgumentException("Bab \"{$macro['title']}\" harus memiliki minimal 1 sub bab (\"micros\").");
                }

                foreach ($macro['micros'] as $mcIdx => $micro) {
                    $mcLabel = 'Sub bab ke-' . ($mcIdx + 1) . " pada \"{$macro['title']}\"";
                    if (!is_array($micro) || array_is_list($micro)) {
                        throw new InvalidArgumentException("{$mcLabel} bukan objek JSON yang valid.");
                    }
                    $this->assertAllowedKeys($micro, ['id', 'title', 'items'], $mcLabel);

                    if (!isset($micro['title']) || !is_string($micro['title']) || trim($micro['title']) === '') {
                        throw new InvalidArgumentException("{$mcLabel} tidak memiliki atribut \"title\" yang valid.");
                    }
                    if (!isset($micro['items']) || !is_array($micro['items']) || !array_is_list($micro['items']) || empty($micro['items'])) {
                        throw new InvalidArgumentException("Sub bab \"{$micro['title']}\" harus memiliki minimal 1 pertanyaan (\"items\").");
                    }

                    foreach ($micro['items'] as $itIdx => $item) {
                        $itLabel = 'Pertanyaan ke-' . ($itIdx + 1) . " pada \"{$micro['title']}\"";
                        if (!is_array($item) || array_is_list($item)) {
                            throw new InvalidArgumentException("{$itLabel} bukan objek JSON yang valid.");
                        }
                        $this->assertAllowedKeys($item, ['id', 'indikator', 'dokumen_pendukung'], $itLabel);

                        if (!isset($item['indikator']) || !is_string($item['indikator']) || trim($item['indikator']) === '') {
                            throw new InvalidArgumentException("{$itLabel} tidak memiliki atribut \"indikator\" yang valid.");
                        }
                        if (!array_key_exists('dokumen_pendukung', $item) || !is_string($item['dokumen_pendukung'])) {
                            throw new InvalidArgumentException("{$itLabel} tidak memiliki atribut \"dokumen_pendukung\" yang valid.");
                        }
                    }
                }
            }
        }

        return $standars;
    }

    private function assertAllowedKeys(array $data, array $allowedKeys, string $context): void
    {
        foreach (array_keys($data) as $key) {
            if (!in_array((string) $key, $allowedKeys, true)) {
                throw new InvalidArgumentException("{$context} memiliki atribut tidak dikenali: \"{$key}\".");
            }
        }
    }

    /**
     * Parser JSON ketat di PHP untuk mendeteksi sintaks rusak sekaligus key duplikat.
     */
    private function decodeJsonStrict(string $text): mixed
    {
        $i   = 0;
        $len = strlen($text);

        $ws = function () use (&$i, $len, $text): void {
            while ($i < $len && ($text[$i] === ' ' || $text[$i] === "\t" || $text[$i] === "\n" || $text[$i] === "\r")) {
                $i++;
            }
        };

        $parseString = function () use (&$i, $len, $text): string {
            if ($i >= $len || $text[$i] !== '"') {
                throw new InvalidArgumentException('Format string JSON tidak valid.');
            }
            $start = $i;
            $i++;
            while ($i < $len) {
                $ch = $text[$i++];
                if ($ch === '"') {
                    $rawToken = substr($text, $start, $i - $start);
                    $decoded  = json_decode($rawToken, true);
                    if (json_last_error() !== JSON_ERROR_NONE || !is_string($decoded)) {
                        throw new InvalidArgumentException('String JSON mengandung karakter escape tidak valid.');
                    }
                    return $decoded;
                }
                if ($ch === '\\') {
                    if ($i >= $len) {
                        throw new InvalidArgumentException('Escape karakter JSON tidak lengkap.');
                    }
                    $i++;
                }
            }
            throw new InvalidArgumentException('String JSON tidak ditutup dengan tanda kutip.');
        };

        $parseValue = null;

        $parseArray = function () use (&$i, $len, $text, $ws, &$parseValue): array {
            $i++;
            $ws();
            $arr = [];
            if ($i < $len && $text[$i] === ']') {
                $i++;
                return $arr;
            }
            while (true) {
                $ws();
                $arr[] = $parseValue();
                $ws();
                if ($i < $len && $text[$i] === ']') {
                    $i++;
                    return $arr;
                }
                if ($i >= $len || $text[$i] !== ',') {
                    throw new InvalidArgumentException('Struktur array JSON tidak valid.');
                }
                $i++;
            }
        };

        $parseObject = function () use (&$i, $len, $text, $ws, $parseString, &$parseValue): array {
            $i++;
            $ws();
            $obj  = [];
            $seen = [];
            if ($i < $len && $text[$i] === '}') {
                $i++;
                return $obj;
            }
            while (true) {
                $ws();
                $key = $parseString();
                if (isset($seen[$key])) {
                    throw new InvalidArgumentException("Terdapat key duplikat \"{$key}\" di dalam objek JSON.");
                }
                $seen[$key] = true;
                $ws();
                if ($i >= $len || $text[$i] !== ':') {
                    throw new InvalidArgumentException("Diharapkan tanda titik dua (:) setelah key \"{$key}\".");
                }
                $i++;
                $ws();
                $obj[$key] = $parseValue();
                $ws();
                if ($i < $len && $text[$i] === '}') {
                    $i++;
                    return $obj;
                }
                if ($i >= $len || $text[$i] !== ',') {
                    throw new InvalidArgumentException('Struktur objek JSON tidak valid.');
                }
                $i++;
            }
        };

        $parseValue = function () use (&$i, $len, $text, $ws, $parseObject, $parseArray, $parseString): mixed {
            $ws();
            if ($i >= $len) {
                throw new InvalidArgumentException('Akhir berkas JSON tidak terduga.');
            }
            $ch = $text[$i];
            if ($ch === '{') return $parseObject();
            if ($ch === '[') return $parseArray();
            if ($ch === '"') return $parseString();
            if ($ch === '-' || ($ch >= '0' && $ch <= '9')) {
                if (!preg_match('/^-?(?:0|[1-9]\d*)(?:\.\d+)?(?:[eE][+-]?\d+)?/', substr($text, $i), $m)) {
                    throw new InvalidArgumentException('Format angka JSON tidak valid.');
                }
                $i += strlen($m[0]);
                return $m[0] + 0;
            }
            if (substr($text, $i, 4) === 'true')  { $i += 4; return true; }
            if (substr($text, $i, 5) === 'false') { $i += 5; return false; }
            if (substr($text, $i, 4) === 'null')  { $i += 4; return null; }

            throw new InvalidArgumentException("Token JSON tidak valid pada posisi {$i}.");
        };

        $result = $parseValue();
        $ws();
        if ($i !== $len) {
            throw new InvalidArgumentException('Terdapat karakter tambahan setelah akhir dokumen JSON.');
        }

        return $result;
    }

    /**
     * Membuat struktur Standar > Bab > Sub bab > Indikator dari data template.
     * Format lama (daftar bab langsung) otomatis dibungkus ke "Standar Pendidikan".
     */
    private function buatStrukturPertanyaan(Audit $audit, array $questions): void
    {
        $questions = QuestionTemplate::normalize($questions);

        foreach ($questions as $sIdx => $standarData) {
            $standar = $audit->standars()->create([
                'title'  => $standarData['title'] ?? 'Standar',
                'urutan' => $sIdx + 1,
            ]);

            foreach (array_values($standarData['macros'] ?? []) as $mIdx => $macroData) {
                $macro = $standar->macros()->create([
                    'audit_id' => $audit->id_audit,
                    'title'    => $macroData['title'] ?? 'Bab',
                    'urutan'   => $mIdx + 1,
                ]);

                foreach (array_values($macroData['micros'] ?? []) as $mcIdx => $microData) {
                    $micro = $macro->micros()->create([
                        'title'  => $microData['title'] ?? 'Sub Bab',
                        'urutan' => $mcIdx + 1,
                    ]);

                    foreach (array_values($microData['items'] ?? []) as $itIdx => $itemData) {
                        $micro->items()->create([
                            'indikator'         => $itemData['indikator'] ?? '',
                            'dokumen_pendukung' => $itemData['dokumen_pendukung'] ?? '',
                            'urutan'            => $itIdx + 1,
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Progres isian per audit: total indikator, yang sudah ada link dokumen, dan yang sudah ada penilaian.
     * (Penilaian dianggap ada jika skor > 0 atau catatan terisi.)
     */
    private function hitungProgress(array $auditIds)
    {
        if (empty($auditIds)) {
            return collect();
        }

        return DB::table('audit_items as i')
            ->join('audit_micros as mi', 'mi.id', '=', 'i.micro_id')
            ->join('audit_macros as ma', 'ma.id', '=', 'mi.macro_id')
            ->whereIn('ma.audit_id', $auditIds)
            ->selectRaw("ma.audit_id as audit_id,
                COUNT(i.id) as total,
                SUM(CASE WHEN i.link_dokumen IS NOT NULL AND i.link_dokumen NOT IN ('', '[]') THEN 1 ELSE 0 END) as terisi,
                SUM(CASE WHEN i.skor > 0 OR (i.catatan IS NOT NULL AND i.catatan <> '') THEN 1 ELSE 0 END) as dinilai")
            ->groupBy('ma.audit_id')
            ->get()
            ->keyBy('audit_id');
    }

    private function pesanTanggal(): array
    {
        return [
            'deadline_auditi.after_or_equal' => 'Tenggat auditi tidak boleh sebelum tanggal mulai.',
            'deadline_auditor.after'         => 'Tenggat auditor harus setelah tenggat auditi (auditor mulai menilai sehari setelah tenggat auditi).',
            'link_surat_pemberitahuan.url'   => 'Link surat pemberitahuan harus berupa alamat yang valid, misalnya link Google Drive.',
            'link_surat_pemberitahuan.regex' => 'Link surat pemberitahuan harus diawali https://',
            'link_surat_pemberitahuan.max'   => 'Link surat pemberitahuan terlalu panjang.',
            'link_surat_tugas.url'           => 'Link surat tugas harus berupa alamat yang valid, misalnya link Google Drive.',
            'link_surat_tugas.regex'         => 'Link surat tugas harus diawali https://',
            'link_surat_tugas.max'           => 'Link surat tugas terlalu panjang.',
        ];
    }

    /** Kalimat ringkas tentang surat apa saja yang sudah terkirim. */
    private function pesanSurat(Audit $audit): string
    {
        $kirim = [];
        if ($audit->link_surat_pemberitahuan) $kirim[] = 'surat pemberitahuan ke auditi';
        if ($audit->link_surat_tugas)         $kirim[] = 'surat tugas ke auditor';

        return $kirim
            ? ' Terkirim: ' . implode(' dan ', $kirim) . '.'
            : ' Belum ada link surat yang dikirim.';
    }

    /**
     * Laporan pelaksanaan audit dari auditi (link Drive).
     * Bisa diisi/diganti sejak tanggal mulai audit, TANPA batas waktu (tidak ikut terkunci oleh tenggat).
     */
    public function simpanLaporan(Request $request, $id)
    {
        $audit = Audit::findOrFail($id);
        $user  = Auth::user();

        // Hanya auditi dari prodi audit ini
        if ($user->role !== 'auditi' || !$user->prodi_id || $user->prodi_id != $audit->prodi_id) {
            abort(403);
        }

        if (!$audit->tanggal_mulai || now()->toDateString() < $audit->tanggal_mulai->toDateString()) {
            return back()->with('error', 'Pelaporan baru dibuka mulai ' . ($audit->tanggal_mulai ? $audit->tanggal_mulai->format('d M Y') : '-') . '.');
        }

        $request->validate([
            'link_laporan' => ['required', 'url', 'max:2048', 'regex:/^https?:\/\//i'],
        ], [
            'link_laporan.required' => 'Link laporan wajib diisi.',
            'link_laporan.url'      => 'Link laporan harus berupa alamat yang valid, misalnya link Google Drive.',
            'link_laporan.regex'    => 'Link laporan harus diawali https://',
            'link_laporan.max'      => 'Link laporan terlalu panjang.',
        ]);

        $audit->link_laporan = $request->link_laporan;
        $audit->laporan_diunggah_pada = now();
        $audit->save();

        return redirect()
            ->to(route('audit.show', $audit->id_audit) . '#laporan')
            ->with('success', 'Laporan berhasil disimpan. Laporan ini dapat dilihat oleh admin.');
    }

    /**
     * Hapus hanya untuk audit yang belum ada isiannya sama sekali (mis. salah buat).
     * Audit yang sudah ada isian/penilaian tersimpan selamanya sebagai riwayat.
     */
    public function destroy($id)
    {
        $audit = Audit::findOrFail($id);

        if ($this->idAuditDenganIsian([$audit->id_audit])->isNotEmpty()) {
            return back()->with('error', 'Audit ini sudah ada isian atau penilaiannya, jadi disimpan sebagai riwayat dan tidak bisa dihapus.');
        }

        $audit->delete();

        return back()->with('success', 'Audit "' . $audit->nama_audit . '" berhasil dihapus.');
    }

    /** Id audit (dari daftar yang diberikan) yang sudah memiliki link dokumen, skor, atau catatan. */
    private function idAuditDenganIsian(array $auditIds)
    {
        if (empty($auditIds)) {
            return collect();
        }

        return DB::table('audit_items as i')
            ->join('audit_micros as mi', 'mi.id', '=', 'i.micro_id')
            ->join('audit_macros as ma', 'ma.id', '=', 'mi.macro_id')
            ->whereIn('ma.audit_id', $auditIds)
            ->where(function ($q) {
                $q->where(function ($w) {
                    $w->whereNotNull('i.link_dokumen')->whereNotIn('i.link_dokumen', ['', '[]']);
                })->orWhere('i.skor', '>', 0)
                  ->orWhere(function ($w) {
                    $w->whereNotNull('i.catatan')->where('i.catatan', '<>', '');
                });
            })
            ->distinct()
            ->pluck('ma.audit_id');
    }

    /** Kembali ke halaman jadwal pada tahun audit tersebut, supaya audit yang baru dibuat/diubah langsung terlihat. */
    private function kembaliKeJadwal(Audit $audit, string $pesan)
    {
        return redirect()
            ->route('audit.index', array_filter(['tahun' => $audit->tanggal_mulai?->year]))
            ->with('success', $pesan);
    }
}