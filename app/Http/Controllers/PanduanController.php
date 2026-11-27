<?php

namespace App\Http\Controllers;

use App\Support\PanduanAmi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PanduanController extends Controller
{
    /** Unduh langsung (semua peran yang sudah login). */
    public function unduh()
    {
        $info = PanduanAmi::info();

        if (!$info) {
            return redirect()->route('audit.index')->with('error', 'Panduan AMI belum tersedia.');
        }

        return Storage::download(PanduanAmi::FOLDER . '/' . $info['berkas'], $info['nama']);
    }

    /** Unggah atau ganti file (admin). Hanya satu file; yang baru menggantikan yang lama. */
    public function simpan(Request $request)
    {
        $request->validate([
            'berkas' => ['required', 'file', 'max:20480', 'extensions:pdf,doc,docx,xls,xlsx,ppt,pptx'],
        ], [
            'berkas.required'   => 'Pilih file panduan terlebih dahulu.',
            'berkas.file'       => 'File gagal diunggah. Ukurannya mungkin melebihi batas server.',
            'berkas.uploaded'   => 'File gagal diunggah. Ukurannya mungkin melebihi batas server (maksimal 20 MB).',
            'berkas.max'        => 'Ukuran file terlalu besar (maksimal 20 MB).',
            'berkas.extensions' => 'Format file harus PDF, Word, Excel, atau PowerPoint.',
        ]);

        PanduanAmi::simpan($request->file('berkas'));

        return back()->with('success', 'Panduan AMI berhasil diunggah. Auditor dan auditi bisa mengunduhnya dari Beranda.');
    }

    /** Hapus file panduan (admin). */
    public function hapus()
    {
        PanduanAmi::hapus();

        return back()->with('success', 'File panduan dihapus.');
    }
}