@extends('layouts.app')

@section('title', 'Kondisi Aset')
@section('eyebrow', 'Aset / Kondisi')

@section('content')
    <x-page-header
        eyebrow="Pengelolaan Aset"
        title="Kondisi Aset"
        subtitle="Pantau kelayakan pakai, riwayat pemeliharaan, dan aset yang membutuhkan perbaikan."
    >
        <a href="{{ route('vehicles.index') }}" class="btn-secondary">
            <x-icon name="briefcase" class="h-4 w-4" /> Daftar aset
        </a>
        <a href="{{ route('assets.index', ['section' => 'pemeliharaan-ac']) }}" class="btn-primary">
            <x-icon name="settings" class="h-4 w-4" /> Catatan pemeliharaan
        </a>
    </x-page-header>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @php
            $barClasses = [
                'emerald' => 'bg-emerald-500',
                'amber' => 'bg-amber-500',
                'rose' => 'bg-rose-500',
                'sky' => 'bg-sky-500',
            ];
        @endphp
        @foreach([
            ['label' => 'Kondisi baik', 'value' => '38', 'icon' => 'check-circle', 'tone' => 'emerald', 'bar' => 76],
            ['label' => 'Perlu perbaikan', 'value' => '7', 'icon' => 'alert', 'tone' => 'amber', 'bar' => 24],
            ['label' => 'Rusak berat', 'value' => '3', 'icon' => 'x-circle', 'tone' => 'rose', 'bar' => 12],
            ['label' => 'Dalam pemeliharaan', 'value' => '5', 'icon' => 'settings', 'tone' => 'sky', 'bar' => 18],
        ] as $stat)
            <article class="card p-4">
                <div class="flex items-start justify-between">
                    <span class="icon-tile tone-{{ $stat['tone'] }} h-10 w-10 rounded-lg"><x-icon :name="$stat['icon']" class="h-[18px] w-[18px]" /></span>
                    <span class="text-2xl font-extrabold leading-none text-ink-900">{{ $stat['value'] }}</span>
                </div>
                <p class="mt-3 text-[9px] font-bold uppercase tracking-[0.12em] text-slate-400">{{ $stat['label'] }}</p>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full {{ $barClasses[$stat['tone']] ?? 'bg-slate-500' }}" style="width: {{ $stat['bar'] }}%"></div>
                </div>
            </article>
        @endforeach
    </div>

    <section class="card mt-5 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="text-[15px] font-extrabold text-ink-900 sm:text-base">Daftar kondisi aset</h2>
                <p class="mt-0.5 text-[11px] text-slate-500">Ringkasan aset yang memerlukan perhatian atau pemeliharaan.</p>
            </div>
            <span class="badge badge-slate">Contoh data</span>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach([
                ['nama' => 'AC Split 2 PK', 'kode' => 'AST-AC-011', 'lokasi' => 'Ruang Sekretariat', 'kondisi' => 'Perlu perbaikan', 'tone' => 'amber', 'catatan' => 'Freon rendah dan suara kompresor meningkat.', 'tanggal' => '10 Des 2026'],
                ['nama' => 'Pompa Air 1,5 HP', 'kode' => 'AST-PA-003', 'lokasi' => 'Pos 1', 'kondisi' => 'Dalam pemeliharaan', 'tone' => 'sky', 'catatan' => 'Penggantian seal dan pembersihan filter.', 'tanggal' => '09 Des 2026'],
                ['nama' => 'Laptop Lenovo ThinkPad', 'kode' => 'AST-024', 'lokasi' => 'Ruang Pendamping', 'kondisi' => 'Baik', 'tone' => 'emerald', 'catatan' => 'Pemeriksaan rutin selesai, baterai normal.', 'tanggal' => '07 Des 2026'],
                ['nama' => 'Printer HP LaserJet Pro', 'kode' => 'AST-009', 'lokasi' => 'Ruang Record Center', 'kondisi' => 'Rusak berat', 'tone' => 'rose', 'catatan' => 'Unit disarankan diganti, biaya perbaikan tinggi.', 'tanggal' => '05 Des 2026'],
                ['nama' => 'Kendaraan Toyota Rush', 'kode' => 'AB 1024 XY', 'lokasi' => 'Garasi Sekretariat', 'kondisi' => 'Baik', 'tone' => 'emerald', 'catatan' => 'Servis berkala dan pajak telah diperbarui.', 'tanggal' => '03 Des 2026'],
            ] as $asset)
                <article class="flex flex-col gap-3 px-4 py-4 transition hover:bg-slate-50/70 sm:flex-row sm:items-start sm:px-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                        <x-icon name="briefcase" class="h-[18px] w-[18px]" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-[12.5px] font-extrabold text-slate-800">{{ $asset['nama'] }}</h3>
                            <span class="badge badge-{{ $asset['tone'] }} !px-2 !py-0.5 !text-[9px]">{{ $asset['kondisi'] }}</span>
                        </div>
                        <p class="mt-1 text-[10px] font-semibold text-slate-400">{{ $asset['kode'] }} &middot; {{ $asset['lokasi'] }}</p>
                        <p class="mt-1.5 text-[11px] leading-relaxed text-slate-500">{{ $asset['catatan'] }}</p>
                    </div>
                    <div class="shrink-0 sm:text-right">
                        <p class="text-[9px] font-bold uppercase tracking-wider text-slate-400">Diperbarui</p>
                        <p class="mt-0.5 text-[11px] font-semibold text-slate-600">{{ $asset['tanggal'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endsection
