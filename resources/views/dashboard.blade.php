@extends('layouts.app')

@section('title', 'Dashboard Monitoring')

@section('content')
    <div class="space-y-5 p-3 sm:p-5 lg:p-6">
        <section class="overflow-hidden rounded-[18px] bg-[#173a67] text-white shadow-[0_16px_34px_-24px_rgba(15,23,42,0.8)]">
            <div class="px-5 py-5 sm:px-7 sm:py-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" data-sidebar-toggle class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white lg:hidden" aria-label="Buka menu">
                            <x-icon name="menu" class="h-5 w-5" />
                        </button>
                        <span class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-white/10 bg-white/10 lg:flex">
                            <x-icon name="building" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[15px] font-extrabold leading-tight tracking-wide sm:text-[17px]">SEKRETARIAT</p>
                            <p class="mt-1 text-[9px] font-semibold uppercase tracking-[0.08em] text-slate-300 sm:text-[11px]">Monitoring &amp; Control Center</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <form action="{{ route('search') }}" method="GET" class="hidden sm:block">
                            <label for="dashboard-search" class="sr-only">Cari dashboard</label>
                            <div class="relative">
                                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-300" />
                                <input id="dashboard-search" name="q" type="search" placeholder="Cari"
                                       class="h-10 w-44 rounded-xl border border-white/15 bg-white/10 pl-9 pr-3 text-xs text-white placeholder:text-slate-300 outline-none focus:border-white/30 sm:w-52">
                            </div>
                        </form>
                        <span class="inline-flex h-10 items-center rounded-xl border border-emerald-300/20 bg-emerald-400/10 px-3 text-[11px] font-bold text-emerald-200">
                            TA {{ now()->year }}
                        </span>
                    </div>
                </div>

                <div class="mt-6">
                    <h1 class="text-[27px] font-extrabold leading-tight tracking-[-0.04em] sm:text-[34px]">Dashboard Monitoring</h1>
                    <p class="mt-1 text-sm text-slate-300">Pengendalian pelaksanaan {{ $totalTargets }} target pekerjaan</p>
                </div>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                    <span class="flex items-center gap-2 text-xs font-medium text-slate-200">
                        <x-icon name="calendar" class="h-4 w-4" />
                        Periode laporan
                    </span>
                    <span class="inline-flex h-10 items-center gap-3 rounded-xl border border-white/20 bg-white/[0.05] px-4 text-xs font-semibold text-white">
                        {{ $period }}
                        <x-icon name="chevron-down" class="h-3.5 w-3.5 text-slate-300" />
                    </span>
                </div>
            </div>
        </section>

        <section>
            <h2 class="mb-3 text-[16px] font-extrabold tracking-tight text-slate-900 sm:text-lg">Ringkasan eksekutif</h2>
            <div class="grid grid-cols-2 gap-2 sm:gap-3 xl:grid-cols-4">
                <article class="relative min-h-[122px] overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.35)] before:absolute before:left-0 before:right-0 before:top-0 before:h-1 before:bg-sky-500 sm:min-h-[130px] sm:p-4">
                    <div class="flex items-start justify-between gap-1">
                        <p class="text-[12px] leading-snug text-slate-600 sm:text-sm">Total target</p>
                        <x-icon name="layers" class="mt-0.5 h-4 w-4 shrink-0 text-sky-600" />
                    </div>
                    <p class="mt-3 text-[27px] font-extrabold leading-none tracking-tight text-slate-950 sm:text-3xl">{{ $totalTargets }}</p>
                    <p class="mt-3 text-[11px] text-slate-600 sm:text-xs">Target yang dicatat</p>
                </article>

                <article class="relative min-h-[122px] overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.35)] before:absolute before:left-0 before:right-0 before:top-0 before:h-1 before:bg-amber-500 sm:min-h-[130px] sm:p-4">
                    <div class="flex items-start justify-between gap-1">
                        <p class="text-[12px] leading-snug text-slate-600 sm:text-sm">Tenggat 7 hari</p>
                        <x-icon name="calendar" class="mt-0.5 h-4 w-4 shrink-0 text-blue-600" />
                    </div>
                    <p class="mt-3 text-[27px] font-extrabold leading-none tracking-tight text-slate-950 sm:text-3xl">{{ $upcomingTargets }}</p>
                    <span class="mt-3 inline-flex rounded-full bg-amber-50 px-2 py-1 text-[9px] font-semibold text-amber-700 sm:text-[10px]">
                        <x-icon name="alert" class="mr-1 h-3 w-3" /> Segera jatuh tempo
                    </span>
                </article>

                <article class="relative min-h-[122px] overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.35)] before:absolute before:left-0 before:right-0 before:top-0 before:h-1 before:bg-emerald-500 sm:min-h-[130px] sm:p-4">
                    <div class="flex items-start justify-between gap-1">
                        <p class="text-[12px] leading-snug text-slate-600 sm:text-sm">Realisasi / progres</p>
                        <x-icon name="trend-up" class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" />
                    </div>
                    <p class="mt-3 text-[27px] font-extrabold leading-none tracking-tight text-emerald-800 sm:text-3xl">{{ $averageProgress }}%</p>
                    <p class="mt-3 text-[11px] text-slate-600 sm:text-xs">Rata-rata progres target</p>
                </article>

                <article class="relative min-h-[122px] overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 shadow-[0_8px_24px_-18px_rgba(15,23,42,0.35)] before:absolute before:left-0 before:right-0 before:top-0 before:h-1 before:bg-violet-500 sm:min-h-[130px] sm:p-4">
                    <div class="flex items-start justify-between gap-1">
                        <p class="text-[12px] leading-snug text-slate-600 sm:text-sm">Dokumen laporan</p>
                        <x-icon name="folder" class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                    </div>
                    <p class="mt-3 text-[27px] font-extrabold leading-none tracking-tight text-slate-950 sm:text-3xl">{{ $reportCount }}</p>
                    <p class="mt-3 text-[11px] text-slate-600 sm:text-xs">{{ $attachmentCount }} lampiran administrasi</p>
                </article>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 sm:text-lg">Detail target dan progres</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500 sm:text-xs">Realisasi dan progres dari target yang Anda input.</p>
                </div>
                @if(auth()->user()->canManageData())
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('targets.create') }}" class="btn-primary btn-sm"><x-icon name="plus" class="h-3.5 w-3.5" /> Tambah Target</a>
                        <a href="{{ route('targets.index') }}" class="btn-secondary btn-sm">Lihat Target &amp; Jadwal</a>
                    </div>
                @endif
            </div>

            <div class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(260px,1fr)]">
                <div class="min-w-0">
                    <div class="space-y-3">
                        @foreach($categoryProgress as $category)
                            <div class="grid grid-cols-[90px_minmax(0,1fr)] items-center gap-3">
                                <p class="text-[12px] font-medium text-slate-700 sm:text-[13px]">{{ $category['label'] }}</p>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-200">
                                    <div class="h-full rounded-full {{ $category['label'] === 'Perencanaan' ? 'bg-sky-600' : 'bg-emerald-500' }}"
                                         style="width: {{ $category['progress'] }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if($targets->isNotEmpty())
                        <div class="mt-5 divide-y divide-slate-100 border-t border-slate-100">
                            @foreach($targets->take(4) as $target)
                                <article class="py-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="truncate text-[12px] font-bold text-slate-800 sm:text-[13px]">{{ $target->title }}</h3>
                                            <p class="mt-1 line-clamp-1 text-[11px] text-slate-500">{{ $target->realization ?: 'Belum ada realisasi.' }}</p>
                                        </div>
                                        <span class="text-[11px] font-bold text-slate-700">{{ $target->progress }}%</span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-5 border-t border-slate-100 py-5 text-center">
                            <p class="text-[12px] font-semibold text-slate-700">Belum ada target tercatat</p>
                            <p class="mt-1 text-[11px] text-slate-400">Target yang dicatat akan muncul pada bagian ini.</p>
                        </div>
                    @endif
                </div>

                <aside class="min-h-[220px] rounded-xl border border-slate-200 bg-slate-50/40 p-4">
                    <h3 class="text-[13px] font-extrabold text-slate-900">Aktivitas Terbaru / Kendala</h3>
                    @if($recentIssues->isNotEmpty())
                        <div class="mt-3 space-y-2">
                            @foreach($recentIssues as $issue)
                                <a href="{{ route('issues.index', ['record' => $issue->id]) }}" class="block rounded-lg border border-slate-200 bg-white p-3 transition hover:border-sky-200">
                                    <p class="text-[12px] font-bold text-slate-800">{{ $issue->title }}</p>
                                    <p class="mt-1 line-clamp-2 text-[10px] text-slate-500">{{ $issue->follow_up ?: 'Belum ada tindak lanjut.' }}</p>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="flex min-h-[170px] flex-col items-center justify-center text-center">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-sky-50 text-sky-400">
                                <x-icon name="document" class="h-6 w-6" />
                            </span>
                            <p class="mt-3 text-[12px] font-semibold text-slate-700">Belum ada kendala tercatat</p>
                            <p class="mt-1 text-[10px] text-slate-400">Kegiatan terbaru akan ditampilkan di sini.</p>
                        </div>
                    @endif
                </aside>
            </div>
        </section>
    </div>
@endsection
