@extends('layouts.admin')

@section('title', 'Fakultas & Prodi - SI-AMI UNIPDU')

@section('content')
<div class="space-y-5">

    <!-- Judul -->
    <div>
        <h1 class="page-title">Fakultas dan program studi</h1>
        <p class="page-sub">Tambah, ubah, atau hapus daftar fakultas dan prodi. Daftar ini otomatis muncul di form pengguna dan form audit.</p>
    </div>

    <!-- Tambah fakultas -->
    <form action="{{ route('unit.fakultas.store') }}" method="POST" class="card card-body">
        @csrf
        <label for="nama_fakultas" class="label">Tambah fakultas baru</label>
        <div class="flex flex-col sm:flex-row gap-2">
            <input id="nama_fakultas" type="text" name="nama_fakultas" value="{{ old('nama_fakultas') }}" required maxlength="255"
                   placeholder="Contoh: Fakultas Teknik" class="input">
            <button type="submit" class="btn btn-primary sm:flex-none">
                <i data-lucide="plus" class="w-4 h-4"></i><span>Tambah fakultas</span>
            </button>
        </div>
    </form>

    <!-- Daftar fakultas -->
    <div class="space-y-3">
        @forelse($fakultas as $f)
            @php
                $terpakai = isset($fakultasDipakai[$f->id]) || $f->prodis->contains(fn ($p) => isset($prodiDipakai[$p->id]));
            @endphp

            <section x-data="{ open: {{ (string) session('buka') === (string) $f->id ? 'true' : 'false' }}, edit: false }" class="card overflow-hidden">

                <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:px-6">
                    <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="flex flex-1 min-w-0 items-center gap-3 text-left">
                        <i data-lucide="chevron-right" class="w-5 h-5 flex-none text-slate-400 transition" :class="open && 'rotate-90'"></i>
                        <span class="min-w-0">
                            <span class="block font-bold text-slate-900 break-words">{{ $f->nama_fakultas }}</span>
                            <span class="block text-xs text-slate-500">
                                {{ $f->prodis_count }} program studi
                                @if($terpakai)<span class="ml-1 inline-flex items-center gap-1"><i data-lucide="lock" class="w-3 h-3"></i> sedang dipakai</span>@endif
                            </span>
                        </span>
                    </button>

                    <div class="flex gap-2">
                        <button type="button" @click="edit = !edit; open = true" class="btn btn-secondary btn-sm">
                            <i data-lucide="edit-3" class="w-4 h-4"></i><span>Ubah nama</span>
                        </button>
                        <form action="{{ route('unit.fakultas.destroy', $f->id) }}" method="POST"
                              onsubmit="return confirm({{ Js::from('Hapus fakultas "'.$f->nama_fakultas.'" beserta '.$f->prodis_count.' program studinya?') }})">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm" @if($terpakai) disabled title="Tidak bisa dihapus: masih dipakai audit atau pengguna" @endif>
                                <i data-lucide="trash-2" class="w-4 h-4"></i><span>Hapus</span>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Ubah nama fakultas -->
                <form x-show="edit" x-cloak action="{{ route('unit.fakultas.update', $f->id) }}" method="POST" class="px-4 sm:px-6 pb-4 flex flex-col sm:flex-row gap-2">
                    @csrf
                    @method('PUT')
                    <input type="text" name="nama_fakultas" value="{{ $f->nama_fakultas }}" required maxlength="255" aria-label="Nama fakultas" class="input">
                    <div class="flex gap-2">
                        <button type="submit" class="btn btn-primary flex-1 sm:flex-none">Simpan</button>
                        <button type="button" @click="edit = false" class="btn btn-secondary flex-1 sm:flex-none">Batal</button>
                    </div>
                </form>

                <!-- Isi: daftar prodi -->
                <div x-show="open" x-cloak class="border-t border-slate-100 bg-slate-50/60 p-4 sm:px-6 space-y-3">
                    <ul class="space-y-2">
                        @forelse($f->prodis as $p)
                            @php $prodiTerpakai = isset($prodiDipakai[$p->id]); @endphp
                            <li x-data="{ ubah: false }" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5">
                                <div x-show="!ubah" class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="min-w-0 font-semibold text-slate-800 break-words">
                                        {{ $p->nama_prodi }}
                                        @if($prodiTerpakai)<i data-lucide="lock" class="inline w-3 h-3 text-slate-400" title="Sedang dipakai audit atau pengguna"></i>@endif
                                    </span>
                                    <span class="flex flex-none gap-1.5">
                                        <button type="button" @click="ubah = true" class="btn btn-secondary btn-sm">Ubah</button>
                                        <form action="{{ route('unit.prodi.destroy', $p->id) }}" method="POST"
                                              onsubmit="return confirm({{ Js::from('Hapus program studi "'.$p->nama_prodi.'"?') }})">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm" @if($prodiTerpakai) disabled title="Tidak bisa dihapus: masih dipakai audit atau pengguna" @endif>Hapus</button>
                                        </form>
                                    </span>
                                </div>

                                <form x-show="ubah" x-cloak action="{{ route('unit.prodi.update', $p->id) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="nama_prodi" value="{{ $p->nama_prodi }}" required maxlength="255" aria-label="Nama program studi" class="input">
                                    <div class="flex gap-2">
                                        <button type="submit" class="btn btn-primary flex-1 sm:flex-none">Simpan</button>
                                        <button type="button" @click="ubah = false" class="btn btn-secondary flex-1 sm:flex-none">Batal</button>
                                    </div>
                                </form>
                            </li>
                        @empty
                            <li class="px-1 py-2 text-sm italic text-slate-500">Belum ada program studi. Tambahkan di bawah.</li>
                        @endforelse
                    </ul>

                    <!-- Tambah prodi -->
                    <form action="{{ route('unit.prodi.store', $f->id) }}" method="POST" class="flex flex-col sm:flex-row gap-2 pt-1">
                        @csrf
                        <input type="text" name="nama_prodi" required maxlength="255" aria-label="Nama program studi baru"
                               placeholder="Tambah program studi, contoh: Teknik Informatika" class="input">
                        <button type="submit" class="btn btn-primary sm:flex-none">
                            <i data-lucide="plus" class="w-4 h-4"></i><span>Tambah prodi</span>
                        </button>
                    </form>
                </div>
            </section>
        @empty
            <div class="empty">
                <i data-lucide="building-2" class="w-10 h-10 mx-auto text-slate-300"></i>
                <p class="mt-2 font-semibold text-slate-700">Belum ada fakultas.</p>
                <p class="text-sm">Isi nama fakultas pada kotak di atas, lalu tambahkan program studinya.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection