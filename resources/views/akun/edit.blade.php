@extends('layouts.app')

@section('title', 'Akun Saya - SI-AMI UNIPDU')

@section('content')
<div class="space-y-5 max-w-2xl">

    <div>
        <h1 class="page-title">Akun saya</h1>
        <p class="page-sub">Anda bisa mengganti nama saat ketua prodi berganti. Akun yang sama tetap dipakai.</p>
    </div>

    <!-- Ubah nama -->
    <form action="{{ route('akun.update') }}" method="POST" class="card card-body space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label for="nama" class="label">Nama ketua prodi</label>
            <input id="nama" type="text" name="nama" value="{{ old('nama', $user->nama) }}" required maxlength="255"
                   autocomplete="name" placeholder="Ketik nama lengkap beserta gelar" class="input">
            <p class="hint">Nama ini tampil sebagai <strong>Nama Ketua Prodi</strong> pada dokumen laporan (Word) dan di pojok layar.</p>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary w-full sm:w-auto">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span>Simpan nama</span>
            </button>
        </div>
    </form>

    <!-- Data yang tidak bisa diubah sendiri -->
    <section class="card card-body" aria-labelledby="data-akun">
        <h2 id="data-akun" class="section-title inline-flex items-center gap-2">
            <i data-lucide="lock" class="w-4 h-4 text-slate-400"></i> Diatur oleh admin
        </h2>
        <dl class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-x-6 gap-y-3 text-sm">
            <div>
                <dt class="text-xs text-slate-500">Username</dt>
                <dd class="font-semibold text-slate-800 break-words">{{ $user->username }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Program studi</dt>
                <dd class="font-semibold text-slate-800 break-words">{{ $user->prodi->nama_prodi ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-slate-500">Fakultas</dt>
                <dd class="font-semibold text-slate-800 break-words">{{ $user->fakultas->nama_fakultas ?? '-' }}</dd>
            </div>
        </dl>
    </section>
</div>
@endsection