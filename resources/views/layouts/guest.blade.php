<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="icon" type="image/png" href="{{ asset('logo-bpbd-kota.png') }}">
    <meta name="theme-color" content="#08111f">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') &middot; e-Secretariat</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-[#f4f6fa] antialiased">
    <div class="guest-login-shell">
        <aside class="guest-photo-panel" style="background-image: linear-gradient(180deg, rgba(8,28,49,.08) 0%, rgba(8,28,49,.18) 45%, rgba(8,28,49,.72) 100%), url('{{ asset('bpbd1.jpeg') }}')">
            <a href="{{ route('login') }}" class="relative z-10 m-5 flex items-center gap-3 sm:m-8 lg:m-10 xl:m-14">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl border border-white/30 bg-white/90 shadow-lg backdrop-blur-sm">
                    <x-brand-mark class="h-8 w-8" />
                </span>
                <div>
                    <p class="text-[18px] font-extrabold tracking-[-0.03em] text-white drop-shadow sm:text-[21px]">e-Secretariat</p>
                    <p class="text-[8px] font-bold uppercase tracking-[0.18em] text-white/80 sm:text-[9px] sm:tracking-[0.22em]">BPBD Kota Yogyakarta</p>
                </div>
            </a>

            <div class="relative z-10 mt-auto hidden p-10 text-white sm:block xl:p-14">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-emerald-200">Badan Penanggulangan Bencana Daerah</p>
                <h1 class="mt-3 max-w-xl text-[38px] font-extrabold leading-[1.12] tracking-[-0.035em] xl:text-[46px]">
                    Sistem Informasi Sekretariat
                </h1>
                <p class="mt-3 max-w-lg text-sm leading-relaxed text-white/85">
                    Pengelolaan laporan, aset, surat, dan perencanaan dalam satu dashboard terpadu.
                </p>
            </div>
        </aside>

        <main class="guest-form-panel">
            <div class="flex items-center justify-between px-4 py-5 sm:px-10 sm:py-6">
                <a href="{{ route('login') }}" class="flex items-center gap-2.5 lg:hidden">
                    <x-brand-mark class="h-9 w-9" />
                    <span class="text-[16px] font-extrabold tracking-tight text-ink-900">e-Secretariat</span>
                </a>
                <div class="ml-auto text-[12px] text-slate-500">
                    @hasSection('switch')
                        @yield('switch')
                    @endif
                </div>
            </div>

            <div class="flex flex-1 items-center justify-center px-4 pb-8 sm:px-10 sm:pb-10">
                <div class="w-full max-w-[420px] fade-up">
                    @if(session('error'))
                        <div class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-white p-4 shadow-sm">
                            <span class="icon-tile tone-rose h-8 w-8 shrink-0 rounded-lg"><x-icon name="alert" class="h-4 w-4" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-bold text-slate-800">Perhatian</p>
                                <p class="mt-0.5 text-xs leading-relaxed text-slate-500">{{ session('error') }}</p>
                            </div>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>

            <div class="px-4 pb-5 text-center text-[10px] text-slate-400 sm:px-10 sm:pb-6">
                <p>Dibangun untuk sekretariat yang lebih cepat, rapi, dan akuntabel.</p>
            </div>
        </main>
    </div>
</body>
</html>
