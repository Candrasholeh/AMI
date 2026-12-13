<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuditBackupController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\RekapProdiController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\PanduanController;

/*
|--------------------------------------------------------------------------
| Web Routes - SI-AMI UNIPDU
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard Khusus Role Admin
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [AuditController::class, 'adminDashboard'])->name('dashboard');
    });

    // Jadwal audit untuk Auditor & Auditi (admin dialihkan ke Kelola Audit)
    Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');

    // Rekapitulasi prodi untuk Auditi (admin & auditor dialihkan)
    Route::get('/rekap-prodi', [RekapProdiController::class, 'index'])->name('rekapprodi.index');

    // Akun saya (khusus Auditi): hanya nama yang bisa diubah
    Route::get('/akun', [AkunController::class, 'edit'])->name('akun.edit');
    Route::put('/akun', [AkunController::class, 'update'])->name('akun.update');

    // Panduan AMI: semua peran bisa mengunduh; hanya admin yang mengunggah/mengganti/menghapus
    Route::get('/panduan', [PanduanController::class, 'unduh'])->name('panduan.unduh');
    Route::middleware('role:admin')->prefix('panduan')->name('panduan.')->group(function () {
        Route::post('/', [PanduanController::class, 'simpan'])->name('simpan');
        Route::delete('/', [PanduanController::class, 'hapus'])->name('hapus');
    });

    // Modul Audit
    Route::prefix('audit')->name('audit.')->group(function () {
        Route::get('/', [AuditController::class, 'index'])->name('index');
        Route::get('/{id}', [AuditController::class, 'show'])->name('show');
        Route::put('/{id}', [AuditController::class, 'update'])->name('update');
        Route::put('/{id}/laporan', [AuditController::class, 'simpanLaporan'])->name('laporan');
        Route::patch('/{id}/change-status', [AuditController::class, 'changeStatus'])->name('changeStatus');
        Route::get('/{id}/export-word', [ExportController::class, 'word'])->name('exportWord');

        // Akses Operasi Audit Khusus Admin
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [AuditController::class, 'store'])->name('store');
            Route::post('/{id}/import-questions', [AuditController::class, 'importQuestions'])->name('importQuestions');
            Route::delete('/{id}', [AuditController::class, 'destroy'])->name('destroy');

            // Backup seluruh link dokumen audit ke ZIP
            Route::post('/{id}/backup-link', [AuditBackupController::class, 'buat'])->name('backup');
            Route::get('/backup/{file}', [AuditBackupController::class, 'unduh'])->name('backup.unduh');
        });
    });

    // Modul Rekapitulasi per Standar (Khusus Admin)
    Route::middleware('role:admin')->prefix('rekapitulasi')->name('rekap.')->group(function () {
        Route::get('/', [RekapController::class, 'index'])->name('index');
    });

    // Modul Fakultas & Program Studi (Khusus Admin)
    Route::middleware('role:admin')->prefix('unit')->name('unit.')->group(function () {
        Route::get('/', [UnitController::class, 'index'])->name('index');

        Route::post('/fakultas', [UnitController::class, 'storeFakultas'])->name('fakultas.store');
        Route::put('/fakultas/{id}', [UnitController::class, 'updateFakultas'])->name('fakultas.update');
        Route::delete('/fakultas/{id}', [UnitController::class, 'destroyFakultas'])->name('fakultas.destroy');

        Route::post('/fakultas/{fakultasId}/prodi', [UnitController::class, 'storeProdi'])->name('prodi.store');
        Route::put('/prodi/{id}', [UnitController::class, 'updateProdi'])->name('prodi.update');
        Route::delete('/prodi/{id}', [UnitController::class, 'destroyProdi'])->name('prodi.destroy');
    });

    // Modul Kelola Pengguna (Khusus Admin)
    Route::middleware('role:admin')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::delete('/{id}', [UserController::class, 'destroy'])->name('destroy');
    });

    // Modul Kelola Pertanyaan (Khusus Admin)
    Route::middleware('role:admin')->prefix('questions')->name('questions.')->group(function () {
        Route::get('/', [QuestionController::class, 'index'])->name('index');
        Route::post('/draft', [QuestionController::class, 'saveDraft'])->name('saveDraft');
        Route::post('/export', [QuestionController::class, 'exportJson'])->name('exportJson');
    });

});