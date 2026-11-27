<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Support\QuestionTemplate;

class QuestionController extends Controller
{
    private $draftFilePath = 'question_template_draft.json';

    /**
     * Menampilkan Halaman Building Pertanyaan
     */
    public function index()
    {
        // Ambil draf dari storage; draf lama (3 tingkat) otomatis dibungkus ke "Standar Pendidikan".
        // Jika belum ada draf, pakai kerangka awal 3 standar x 3 bab.
        $questions = [];
        if (Storage::exists($this->draftFilePath)) {
            $questions = QuestionTemplate::normalize(json_decode(Storage::get($this->draftFilePath), true));
        }
        if (empty($questions)) {
            $questions = QuestionTemplate::default();
        }

        return view('questions.index', compact('questions'));
    }

    /**
     * Menyimpan perubahan Draft Pertanyaan ke Server
     */
    public function saveDraft(Request $request)
    {
        $request->validate([
            'konten_json' => 'required|string',
        ]);

        $decoded = json_decode($request->konten_json, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return back()->with('error', 'Format JSON draf pertanyaan tidak valid.');
        }

        Storage::put($this->draftFilePath, json_encode($decoded, JSON_UNESCAPED_UNICODE));

        return back()->with('success', 'Draft pertanyaan berhasil disimpan!');
    }

    /**
     * Mengunduh Berkas Pertanyaan Final (Format JSON)
     */
    public function exportJson(Request $request)
    {
        $kontenData = $request->input('konten_json');

        if (!$kontenData && Storage::exists($this->draftFilePath)) {
            $kontenData = Storage::get($this->draftFilePath);
        }

        $decoded = QuestionTemplate::normalize(json_decode($kontenData, true) ?? []);
        $formattedJson = json_encode([
            'aplikasi'       => 'SI-AMI UNIPDU',
            'versi'          => '2.0',
            'tanggal_export' => date('Y-m-d H:i:s'),
            'pertanyaan'     => $decoded,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $fileName = 'Template_Pertanyaan_Audit_AMI_' . date('Ymd_His') . '.json';

        return response()->streamDownload(function () use ($formattedJson) {
            echo $formattedJson;
        }, $fileName, [
            'Content-Type' => 'application/json',
        ]);
    }
}