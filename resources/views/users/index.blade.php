@extends('layouts.admin')

@section('title', 'Kelola Pengguna System')

@section('content')
@php
    // Kelompokkan pengguna per peran (admin, auditor, auditi masing-masing punya tempat sendiri)
    $semua = $users instanceof \Illuminate\Contracts\Pagination\Paginator ? collect($users->items()) : collect($users);
    $perPeran = $semua->groupBy('role');
    $jumlahAdmin = $jumlahAdmin ?? $semua->where('role', 'admin')->count();

    $peran = [
        'admin'   => ['label' => 'Admin',   'ikon' => 'shield-check',    'badge' => 'badge-admin',
                      'desc' => 'Mengelola pengguna, audit, pertanyaan, fakultas dan prodi, serta melihat rekapitulasi.'],
        'auditor' => ['label' => 'Auditor', 'ikon' => 'clipboard-check', 'badge' => 'badge-auditor',
                      'desc' => 'Memeriksa dokumen bukti dari auditi, memberi skor, dan menulis kesimpulan.'],
        'auditi'  => ['label' => 'Auditi',  'ikon' => 'pencil',          'badge' => 'badge-auditi',
                      'desc' => 'Mengisi borang dan melampirkan link dokumen bukti untuk prodinya.'],
    ];
@endphp

<div x-data="userFormEngine()" class="space-y-5">

    <!-- Judul -->
    <div>
        <h1 class="page-title">Kelola pengguna</h1>
        <p class="page-sub">Akun dibagi menurut perannya. Pilih salah satu tab, lalu tambah atau hapus akun di dalamnya.</p>
    </div>

    <!-- Pilih peran -->
    <div class="grid grid-cols-3 gap-2 sm:gap-3" role="tablist" aria-label="Pilih peran">
        @foreach($peran as $r => $p)
            <button type="button" role="tab" @click="setTab('{{ $r }}')" :aria-selected="(tab === '{{ $r }}').toString()"
                    :class="tab === '{{ $r }}' ? 'bg-brand-700 text-white border-brand-700 shadow' : 'bg-white text-slate-800 border-slate-200 hover:border-slate-400'"
                    class="rounded-2xl border p-3 sm:p-4 text-left transition">
                <span class="flex items-center gap-2">
                    <i data-lucide="{{ $p['ikon'] }}" class="w-4 h-4 sm:w-5 sm:h-5 flex-none"></i>
                    <span class="font-bold text-sm sm:text-base">{{ $p['label'] }}</span>
                </span>
                <span class="mt-1 block text-xs sm:text-sm" :class="tab === '{{ $r }}' ? 'text-brand-100' : 'text-slate-500'">
                    {{ ($perPeran[$r] ?? collect())->count() }} akun
                </span>
            </button>
        @endforeach
    </div>

    <!-- Isi tiap peran -->
    @foreach($peran as $r => $p)
        @php
            $daftar = ($perPeran[$r] ?? collect())->sortBy(fn ($u) => ($r === 'auditi' ? ($u->fakultas->nama_fakultas ?? '') . ' ' : '') . mb_strtolower($u->nama ?? $u->username))->values();
            $o = fn ($k) => old('role') === $r ? old($k) : '';
        @endphp

        <section x-show="tab === '{{ $r }}'" x-cloak class="space-y-4" aria-label="Pengguna {{ $p['label'] }}">

            <!-- Keterangan peran + tombol tambah -->
            <div class="card card-body flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="section-title">{{ $p['label'] }}</h2>
                    <p class="text-sm text-slate-600 max-w-xl">{{ $p['desc'] }}</p>
                </div>
                <button type="button" @click="showForm.{{ $r }} = !showForm.{{ $r }}" :aria-expanded="showForm.{{ $r }}.toString()" class="btn btn-primary sm:flex-none">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    <span x-text="showForm.{{ $r }} ? 'Tutup form' : 'Tambah {{ strtolower($p['label']) }}'"></span>
                </button>
            </div>

            <!-- Form tambah (khusus peran ini) -->
            <form x-show="showForm.{{ $r }}" x-cloak action="{{ route('users.store') }}" method="POST" class="card card-body space-y-4">
                @csrf
                <input type="hidden" name="role" value="{{ $r }}">
                <h3 class="font-bold text-slate-900">Tambah {{ strtolower($p['label']) }} baru</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label for="nama-{{ $r }}" class="label">Nama lengkap</label>
                        <input id="nama-{{ $r }}" type="text" name="nama" value="{{ $o('nama') }}" required placeholder="Contoh: Budi Santoso" class="input">
                    </div>
                    <div>
                        <label for="username-{{ $r }}" class="label">Username</label>
                        <input id="username-{{ $r }}" type="text" name="username" value="{{ $o('username') }}" required autocomplete="off" autocapitalize="none" placeholder="Untuk masuk ke aplikasi" class="input">
                    </div>
                    <div>
                        <label for="password-{{ $r }}" class="label">Password</label>
                        <input id="password-{{ $r }}" type="password" name="password" required autocomplete="new-password" placeholder="Buat password" class="input">
                    </div>

                    @if($r === 'auditi')
                        <div>
                            <label for="fakultas-auditi" class="label">Fakultas</label>
                            <select id="fakultas-auditi" name="fakultas_id" x-model="selectedFakultasId" @change="selectedProdiId = ''" required class="input">
                                <option value="">-- Pilih fakultas --</option>
                                <template x-for="fak in fakultasData" :key="fak.id">
                                    <option :value="fak.id" x-text="fak.nama_fakultas"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label for="prodi-auditi" class="label">Program studi</label>
                            <select id="prodi-auditi" name="prodi_id" x-model="selectedProdiId" :disabled="!selectedFakultasId" required class="input">
                                <option value="">-- Pilih prodi --</option>
                                <template x-for="prodi in filteredProdis" :key="prodi.id">
                                    <option :value="prodi.id" x-text="prodi.nama_prodi"></option>
                                </template>
                            </select>
                            <p class="hint" x-show="!selectedFakultasId">Pilih fakultas terlebih dahulu.</p>
                        </div>
                    @endif
                </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-1">
                    <button type="button" @click="showForm.{{ $r }} = false" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan {{ strtolower($p['label']) }}</button>
                </div>
            </form>

            <!-- Daftar akun peran ini -->
            <div class="card overflow-hidden">
                <div class="card-head">
                    <h3 class="section-title">Daftar {{ strtolower($p['label']) }}</h3>
                    <span class="text-sm text-slate-500">{{ $daftar->count() }} akun</span>
                </div>

                @if($r === 'admin')
                    <p class="hint px-4 pt-3">Akun admin bawaan boleh dihapus setelah ada admin lain. Menghapus admin perlu mengetik password Anda. Admin terakhir dan akun yang sedang Anda pakai tidak bisa dihapus.</p>
                @endif

                <div class="overflow-x-auto">
                    <table class="data-table table-stack">
                        <thead>
                            <tr>
                                <th>Pengguna</th>
                                @if($r === 'auditi')<th>Fakultas dan program studi</th>@endif
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($daftar as $user)
                                <tr>
                                    <td class="stack-full">
                                        <p class="font-bold text-slate-900">{{ $user->nama ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">{{ '@' . $user->username }}</p>
                                    </td>

                                    @if($r === 'auditi')
                                        <td data-label="Unit">
                                            <div>
                                                <p class="font-semibold text-slate-800">{{ $user->prodi->nama_prodi ?? '-' }}</p>
                                                <p class="text-xs text-slate-500">{{ $user->fakultas->nama_fakultas ?? '-' }}</p>
                                            </div>
                                        </td>
                                    @endif

                                    <td class="stack-actions">
                                        <div class="flex md:justify-end">
                                            @php
                                                // Gembok hanya untuk: akun yang sedang dipakai, atau admin terakhir
                                                $alasanKunci = $user->id === auth()->id()
                                                    ? 'Akun yang sedang dipakai'
                                                    : (($user->role === 'admin' && $jumlahAdmin <= 1) ? 'Admin terakhir (dilindungi)' : null);
                                            @endphp
                                            @if(!$alasanKunci)
                                                <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="flex flex-wrap items-center gap-2"
                                                      onsubmit="return confirm({{ Js::from('Hapus pengguna "'.$user->username.'"? Tindakan ini tidak bisa dibatalkan.') }})">
                                                    @csrf
                                                    @method('DELETE')
                                                    @if($user->role === 'admin')
                                                        <input type="password" name="konfirmasi_password" required autocomplete="current-password"
                                                               placeholder="Password Anda" aria-label="Konfirmasi dengan password Anda" class="input" style="max-width: 11rem;">
                                                    @endif
                                                    <button type="submit" class="btn btn-danger btn-sm">
                                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                        <span>Hapus</span>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400">
                                                    <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                                                    {{ $alasanKunci }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $r === 'auditi' ? 3 : 2 }}" class="stack-full">
                                        <div class="empty border-0 bg-transparent">
                                            <i data-lucide="{{ $p['ikon'] }}" class="w-9 h-9 mx-auto text-slate-300"></i>
                                            <p class="mt-2 font-semibold text-slate-700">Belum ada {{ strtolower($p['label']) }}.</p>
                                            <p class="text-sm">Klik tombol "Tambah {{ strtolower($p['label']) }}" di atas.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endforeach
</div>

<script>
    function userFormEngine() {
        const KEY = 'tab-pengguna';
        const valid = ['admin', 'auditor', 'auditi'];
        const oldRole = @json(old('role'));
        const stored = (() => { try { return sessionStorage.getItem(KEY); } catch (e) { return null; } })();
        const awal = valid.includes(oldRole) ? oldRole : (valid.includes(stored) ? stored : 'auditi');

        return {
            tab: awal,
            // Form tambah terbuka otomatis kalau tadi gagal disimpan (ada input lama)
            showForm: { admin: oldRole === 'admin', auditor: oldRole === 'auditor', auditi: oldRole === 'auditi' },

            selectedFakultasId: @json(old('fakultas_id') ?? ''),
            selectedProdiId: @json(old('prodi_id') ?? ''),
            fakultasData: @json($fakultas),

            setTab(t) {
                this.tab = t;
                try { sessionStorage.setItem(KEY, t); } catch (e) {}
            },

            get filteredProdis() {
                if (!this.selectedFakultasId) return [];
                const found = this.fakultasData.find(f => f.id == this.selectedFakultasId);
                return found ? found.prodis : [];
            }
        }
    }
</script>
@endsection