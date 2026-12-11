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
    <div class="flex min-h-screen">
        <aside class="relative hidden w-[54%] flex-col overflow-hidden bg-cover bg-center lg:flex" style="background-image: linear-gradient(180deg, rgba(8,28,49,.08) 0%, rgba(8,28,49,.18) 45%, rgba(8,28,49,.72) 100%), url('{{ asset('bpbd1.jpeg') }}')">
            <a href="{{ route('login') }}" class="relative z-10 m-10 flex items-center gap-3 xl:m-14">
                <span class="flex h-12 w-12 items-center justify-center rounded-2xl border border-white/30 bg-white/90 shadow-lg backdrop-blur-sm">
                    <x-brand-mark class="h-8 w-8" />
                </span>
                <div>
                    <p class="text-[21px] font-extrabold tracking-[-0.03em] text-white drop-shadow">e-Secretariat</p>
                    <p class="text-[9px] font-bold uppercase tracking-[0.22em] text-white/80">BPBD Kota Yogyakarta</p>
                </div>
            </a>

            <div class="relative z-10 mt-auto p-10 text-white xl:p-14">
                <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-emerald-200">Badan Penanggulangan Bencana Daerah</p>
                <h1 class="mt-3 max-w-xl text-[38px] font-extrabold leading-[1.12] tracking-[-0.035em] xl:text-[46px]">
                    Sistem Informasi Sekretariat
                </h1>
                <p class="mt-3 max-w-lg text-sm leading-relaxed text-white/85">
                    Pengelolaan laporan, aset, surat, dan perencanaan dalam satu dashboard terpadu.
                </p>
            </div>
        </aside>

        <main class="flex w-full flex-1 flex-col lg:w-[46%]">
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
