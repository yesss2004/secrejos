@extends('layouts.app')

@section('title', 'Dashboard Monitoring')
@section('eyebrow', 'Beranda / Ringkasan')

@section('content')
    @php
        $focusAgenda = $agendaRows->first();
        $priorityTone = fn (string $priority) => match ($priority) {
            'tinggi' => 'rose',
            'sedang' => 'amber',
            default => 'slate',
        };
        $issueStatusTone = fn (string $status) => match ($status) {
            'selesai' => 'emerald',
            'ditangani' => 'sky',
            default => 'rose',
        };
        $issueStatusLabel = fn (string $status) => match ($status) {
            'selesai' => 'Selesai',
            'ditangani' => 'Ditangani',
            default => 'Terbuka',
        };
        $kpis = [
            [
                'label' => 'Total target',
                'value' => $summary['targets'],
                'suffix' => 'pekerjaan',
                'icon' => 'target',
                'tone' => 'sky',
                'badge' => 'Aktif',
                'badge_tone' => 'sky',
                'hint' => ($isSampled ? 7 : $completedTargets).' selesai · '.($isSampled ? 3 : $upcomingTargets).' jatuh tempo',
                'bars' => [42, 58, 50, 72, 66, 88, 78],
                'bar' => 'bg-sky-300/80',
            ],
            [
                'label' => 'Progres rata-rata',
                'value' => $summary['progress'],
                'suffix' => '%',
                'icon' => 'trend-up',
                'tone' => 'emerald',
                'badge' => '+6%',
                'badge_tone' => 'emerald',
                'hint' => 'Di atas target triwulan berjalan',
                'bars' => [38, 46, 52, 49, 64, 70, 82],
                'bar' => 'bg-emerald-300/80',
            ],
            [
                'label' => 'Kendala terbuka',
                'value' => $summary['issues'],
                'suffix' => 'laporan',
                'icon' => 'alert',
                'tone' => 'amber',
                'badge' => ($highPriorityIssues ?: ($isSampled ? 2 : 0)).' prioritas',
                'badge_tone' => 'amber',
                'hint' => 'Perlu tindak lanjut subbagian',
                'bars' => [28, 44, 38, 54, 46, 36, 42],
                'bar' => 'bg-amber-300/80',
            ],
            [
                'label' => 'Surat bulan ini',
                'value' => $summary['letters'],
                'suffix' => 'surat',
                'icon' => 'mail',
                'tone' => 'violet',
                'badge' => ($newLettersCount ?: ($isSampled ? 3 : 0)).' baru',
                'badge_tone' => 'violet',
                'hint' => ($incomingLetters ?: ($isSampled ? 8 : 0)).' surat masuk tercatat',
                'bars' => [34, 52, 44, 60, 58, 74, 68],
                'bar' => 'bg-violet-300/80',
            ],
        ];
        $assetMetrics = [
            ['label' => 'Kendaraan', 'value' => $vehicleCount ?: 26, 'icon' => 'map-pin', 'tone' => 'sky'],
            ['label' => 'Catatan aset', 'value' => $assetRecordCount ?: 48, 'icon' => 'database', 'tone' => 'amber'],
            ['label' => 'Dokumen anggaran', 'value' => $planCount ?: 9, 'icon' => 'document', 'tone' => 'violet'],
            ['label' => 'Pengguna aktif', 'value' => $activeUserCount ?: 12, 'icon' => 'users', 'tone' => 'emerald'],
        ];
        $agendaToneClasses = [
            'emerald' => 'bg-emerald-50 text-emerald-700',
            'sky' => 'bg-sky-50 text-sky-700',
            'amber' => 'bg-amber-50 text-amber-700',
        ];
    @endphp

    <div class="space-y-5 sm:space-y-6">
        <section class="dashboard-hero relative overflow-hidden rounded-[26px] px-5 py-6 text-white shadow-[0_24px_50px_-30px_rgba(4,20,33,0.9)] sm:px-7 sm:py-7">
            <div class="dashboard-hero-grid"></div>

            <div class="relative z-10 grid gap-6 xl:grid-cols-[minmax(0,1fr)_330px] xl:items-end">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-300/20 bg-emerald-400/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-200">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-70"></span>
                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-300"></span>
                            </span>
                            Ringkasan hari ini
                        </span>
                        <span class="text-[11px] font-medium text-slate-300">{{ $todayLabel }}</span>
                        @if($isSampled)
                            <span class="rounded-full border border-white/10 bg-white/[0.06] px-2 py-1 text-[9px] font-bold uppercase tracking-wider text-slate-300">Data contoh</span>
                        @endif
                    </div>

                    <h1 class="mt-4 text-[27px] font-extrabold leading-[1.08] tracking-[-0.045em] sm:text-[34px]">Dashboard Monitoring</h1>
                    <p class="mt-2 max-w-2xl text-[13px] leading-relaxed text-slate-300 sm:text-sm">
                        {{ $greeting }}, <span class="font-bold text-white">{{ $firstName }}</span>. Berikut ringkasan pekerjaan, kendala, dan agenda sekretariat yang perlu Anda perhatikan hari ini.
                    </p>

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-3.5 py-2.5 text-[12px] font-bold text-ink-900 shadow-sm transition hover:bg-emerald-50">
                            <x-icon name="chart" class="h-4 w-4 text-emerald-600" /> Lihat laporan
                        </a>
                        @if(auth()->user()->canManageData())
                            <a href="{{ route('letters.create') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/[0.07] px-3.5 py-2.5 text-[12px] font-bold text-white transition hover:bg-white/[0.12]">
                                <x-icon name="plus" class="h-4 w-4" /> Catat surat
                            </a>
                            <a href="{{ route('targets.create') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/[0.07] px-3.5 py-2.5 text-[12px] font-bold text-white transition hover:bg-white/[0.12]">
                                <x-icon name="calendar" class="h-4 w-4" /> Tambah target
                            </a>
                        @endif
                    </div>
                </div>

                <div class="rounded-2xl border border-white/15 bg-white/[0.07] p-4 backdrop-blur-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-emerald-200">Fokus hari ini</p>
                            <p class="mt-1.5 text-[13px] font-bold leading-snug text-white">{{ $focusAgenda['title'] }}</p>
                        </div>
                        <span class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl bg-white/10 text-white">
                            <span class="text-[15px] font-extrabold leading-none">{{ $focusAgenda['day'] }}</span>
                            <span class="mt-0.5 text-[9px] font-bold uppercase tracking-wider text-slate-300">{{ $focusAgenda['month'] }}</span>
                        </span>
                    </div>
                    <div class="mt-4 flex items-center justify-between border-t border-white/10 pt-3 text-[11px]">
                        <span class="flex items-center gap-1.5 text-slate-300"><x-icon name="clock" class="h-3.5 w-3.5" /> {{ $focusAgenda['time'] }} WIB</span>
                        <a href="{{ route('guide') }}" class="inline-flex items-center gap-1 font-bold text-emerald-200 transition hover:text-white">Lihat panduan <x-icon name="arrow-right" class="h-3 w-3" /></a>
                    </div>
                </div>
            </div>
        </section>

        <section aria-labelledby="ringkasan-title">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="ringkasan-title" class="text-[17px] font-extrabold tracking-tight text-ink-900 sm:text-lg">Ringkasan eksekutif</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500 sm:text-xs">Angka kunci sekretariat yang diperbarui secara otomatis.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-bold text-slate-500">
                    <x-icon name="refresh" class="h-3 w-3 text-emerald-500" /> {{ $period }}
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3 min-[440px]:grid-cols-2 xl:grid-cols-4">
                @foreach($kpis as $kpi)
                    <article class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.03),0_10px_28px_-24px_rgba(15,23,42,0.35)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_18px_40px_-26px_rgba(15,23,42,0.35)]">
                        <div class="flex items-start justify-between gap-2">
                            <span class="icon-tile tone-{{ $kpi['tone'] }} h-10 w-10 rounded-xl">
                                <x-icon :name="$kpi['icon']" class="h-[18px] w-[18px]" />
                            </span>
                            <span class="badge badge-{{ $kpi['badge_tone'] }} !px-2 !py-0.5 !text-[9px]">{{ $kpi['badge'] }}</span>
                        </div>

                        <p class="mt-4 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">{{ $kpi['label'] }}</p>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <p class="text-[30px] font-extrabold leading-none tracking-[-0.04em] text-ink-900">{{ $kpi['value'] }}</p>
                            <span class="text-[11px] font-semibold text-slate-400">{{ $kpi['suffix'] }}</span>
                        </div>
                        <p class="mt-2 line-clamp-1 text-[11px] text-slate-500">{{ $kpi['hint'] }}</p>

                        <div class="mt-3 flex h-6 items-end gap-1" aria-hidden="true">
                            @foreach($kpi['bars'] as $height)
                                <span class="flex-1 rounded-t-[3px] {{ $kpi['bar'] }} transition duration-500 group-hover:opacity-80" style="height: {{ $height }}%"></span>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <div class="grid gap-5 xl:grid-cols-12">
            <div class="space-y-5 xl:col-span-8">
                <section class="card overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
                        <div>
                            <h2 class="text-[15px] font-extrabold text-ink-900 sm:text-base">Tren kegiatan sekretariat</h2>
                            <p class="mt-0.5 text-[11px] text-slate-500">Aktivitas tercatat selama tujuh hari terakhir.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="hidden items-center gap-1.5 text-[10px] font-semibold text-slate-500 sm:inline-flex"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> Tercatat</span>
                            <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-bold text-slate-500">7 hari</span>
                        </div>
                    </div>

                    <div class="grid gap-6 p-4 sm:p-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(220px,0.9fr)]">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-end gap-x-5 gap-y-1">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">Total aktivitas</p>
                                    <p class="mt-1 text-[26px] font-extrabold leading-none tracking-tight text-ink-900">{{ $trendTotal }}</p>
                                </div>
                                <p class="mb-0.5 text-[11px] font-semibold text-emerald-600">+18% dari pekan lalu</p>
                            </div>

                            <div class="mt-5 flex h-[170px] items-end gap-2 sm:gap-3">
                                @foreach($weeklyTrend as $point)
                                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
                                        <span class="text-[10px] font-bold text-slate-500 opacity-0 transition group-hover:opacity-100">{{ $point['value'] }}</span>
                                        <div class="relative flex w-full max-w-[46px] flex-1 items-end overflow-hidden rounded-t-xl bg-slate-100" title="{{ $point['full_label'] }}: {{ $point['value'] }} aktivitas">
                                            <div class="w-full rounded-t-xl bg-gradient-to-t from-emerald-600 via-emerald-500 to-emerald-300 transition-all duration-700 group-hover:from-emerald-500 group-hover:to-emerald-200" style="height: {{ max(8, (int) round($point['value'] / $trendPeak * 100)) }}%"></div>
                                        </div>
                                        <span class="text-[10px] font-semibold capitalize text-slate-400">{{ $point['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-col justify-center rounded-2xl border border-slate-100 bg-slate-50/60 p-4">
                            <div class="flex items-center gap-4">
                                <div class="donut-ring flex h-[86px] w-[86px] shrink-0 items-center justify-center rounded-full" style="--value: {{ $summary['progress'] }}%">
                                    <div class="flex h-[62px] w-[62px] flex-col items-center justify-center rounded-full bg-white shadow-sm">
                                        <span class="text-lg font-extrabold leading-none text-ink-900">{{ $summary['progress'] }}%</span>
                                        <span class="mt-0.5 text-[8px] font-bold uppercase tracking-wider text-slate-400">progres</span>
                                    </div>
                                </div>
                                <div>
                                    <p class="text-[12px] font-extrabold text-ink-900">Kinerja keseluruhan</p>
                                    <p class="mt-1 text-[10px] leading-relaxed text-slate-500">Capaian target gabungan dari seluruh subbagian.</p>
                                </div>
                            </div>

                            <div class="mt-4 space-y-2.5">
                                @foreach($categoryProgress as $category)
                                    <div>
                                        <div class="mb-1 flex items-center justify-between gap-2">
                                            <span class="text-[10px] font-semibold text-slate-600">{{ $category['label'] }}</span>
                                            <span class="text-[10px] font-extrabold text-slate-700">{{ $category['progress'] }}%</span>
                                        </div>
                                        <div class="h-1.5 overflow-hidden rounded-full bg-slate-200/80">
                                            <div class="h-full rounded-full {{ $category['label'] === 'Perencanaan' ? 'bg-sky-500' : 'bg-emerald-500' }}" style="width: {{ $category['progress'] }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>

                <section class="card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
                        <div>
                            <h2 class="text-[15px] font-extrabold text-ink-900 sm:text-base">Progres pekerjaan</h2>
                            <p class="mt-0.5 text-[11px] text-slate-500">Realisasi target yang perlu diselesaikan.</p>
                        </div>
                        @if(auth()->user()->canManageData())
                            <a href="{{ route('targets.index') }}" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 transition hover:text-emerald-800">
                                Kelola target <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                            </a>
                        @endif
                    </div>

                    <div class="divide-y divide-slate-100">
                        @foreach($targetRows as $target)
                            <article class="px-4 py-4 transition hover:bg-slate-50/70 sm:px-5">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $target['progress'] >= 75 ? 'bg-emerald-50 text-emerald-600' : ($target['progress'] >= 50 ? 'bg-amber-50 text-amber-600' : 'bg-rose-50 text-rose-600') }}">
                                        <x-icon name="{{ $target['progress'] >= 75 ? 'check-circle' : ($target['progress'] >= 50 ? 'clock' : 'alert') }}" class="h-4 w-4" />
                                    </span>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="min-w-0 truncate text-[12.5px] font-extrabold text-slate-800 sm:text-[13px]">{{ $target['title'] }}</h3>
                                            <span class="badge badge-{{ $priorityTone($target['priority']) }} !px-2 !py-0.5 !text-[9px]">Prioritas {{ ucfirst($target['priority']) }}</span>
                                        </div>
                                        <p class="mt-1 line-clamp-1 text-[11px] text-slate-500">{{ $target['realization'] }}</p>
                                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px] font-semibold text-slate-400">
                                            <span class="inline-flex items-center gap-1"><x-icon name="calendar" class="h-3 w-3" /> {{ $target['due_date'] }}</span>
                                            <span class="inline-flex items-center gap-1"><x-icon name="activity" class="h-3 w-3" /> {{ ucfirst($target['status']) }}</span>
                                        </div>
                                    </div>

                                    <div class="flex w-full items-center gap-3 sm:w-[150px] sm:shrink-0 sm:justify-end">
                                        <div class="flex-1 sm:hidden">
                                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                                <div class="h-full rounded-full {{ $target['progress'] >= 75 ? 'bg-emerald-500' : ($target['progress'] >= 50 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $target['progress'] }}%"></div>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-[15px] font-extrabold leading-none text-ink-900">{{ $target['progress'] }}%</p>
                                            <p class="mt-1 hidden text-[9px] font-semibold uppercase tracking-wider text-slate-400 sm:block">realisasi</p>
                                        </div>
                                        <div class="hidden w-16 sm:block">
                                            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
                                                <div class="h-full rounded-full {{ $target['progress'] >= 75 ? 'bg-emerald-500' : ($target['progress'] >= 50 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ $target['progress'] }}%"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            </div>

            <div class="space-y-5 xl:col-span-4">
                @if(auth()->user()->canManageData() || auth()->user()->canReview())
                    <section class="card overflow-hidden">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-4">
                            <div>
                                <h2 class="text-[14px] font-extrabold text-ink-900">Kendala terbaru</h2>
                                <p class="mt-0.5 text-[10px] text-slate-500">Perlu perhatian subbagian.</p>
                            </div>
                            <span class="badge badge-rose">{{ $summary['issues'] }}</span>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach($issueRows->take(3) as $issue)
                                <a href="{{ route('issues.index') }}" class="block px-4 py-3.5 transition hover:bg-slate-50/70">
                                    <div class="flex items-start gap-2.5">
                                        <span class="mt-1 h-2 w-2 shrink-0 rounded-full {{ $issue['priority'] === 'tinggi' ? 'bg-rose-500' : ($issue['priority'] === 'sedang' ? 'bg-amber-500' : 'bg-slate-300') }}"></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="line-clamp-1 text-[11.5px] font-bold text-slate-800">{{ $issue['title'] }}</p>
                                                <span class="badge badge-{{ $issueStatusTone($issue['status']) }} shrink-0 !px-1.5 !py-0.5 !text-[8px]">{{ $issueStatusLabel($issue['status']) }}</span>
                                            </div>
                                            <p class="mt-1 line-clamp-2 text-[10px] leading-relaxed text-slate-500">{{ $issue['follow_up'] }}</p>
                                            @if($issue['author'])
                                                <p class="mt-1.5 text-[9px] font-semibold text-slate-400">{{ $issue['author'] }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>

                        <a href="{{ route('issues.index') }}" class="block border-t border-slate-100 bg-slate-50/60 px-4 py-2.5 text-center text-[10px] font-bold text-emerald-700 transition hover:bg-emerald-50">
                            Lihat semua kendala
                        </a>
                    </section>
                @endif

                @if(auth()->user()->canManageData())
                    <section class="card overflow-hidden">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-4">
                            <div>
                                <h2 class="text-[14px] font-extrabold text-ink-900">Persuratan terbaru</h2>
                                <p class="mt-0.5 text-[10px] text-slate-500">Arsip surat masuk dan keluar.</p>
                            </div>
                            <a href="{{ route('letters.index') }}" class="text-[10px] font-bold text-emerald-700 transition hover:text-emerald-800">Semua</a>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach($letterRows as $letter)
                                <a href="{{ route('letters.index') }}" class="flex items-start gap-2.5 px-4 py-3 transition hover:bg-slate-50/70">
                                    <span class="icon-tile tone-{{ $letter['type'] === 'Masuk' ? 'sky' : 'violet' }} h-8 w-8 rounded-lg">
                                        <x-icon name="{{ $letter['type'] === 'Masuk' ? 'inbox' : 'send' }}" class="h-3.5 w-3.5" />
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="line-clamp-1 text-[11.5px] font-bold text-slate-800">{{ $letter['title'] }}</p>
                                        <p class="mt-0.5 truncate text-[9.5px] font-medium text-slate-400">{{ $letter['reference'] }} &middot; {{ $letter['date'] }}</p>
                                    </div>
                                    <span class="badge badge-{{ $letter['status_tone'] }} shrink-0 !px-1.5 !py-0.5 !text-[8px]">{{ $letter['status'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                <section class="card overflow-hidden">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-4">
                        <div>
                            <h2 class="text-[14px] font-extrabold text-ink-900">Jadwal terdekat</h2>
                            <p class="mt-0.5 text-[10px] text-slate-500">Agenda tiga hari ke depan.</p>
                        </div>
                        <x-icon name="calendar" class="h-4 w-4 text-slate-400" />
                    </div>

                    <div class="space-y-1 p-2">
                        @foreach($agendaRows as $agenda)
                            <div class="flex items-center gap-3 rounded-xl px-2 py-2 transition hover:bg-slate-50">
                                <span class="flex h-10 w-10 shrink-0 flex-col items-center justify-center rounded-xl {{ $agendaToneClasses[$agenda['tone']] ?? 'bg-slate-50 text-slate-700' }}">
                                    <span class="text-[13px] font-extrabold leading-none">{{ $agenda['day'] }}</span>
                                    <span class="mt-0.5 text-[8px] font-bold uppercase tracking-wider">{{ $agenda['month'] }}</span>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-1 text-[11px] font-bold text-slate-800">{{ $agenda['title'] }}</p>
                                    <p class="mt-0.5 flex items-center gap-1 text-[9.5px] font-medium text-slate-400"><x-icon name="clock" class="h-2.5 w-2.5" /> {{ $agenda['time'] }} WIB</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            </div>
        </div>

        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
                <div>
                    <h2 class="text-[15px] font-extrabold text-ink-900 sm:text-base">Ringkasan aset &amp; administrasi</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">Pantau inventaris, catatan pemeliharaan, dan dokumen pendukung.</p>
                </div>
                <a href="{{ route('vehicles.index') }}" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-emerald-700 transition hover:text-emerald-800">
                    Buka daftar aset <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </div>

            <div class="grid gap-5 p-4 sm:p-5 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                    @foreach($assetMetrics as $metric)
                        <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <span class="icon-tile tone-{{ $metric['tone'] }} h-7 w-7 rounded-lg">
                                <x-icon :name="$metric['icon']" class="h-3.5 w-3.5" />
                            </span>
                            <p class="mt-2.5 text-[19px] font-extrabold leading-none text-ink-900">{{ $metric['value'] }}</p>
                            <p class="mt-1 text-[9px] font-bold uppercase tracking-wider text-slate-400">{{ $metric['label'] }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="min-w-0 rounded-xl border border-slate-100 bg-white">
                    <div class="flex items-center justify-between border-b border-slate-100 px-3.5 py-2.5">
                        <p class="text-[10px] font-bold uppercase tracking-[0.12em] text-slate-400">Aset terbaru</p>
                        <a href="{{ route('assets.loans') }}" class="text-[9.5px] font-bold text-emerald-700">Peminjaman</a>
                    </div>
                    <div class="divide-y divide-slate-50">
                        @foreach($assetRows as $asset)
                            <div class="flex items-center gap-2.5 px-3.5 py-2.5">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                                    <x-icon name="briefcase" class="h-3.5 w-3.5" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[10.5px] font-bold text-slate-700">{{ $asset['name'] }}</p>
                                    <p class="truncate text-[9px] text-slate-400">{{ $asset['detail'] }}</p>
                                </div>
                                <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[8.5px] font-bold text-slate-500">{{ $asset['meta'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
