<!DOCTYPE html>
<html lang="id">
<head>
    @include('layouts.partials.head')
    <title>Masuk - SI-AMI UNIPDU</title>
</head>
<body class="min-h-screen bg-canvas">

<main class="min-h-screen grid place-items-center px-5 py-10">
    <div class="w-full max-w-sm">

        <!-- Logo & nama aplikasi -->
        <div class="text-center">
            <img src="{{ asset('images/logo-unipdu.png') }}" alt="Logo Universitas Pesantren Tinggi Darul Ulum" class="mx-auto w-24 h-24 object-contain">
            <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-slate-900">SI-AMI UNIPDU</h1>
            <p class="mt-1 text-sm text-slate-600">Sistem Informasi Audit Mutu Internal</p>
        </div>

        <!-- Kartu form -->
        <div class="card mt-8 p-6 sm:p-7">

            @if(session('error'))
                <div class="alert mb-5 bg-rose-50 border-rose-200 text-rose-800" role="alert">
                    <i data-lucide="alert-circle" class="w-5 h-5 flex-none"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info mb-5" role="status">
                    <i data-lucide="info" class="w-5 h-5 flex-none"></i>
                    <span>{{ session('info') }}</span>
                </div>
            @endif

            @if($errors->any() && !session('error'))
                <div class="alert mb-5 bg-rose-50 border-rose-200 text-rose-800" role="alert">
                    <i data-lucide="alert-circle" class="w-5 h-5 flex-none"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="space-y-5" x-data="{ show: false }">
                @csrf
                <div>
                    <label for="username" class="label">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus
                           autocomplete="username" autocapitalize="none" placeholder="Ketik username" class="input">
                </div>

                <div>
                    <label for="password" class="label">Password</label>
                    <div class="relative">
                        <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required
                               autocomplete="current-password" placeholder="Ketik password" class="input pr-28">
                        <button type="button" @click="show = !show"
                                class="absolute right-1.5 top-1/2 -translate-y-1/2 min-h-[38px] px-3 rounded-lg text-xs font-bold text-brand-700 hover:bg-brand-50"
                                :aria-pressed="show.toString()">
                            <span x-text="show ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</span>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-full min-h-[50px] text-base">Masuk</button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-slate-500">Lupa password? Hubungi admin SI-AMI.</p>
    </div>
</main>

@include('layouts.partials.foot')
</body>
</html>