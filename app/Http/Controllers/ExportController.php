<?php

namespace App\Http\Controllers;

use App\Models\Audit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\SimpleType\Jc;

class ExportController extends Controller
{
    /**
     * Ekspor Dokumen Audit ke Format Microsoft Word (.docx)
     */
    public function word($id)
    {
        // 1. Ambil Data Audit beserta hirarki relasinya (3NF)
        $audit = Audit::with(['fakultas', 'prodi', 'auditor', 'standars.macros.micros.items'])->findOrFail($id);

        // Ambil data User Auditi berdasarkan Prodi Audit
        $auditiUser = User::where('role', 'auditi')
                          ->where('prodi_id', $audit->prodi_id)
                          ->first();

        $namaAuditi = $auditiUser->nama ?? $auditiUser->username ?? '........................';
        $namaAuditor = $audit->auditor->nama ?? $audit->auditor->username ?? '........................';

        // 2. Inisialisasi PHPWord & Style
        Settings::setOutputEscapingEnabled(true);

        $phpWord = new PhpWord();

        $phpWord->addTableStyle('AuditTable', [
            'borderSize'  => 6,
            'borderColor' => 'CCCCCC',
            'cellMargin'  => 80,
            'alignment'   => 'center'
        ]);

        $section = $phpWord->addSection([
            'marginTop'    => 1000,
            'marginBottom' => 1000,
            'marginLeft'   => 1000,
            'marginRight'  => 1000
        ]);

        // Helper untuk memproses teks berbaris banyak (enter dari textarea / multi-link)
        $addSmartText = function ($target, $text, $fontStyle = null, $paragraphStyle = null) {
            if (is_null($text) || trim((string)$text) === '') {
                $target->addText('-', $fontStyle, $paragraphStyle);
                return;
            }

            // Sanitasi karakter kontrol XML yang tidak valid
            $clean = (string)$text;
            if (!mb_check_encoding($clean, 'UTF-8')) {
                $clean = mb_convert_encoding($clean, 'UTF-8', 'UTF-8, ISO-8859-1');
            }
            $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean) ?? '';
            $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $clean));

            if (count($lines) === 1) {
                $target->addText($lines[0], $fontStyle, $paragraphStyle);
            } else {
                $textRun = $target->addTextRun($paragraphStyle);
                foreach ($lines as $index => $line) {
                    if ($index > 0) {
                        $textRun->addTextBreak();
                    }
                    $textRun->addText($line, $fontStyle);
                }
            }
        };

        // -------------------------------------------------------------
        // 3. HEADER DOKUMEN & METADATA
        // -------------------------------------------------------------
        // Kop: logo di kiri, judul di tengah (kolom kanan kosong agar judul tetap simetris di tengah halaman)
        $kop = $section->addTable();
        $kop->addRow();

        $cellLogo = $kop->addCell(1400, ['valign' => 'center']);
        $logoPath = public_path('images/logo-unipdu.png');
        if (is_file($logoPath) && ($ukuranLogo = @getimagesize($logoPath))) {
            $lebarLogo = 62;
            $cellLogo->addImage($logoPath, [
                'width'  => $lebarLogo,
                'height' => round($lebarLogo * $ukuranLogo[1] / $ukuranLogo[0]),
            ]);
        }

        $cellJudul = $kop->addCell(7100, ['valign' => 'center']);
        $cellJudul->addText(
            "LAPORAN REKAPITULASI AUDIT MUTU INTERNAL",
            ['size' => 12, 'bold' => true, 'name' => 'Arial'],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 40]
        );
        $cellJudul->addText(
            "UNIVERSITAS PESANTREN TINGGI DARUL ULUM (UNIPDU)",
            ['size' => 11, 'bold' => true, 'name' => 'Arial'],
            ['alignment' => Jc::CENTER, 'spaceAfter' => 0]
        );

        $kop->addCell(1400);

        $section->addTextBreak(1);

        $headerTable = $section->addTable();

        // Hari / Tanggal = tenggat penilaian auditor (bukan tanggal unduh), lengkap dengan nama hari
        $namaHari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $namaBulan = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                      7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $tglPenilaian = $audit->deadline_auditor;
        $tanggalLaporan = $tglPenilaian
            ? $namaHari[$tglPenilaian->dayOfWeek] . ', ' . $tglPenilaian->day . ' ' . $namaBulan[$tglPenilaian->month] . ' ' . $tglPenilaian->year
            : '........................';

        $metaData = [
            ["Hari / Tanggal", ": " . $tanggalLaporan],
            ["Program Studi", ": " . ($audit->prodi->nama_prodi ?? 'Universal')],
            ["Nama Ketua Prodi", ": " . $namaAuditi],
            ["Auditor Yang Bertugas", ": " . $namaAuditor],
        ];

        foreach ($metaData as $meta) {
            $headerTable->addRow();
            $addSmartText($headerTable->addCell(2400), $meta[0], ['bold' => true, 'size' => 9.5]);
            $addSmartText($headerTable->addCell(5000), $meta[1], ['size' => 9.5]);
        }

        $section->addTextBreak(1);

        // Petunjuk Skala Penilaian
        $section->addText(
            "Berikan penilaian pada setiap indikator dengan skala sebagai berikut:",
            ['italic' => true, 'size' => 8.5, 'color' => '555555']
        );
        foreach ([
            '0 = Tidak dilaksanakan dan tidak tersedia bukti',
            '1 = Belum terpenuhi / bukti tidak memadai',
            '2 = Terpenuhi sebagian / pelaksanaan belum sepenuhnya sesuai standar',
            '3 = Terpenuhi dan sesuai standar, tetapi bukti/dokumentasi belum lengkap',
            '4 = Terpenuhi, bukti lengkap, sesuai standar, dan dilaksanakan secara konsisten',
        ] as $skalaBaris) {
            $section->addText($skalaBaris, ['italic' => true, 'size' => 8.5, 'color' => '555555'], ['spaceAfter' => 0]);
        }
        $section->addTextBreak(1);

        // -------------------------------------------------------------
        // 4. PERULANGAN STANDAR (Tri Dharma) > BAB > SUB BAB > INDIKATOR
        // -------------------------------------------------------------
        foreach ($audit->standars as $sIdx => $standar) {

            if ($sIdx > 0) {
                $section->addPageBreak();
            }

            // Banner standar
            $section->addText(
                mb_strtoupper((string)$standar->title),
                ['bold' => true, 'size' => 12, 'color' => 'FFFFFF', 'name' => 'Arial'],
                ['alignment' => Jc::CENTER, 'shading' => ['fill' => '0D3329'], 'spaceBefore' => 100, 'spaceAfter' => 150]
            );

            $rataPerBab = [];

            foreach ($standar->macros as $macro) {

                $section->addText(
                    mb_strtoupper((string)$macro->title),
                    ['bold' => true, 'size' => 10.5, 'color' => '124638'],
                    ['spaceBefore' => 150, 'spaceAfter' => 100]
                );

                $table = $section->addTable('AuditTable');

                // Header Tabel
                $table->addRow();
                $table->addCell(600, ['bgColor' => 'F1F5F9'])->addText("No", ['bold' => true, 'size' => 9], ['alignment' => Jc::CENTER]);
                $table->addCell(3000, ['bgColor' => 'F1F5F9'])->addText("Indikator Evaluasi", ['bold' => true, 'size' => 9]);
                $table->addCell(2000, ['bgColor' => 'F1F5F9'])->addText("Dokumen Pendukung", ['bold' => true, 'size' => 9]);
                $table->addCell(2000, ['bgColor' => 'F1F5F9'])->addText("Bukti Link (Auditi)", ['bold' => true, 'size' => 9]);
                $table->addCell(800, ['bgColor' => 'F1F5F9'])->addText("Skor", ['bold' => true, 'size' => 9], ['alignment' => Jc::CENTER]);
                $table->addCell(2000, ['bgColor' => 'F1F5F9'])->addText("Catatan Auditor", ['bold' => true, 'size' => 9]);

                $totalSkorMacro = 0;
                $totalItemMacro = 0;

                // Sub bab
                foreach ($macro->micros as $micro) {

                    $table->addRow();
                    $cellMicro = $table->addCell(10400, ['gridSpan' => 6, 'bgColor' => 'D8ECE3']);
                    $addSmartText($cellMicro, $micro->title, ['bold' => true, 'size' => 9.5, 'color' => '124638']);

                    // Indikator
                    foreach ($micro->items as $itIdx => $item) {
                        $table->addRow();
                        $table->addCell(600)->addText(($itIdx + 1) . ".", ['size' => 8.5], ['alignment' => Jc::CENTER]);

                        $addSmartText($table->addCell(3000), $item->indikator, ['size' => 8.5]);
                        $addSmartText($table->addCell(2000), $item->dokumen_pendukung, ['size' => 8.5]);

                        // Format Tampilan Multi-Link Auditi
                        $parsedLinks = [];
                        if (!empty($item->link_dokumen)) {
                            $decoded = json_decode($item->link_dokumen, true);
                            if (is_array($decoded)) {
                                $parsedLinks = array_values(array_filter($decoded));
                            } else {
                                $parsedLinks = [$item->link_dokumen];
                            }
                        }

                        if (!empty($parsedLinks)) {
                            if (count($parsedLinks) === 1) {
                                $linkDisplay = $parsedLinks[0];
                            } else {
                                $formattedList = [];
                                foreach ($parsedLinks as $lIdx => $lUrl) {
                                    $formattedList[] = ($lIdx + 1) . ". " . $lUrl;
                                }
                                $linkDisplay = implode("\n", $formattedList);
                            }
                        } else {
                            $linkDisplay = 'Belum diunggah';
                        }

                        $addSmartText($table->addCell(2000), $linkDisplay, ['size' => 8.5, 'color' => '2563EB']);

                        $table->addCell(800)->addText((string)($item->skor ?? 0), ['bold' => true, 'size' => 8.5], ['alignment' => Jc::CENTER]);

                        $addSmartText($table->addCell(2000), $item->catatan, ['size' => 8.5]);

                        $totalSkorMacro += ($item->skor ?? 0);
                        $totalItemMacro++;
                    }
                }

                // Rata-rata skor bab
                $rataRata = $totalItemMacro > 0 ? number_format($totalSkorMacro / $totalItemMacro, 2) : '0.00';
                if ($totalItemMacro > 0) {
                    $rataPerBab[] = $totalSkorMacro / $totalItemMacro;
                }

                $table->addRow();
                $cellAvg = $table->addCell(10400, ['gridSpan' => 6, 'bgColor' => 'FBF0D5']);
                $addSmartText(
                    $cellAvg,
                    "RATA-RATA SKOR " . mb_strtoupper((string)$macro->title) . " : " . $rataRata . " / 4.00",
                    ['bold' => true, 'size' => 9, 'color' => '855E12']
                );

                $section->addTextBreak(1);
            }

            // Nilai standar = rata-rata dari nilai bab di dalamnya
            $nilaiStandar = count($rataPerBab) > 0 ? number_format(array_sum($rataPerBab) / count($rataPerBab), 2) : '0.00';
            $section->addText(
                "NILAI " . mb_strtoupper((string)$standar->title) . " (rata-rata dari bab) : " . $nilaiStandar . " / 4.00",
                ['bold' => true, 'size' => 10, 'color' => '0D3329'],
                ['shading' => ['fill' => 'D8ECE3'], 'spaceBefore' => 60, 'spaceAfter' => 100]
            );

            // Kesimpulan auditor untuk standar ini
            $section->addText(
                "Kesimpulan Auditor - " . $standar->title . " :",
                ['bold' => true, 'size' => 9.5, 'color' => '0D3329'],
                ['spaceBefore' => 60, 'spaceAfter' => 40]
            );
            $addSmartText($section, $standar->catatan, ['size' => 9]);
        }

        // -------------------------------------------------------------
        // 8. FOOTER TANDA TANGAN
        // -------------------------------------------------------------
        $section->addTextBreak(1);
        $sigTable = $section->addTable();
        $sigTable->addRow();
        
        $cellAuditee = $sigTable->addCell(5200);
        $cellAuditee->addText("Auditi,", ['size' => 9.5], ['alignment' => Jc::CENTER]);
        $cellAuditee->addTextBreak(3);
        $addSmartText($cellAuditee, "( " . $namaAuditi . " )", ['bold' => true, 'size' => 9.5], ['alignment' => Jc::CENTER]);

        $cellAuditor = $sigTable->addCell(5200);
        $cellAuditor->addText("Auditor,", ['size' => 9.5], ['alignment' => Jc::CENTER]);
        $cellAuditor->addTextBreak(3);
        $addSmartText($cellAuditor, "( " . $namaAuditor . " )", ['bold' => true, 'size' => 9.5], ['alignment' => Jc::CENTER]);

        // -------------------------------------------------------------
        // 9. STREAM DOWNLOAD LANGSUNG KE BROWSER
        // -------------------------------------------------------------
        $fileName = 'Dokumen_Audit_' . Str::slug($audit->nama_audit) . '.docx';

        $tmpFile = tempnam(sys_get_temp_dir(), 'audit_');
        IOFactory::createWriter($phpWord, 'Word2007')->save($tmpFile);

        // Validasi XML OpenXML
        $head = file_get_contents($tmpFile, false, null, 0, 2);
        if ($head !== 'PK') {
            \Log::error('Export DOCX: file bukan ZIP', ['size' => filesize($tmpFile), 'head' => bin2hex((string)$head)]);
            abort(500, 'File .docx gagal dibuat (bukan ZIP). Cek storage/logs/laravel.log');
        }
        $zip = new \ZipArchive();
        if ($zip->open($tmpFile) !== true) {
            \Log::error('Export DOCX: ZipArchive gagal membuka file hasil');
            abort(500, 'ZIP hasil export rusak. Cek storage/logs/laravel.log');
        }
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        libxml_use_internal_errors(true);
        if ($xml === false || simplexml_load_string($xml) === false) {
            $errs = array_map(fn ($e) => "baris {$e->line} kolom {$e->column}: " . trim($e->message), libxml_get_errors());
            \Log::error('Export DOCX: document.xml tidak valid', ['errors' => array_slice($errs, 0, 5)]);
            abort(500, 'document.xml tidak valid. Cek storage/logs/laravel.log');
        }
        libxml_clear_errors();

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        return response()->download($tmpFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }
}