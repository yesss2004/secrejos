<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="icon" type="image/png" href="{{ asset('logo-bpbd-kota.png') }}">
    <meta name="theme-color" content="#061421">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="e-Secretariat — ruang kerja terpadu untuk monitoring, persuratan, arsip, laporan, perencanaan, dan pengelolaan aset sekretariat.">

    <title>@yield('title', 'Dashboard') &middot; e-Secretariat</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="page-bg min-h-full antialiased">
    @php
        $assetRouteActive = request()->routeIs('assets.*') || request()->routeIs('vehicles.*');
        $loanRouteActive = request()->routeIs('assets.loans');
        $conditionRouteActive = request()->routeIs('assets.condition');
        $maintenanceAcRouteActive = request()->routeIs('assets.index') && request()->route('section') === 'pemeliharaan-ac';
        $maintenancePumpRouteActive = request()->routeIs('assets.index') && request()->route('section') === 'pemeliharaan-pompa-air';
        $assetListRouteActive = request()->routeIs('vehicles.*')
            || (request()->routeIs('assets.index') && request()->route('section') === 'kendaraan');
    @endphp

    <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-ink-950/70 backdrop-blur-sm lg:hidden"></div>

    <aside id="sidebar" class="sidebar-shell sidebar-grid fixed inset-y-0 left-0 z-50 flex w-[288px] max-w-[calc(100vw_-_3.5rem)] -translate-x-full flex-col overflow-hidden transition-transform duration-300 ease-out lg:translate-x-0">
        <div class="relative flex items-center gap-3 px-5 pb-4 pt-5">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 flex-1 items-center gap-3">
                <span class="relative flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-white/[0.06] ring-1 ring-inset ring-white/10">
                    <x-brand-mark class="h-8 w-8" />
                    <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-[#0a1d31] bg-emerald-400"></span>
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-[16px] font-extrabold tracking-[-0.02em] text-white">e-Secretariat</span>
                    <span class="mt-0.5 block truncate text-[9px] font-bold uppercase tracking-[0.2em] text-emerald-300/80">Sekretariat Utama</span>
                </span>
            </a>
            <button type="button" data-sidebar-toggle class="rounded-xl p-2 text-slate-400 transition hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>

        <div class="mx-4 flex items-center gap-2 rounded-xl border border-white/[0.07] bg-white/[0.035] px-3 py-2.5">
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-400/10 text-emerald-300">
                <x-icon name="building" class="h-3.5 w-3.5" />
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">Ruang kerja</span>
                <span class="block truncate text-[12px] font-bold text-slate-100">Sekretariat Daerah</span>
            </span>
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 shadow-[0_0_0_3px_rgba(52,211,153,0.14)]"></span>
        </div>

        <nav class="hide-scrollbar relative mt-1 flex-1 overflow-y-auto px-3 pb-4">
            <p class="nav-label">Menu Utama</p>

            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <x-icon name="home" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate">Beranda</span>
                    <span class="nav-subtitle">Ringkasan &amp; Dashboard Utama</span>
                </span>
            </a>

            @if(auth()->user()->canManageData())
                <a href="{{ route('monitoring.index') }}" class="nav-link {{ request()->routeIs('monitoring.*') ? 'active' : '' }}" @if(request()->routeIs('monitoring.*')) aria-current="page" @endif>
                    <x-icon name="activity" />
                    <span>Monitoring</span>
                    <span class="nav-pill">Live</span>
                </a>
            @endif

            @if(auth()->user()->canManageData() || auth()->user()->canReview())
                <a href="{{ route('issues.index') }}" class="nav-link {{ request()->routeIs('issues.*') ? 'active' : '' }}" @if(request()->routeIs('issues.*')) aria-current="page" @endif>
                    <x-icon name="alert" />
                    <span>Kendala</span>
                    <span class="nav-badge {{ ($issueCount ?? 0) > 0 ? 'nav-badge-rose' : 'nav-badge-muted' }}">{{ $issueCount ?? 0 }}</span>
                </a>
            @endif

            @if(auth()->user()->canManageData())
                <a href="{{ route('targets.index') }}" class="nav-link {{ request()->routeIs('targets.*') ? 'active' : '' }}" @if(request()->routeIs('targets.*')) aria-current="page" @endif>
                    <x-icon name="calendar" />
                    <span>Target &amp; Jadwal</span>
                </a>
                <a href="{{ route('letters.index') }}" class="nav-link {{ request()->routeIs('letters.*') ? 'active' : '' }}" @if(request()->routeIs('letters.*')) aria-current="page" @endif>
                    <x-icon name="mail" />
                    <span>Persuratan &amp; Arsip</span>
                    @if(($newLettersCount ?? 0) > 0)
                        <span class="nav-dot" title="{{ $newLettersCount }} surat baru"></span>
                    @endif
                </a>
            @endif

            <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif>
                <x-icon name="chart" />
                <span>Laporan &amp; Rekapitulasi</span>
            </a>

            <a href="{{ route('plans.index') }}" class="nav-link {{ request()->routeIs('plans.*') ? 'active' : '' }}" @if(request()->routeIs('plans.*')) aria-current="page" @endif>
                <x-icon name="document" />
                <span>Perencanaan &amp; Anggaran</span>
            </a>

            <details class="group" @if($assetRouteActive) open @endif>
                <summary class="nav-link nav-parent list-none cursor-pointer {{ $assetRouteActive ? 'is-open' : '' }}">
                    <x-icon name="briefcase" />
                    <span class="flex-1">Aset</span>
                    <span class="nav-parent-hint">{{ $assetRouteActive ? 'terbuka' : '3 menu' }}</span>
                    <x-icon name="chevron-down" class="h-3.5 w-3.5 shrink-0 transition-transform duration-200 group-open:rotate-180" />
                </summary>
                <div class="nav-submenu">
                    <a href="{{ route('vehicles.index') }}" class="nav-sublink {{ $assetListRouteActive ? 'active' : '' }}" @if($assetListRouteActive) aria-current="page" @endif>
                        <span class="nav-submenu-dot"></span>
                        Daftar Aset
                    </a>
                    <a href="{{ route('assets.loans') }}" class="nav-sublink {{ $loanRouteActive ? 'active' : '' }}" @if($loanRouteActive) aria-current="page" @endif>
                        <span class="nav-submenu-dot"></span>
                        Peminjaman / Mutasi
                    </a>
                    <a href="{{ route('assets.condition') }}" class="nav-sublink {{ $conditionRouteActive ? 'active' : '' }}" @if($conditionRouteActive) aria-current="page" @endif>
                        <span class="nav-submenu-dot"></span>
                        Kondisi
                    </a>

                    <div class="mt-2 border-t border-white/[0.06] pt-2">
                        <p class="nav-subgroup-label">Pemeliharaan</p>
                        <a href="{{ route('assets.index', ['section' => 'pemeliharaan-ac']) }}" class="nav-sublink {{ $maintenanceAcRouteActive ? 'active' : '' }}" @if($maintenanceAcRouteActive) aria-current="page" @endif>
                            <span class="nav-submenu-dot"></span>
                            Pemeliharaan AC
                        </a>
                        <a href="{{ route('assets.index', ['section' => 'pemeliharaan-pompa-air']) }}" class="nav-sublink {{ $maintenancePumpRouteActive ? 'active' : '' }}" @if($maintenancePumpRouteActive) aria-current="page" @endif>
                            <span class="nav-submenu-dot"></span>
                            Pemeliharaan Pompa Air
                        </a>
                    </div>
                </div>
            </details>

            @if(auth()->user()->isAdmin() || auth()->user()->canManageData())
                <p class="nav-label">Administrasi</p>

                @if(auth()->user()->isAdmin())
                    <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>
                        <x-icon name="users" />
                        <span>Manajemen Pengguna</span>
                    </a>
                @endif

                @if(auth()->user()->canManageData())
                    <a href="{{ route('activities.index') }}" class="nav-link {{ request()->routeIs('activities.*') ? 'active' : '' }}" @if(request()->routeIs('activities.*')) aria-current="page" @endif>
                        <x-icon name="clock" />
                        <span>Log Aktivitas</span>
                    </a>
                @endif

                @if(auth()->user()->isAdmin())
                    <a href="{{ route('settings.index') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" @if(request()->routeIs('settings.*')) aria-current="page" @endif>
                        <x-icon name="settings" />
                        <span>Pengaturan / Master Data</span>
                    </a>
                @endif
            @endif
        </nav>

        <div class="relative border-t border-white/[0.07] px-3 pb-3 pt-2">
            <p class="nav-label !px-1 !pb-1.5 !pt-1 !text-[9px]">Bantuan &amp; Akun</p>

            <a href="{{ route('guide') }}" class="nav-link nav-link-compact {{ request()->routeIs('guide') ? 'active' : '' }}" @if(request()->routeIs('guide')) aria-current="page" @endif>
                <x-icon name="book" />
                <span>Panduan</span>
                <span class="ml-auto rounded-md border border-white/10 px-1.5 py-0.5 text-[9px] font-bold text-slate-400">?</span>
            </a>

            <a href="{{ route('profile.edit') }}" class="nav-link nav-link-compact {{ request()->routeIs('profile.*') ? 'active' : '' }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
                <x-icon name="user" />
                <span>Profil Saya</span>
            </a>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="nav-link nav-link-compact nav-link-danger w-full">
                    <x-icon name="logout" />
                    <span>Keluar</span>
                </button>
            </form>

            <div class="mt-2 flex items-center gap-2.5 rounded-xl border border-white/[0.06] bg-white/[0.035] px-2.5 py-2">
                <x-avatar :user="auth()->user()" size="sm" ring />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[11.5px] font-bold text-white">{{ auth()->user()->name }}</p>
                    <p class="truncate text-[10px] text-slate-400">{{ auth()->user()->role_label }}</p>
                </div>
                <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-400" title="Aktif"></span>
            </div>
        </div>
    </aside>

    <div class="lg:pl-[288px]">
        <header class="sticky top-0 z-30 border-b border-slate-200/70 bg-white/85 backdrop-blur-xl">
            <div class="mx-auto flex h-16 max-w-[1680px] items-center gap-2 px-3 sm:h-[72px] sm:gap-3 sm:px-6 lg:px-8">
                <button type="button" data-sidebar-toggle class="btn-ghost -ml-2 !p-2.5 lg:hidden" aria-label="Buka menu">
                    <x-icon name="menu" class="h-5 w-5" />
                </button>

                <div class="hidden min-w-0 xl:block">
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">@yield('eyebrow', 'Ruang Kerja')</p>
                    <p class="truncate text-[15px] font-extrabold tracking-tight text-ink-900">@yield('title', 'Dashboard')</p>
                </div>

                <form action="{{ route('search') }}" method="GET" class="mx-auto min-w-0 flex-1 sm:max-w-md xl:ml-8 xl:mr-0">
                    <label for="global-search" class="sr-only">Cari dashboard, laporan, aset, kendala, atau surat</label>
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input id="global-search" type="search" name="q" value="{{ request()->routeIs('search') ? request('q') : '' }}"
                               placeholder="Cari dashboard, laporan, aset, kendala, atau surat..."
                               class="input !rounded-xl !border-slate-200 !bg-slate-50/80 !py-2.5 !pl-10 !pr-10 !text-[13px] focus:!border-emerald-400 focus:!bg-white">
                        <kbd class="pointer-events-none absolute right-3 top-1/2 hidden -translate-y-1/2 rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-400 sm:block">/</kbd>
                    </div>
                </form>

                <div class="flex items-center gap-1.5">
                    @if(auth()->user()->canReview() || auth()->user()->canManageData())
                    <div class="relative">
                        <button type="button" data-dropdown-toggle="notification-menu" class="relative rounded-xl p-2.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800" aria-label="Notifikasi">
                            <x-icon name="bell" class="h-5 w-5" />
                            @if(($pendingCount ?? 0) > 0)
                                <span class="absolute right-1.5 top-1.5 flex h-2 w-2">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                                    <span class="relative inline-flex h-2 w-2 rounded-full bg-rose-500"></span>
                                </span>
                            @endif
                        </button>

                        <div id="notification-menu" data-dropdown class="absolute right-0 mt-2 hidden w-[340px] max-w-[calc(100vw_-_2rem)] origin-top-right overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_24px_60px_-24px_rgba(15,23,42,0.35)]">
                            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                                <div>
                                    <p class="text-sm font-extrabold text-ink-900">Notifikasi</p>
                                    <p class="text-[11px] text-slate-400">{{ $pendingCount ?? 0 }} laporan menunggu review</p>
                                </div>
                                <span class="badge badge-amber">{{ $pendingCount ?? 0 }} baru</span>
                            </div>
                            <div class="max-h-[320px] overflow-y-auto">
                                @forelse(($pendingPreview ?? collect()) as $pending)
                                    <a href="{{ route('reports.show', $pending) }}" class="flex gap-3 border-b border-slate-50 px-4 py-3 transition last:border-0 hover:bg-slate-50">
                                        <span class="icon-tile tone-amber h-9 w-9 rounded-lg">
                                            <x-icon name="clock" class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="line-clamp-1 text-xs font-bold text-slate-800">{{ $pending->title }}</p>
                                            <p class="mt-0.5 text-[11px] text-slate-400">{{ $pending->user?->name }} &middot; {{ $pending->created_at->diffForHumans() }}</p>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-4 py-8 text-center">
                                        <x-icon name="check-circle" class="mx-auto mb-2 h-7 w-7 text-emerald-400" />
                                        <p class="text-xs font-semibold text-slate-600">Tidak ada laporan tertunda</p>
                                        <p class="mt-0.5 text-[11px] text-slate-400">Semua laporan sudah ditinjau.</p>
                                    </div>
                                @endforelse
                            </div>
                            <a href="{{ route('reports.index', ['status' => 'pending']) }}" class="block border-t border-slate-100 bg-slate-50/60 px-4 py-2.5 text-center text-[11px] font-bold text-emerald-700 transition hover:bg-emerald-50">
                                Lihat semua laporan menunggu
                            </a>
                        </div>
                    </div>
                    @endif

                    @if(auth()->user()->canManageData())
                        <a href="{{ route('reports.create') }}" class="btn-primary btn-sm hidden !rounded-xl !px-3.5 sm:inline-flex">
                            <x-icon name="plus" class="h-3.5 w-3.5" /> <span class="hidden md:inline">Laporan</span>
                        </a>
                    @endif

                    <div class="relative">
                        <button type="button" data-dropdown-toggle="user-menu" class="flex items-center gap-2 rounded-xl p-1 pr-2 transition hover:bg-slate-100">
                            <x-avatar :user="auth()->user()" size="sm" />
                            <div class="hidden text-left sm:block">
                                <p class="max-w-[110px] truncate text-[12px] font-bold text-ink-900">{{ auth()->user()->name }}</p>
                                <p class="max-w-[110px] truncate text-[10px] text-slate-500">{{ auth()->user()->role_label }}</p>
                            </div>
                            <x-icon name="chevron-down" class="hidden h-3.5 w-3.5 text-slate-400 sm:block" />
                        </button>

                        <div id="user-menu" data-dropdown class="absolute right-0 mt-2 hidden w-60 origin-top-right overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_24px_60px_-24px_rgba(15,23,42,0.35)]">
                            <div class="border-b border-slate-100 px-4 py-3.5">
                                <p class="truncate text-sm font-extrabold text-ink-900">{{ auth()->user()->name }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ auth()->user()->email }}</p>
                            </div>
                            <div class="p-1.5">
                                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                    <x-icon name="user" class="h-4 w-4 text-slate-400" /> Profil Saya
                                </a>
                                <a href="{{ route('guide') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                    <x-icon name="book" class="h-4 w-4 text-slate-400" /> Panduan Penggunaan
                                </a>
                                @if(auth()->user()->canManageData())
                                    <a href="{{ route('activities.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                        <x-icon name="activity" class="h-4 w-4 text-slate-400" /> Riwayat Aktivitas
                                    </a>
                                @endif
                            </div>
                            <div class="border-t border-slate-100 p-1.5">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] font-semibold text-rose-600 transition hover:bg-rose-50">
                                        <x-icon name="logout" class="h-4 w-4" /> Keluar dari akun
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-[1680px] px-3 py-4 sm:px-6 sm:py-5 lg:px-8 lg:py-7">
            @yield('content')

            <footer class="mt-10 flex flex-col items-center justify-between gap-2 border-t border-slate-200/70 py-5 text-[11px] text-slate-400 sm:flex-row">
                <p>&copy; {{ now()->year }} <span class="font-semibold text-slate-500">e-Secretariat</span>. Sekretariat Utama.</p>
                <p class="flex items-center gap-1.5"><x-icon name="shield" class="h-3.5 w-3.5 text-emerald-500" /> Data tersimpan aman &middot; v1.0</p>
            </footer>
        </main>
    </div>

    <div class="pointer-events-none fixed right-3 top-[72px] z-[70] flex w-[calc(100%-1.5rem)] max-w-sm flex-col gap-2 sm:right-4 sm:top-[86px] sm:w-[calc(100%-2rem)]">
        @if(session('success'))
            <div data-toast class="toast pointer-events-auto flex items-start gap-3 rounded-xl border border-emerald-200 bg-white p-4 shadow-[0_18px_40px_-20px_rgba(15,23,42,0.3)]">
                <span class="icon-tile tone-emerald h-8 w-8 rounded-lg"><x-icon name="check-circle" class="h-4 w-4" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-800">Berhasil</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500">{{ session('success') }}</p>
                </div>
                <button type="button" onclick="this.closest('[data-toast]').remove()" class="rounded p-1 text-slate-400 hover:bg-slate-100">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
            </div>
        @endif

        @if(session('error'))
            <div data-toast class="toast pointer-events-auto flex items-start gap-3 rounded-xl border border-rose-200 bg-white p-4 shadow-[0_18px_40px_-20px_rgba(15,23,42,0.3)]">
                <span class="icon-tile tone-rose h-8 w-8 rounded-lg"><x-icon name="alert" class="h-4 w-4" /></span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold text-slate-800">Perhatian</p>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-500">{{ session('error') }}</p>
                </div>
                <button type="button" onclick="this.closest('[data-toast]').remove()" class="rounded p-1 text-slate-400 hover:bg-slate-100">
                    <x-icon name="x" class="h-3.5 w-3.5" />
                </button>
            </div>
        @endif
    </div>

    @stack('scripts')
</body>
</html>
