@extends('layouts.app')

@section('title', 'Panduan Penggunaan')
@section('eyebrow', 'Bantuan')

@section('content')
    <x-page-header
        eyebrow="Bantuan & Dukungan"
        title="Panduan Penggunaan"
        subtitle="Temukan alur kerja singkat, tips, dan pintasan untuk menggunakan e-Secretariat sehari-hari."
    >
        <a href="{{ route('dashboard') }}" class="btn-secondary">
            <x-icon name="arrow-left" class="h-4 w-4" /> Kembali ke ringkasan
        </a>
    </x-page-header>

    <section class="dashboard-hero relative overflow-hidden rounded-[24px] p-5 text-white shadow-[0_24px_50px_-30px_rgba(4,20,33,0.9)] sm:p-7">
        <div class="dashboard-hero-grid"></div>
        <div class="relative z-10 max-w-2xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-emerald-300/20 bg-emerald-400/10 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-emerald-200">
                <x-icon name="book" class="h-3 w-3" /> Mulai dari sini
            </span>
            <h2 class="mt-4 text-2xl font-extrabold tracking-[-0.03em] sm:text-3xl">Satu ruang kerja untuk seluruh administrasi sekretariat.</h2>
            <p class="mt-2 text-sm leading-relaxed text-slate-300">Gunakan menu di samping untuk berpindah modul. Setiap halaman memiliki aksi cepat, filter, dan ekspor yang seragam agar mudah dipelajari.</p>
            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-3.5 py-2.5 text-xs font-bold text-ink-900 transition hover:bg-emerald-50">
                    <x-icon name="chart" class="h-4 w-4 text-emerald-600" /> Buka laporan
                </a>
                <a href="{{ route('vehicles.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/15 bg-white/[0.07] px-3.5 py-2.5 text-xs font-bold text-white transition hover:bg-white/[0.12]">
                    <x-icon name="briefcase" class="h-4 w-4" /> Lihat aset
                </a>
            </div>
        </div>
    </section>

    <div class="mt-5 grid gap-4 md:grid-cols-3">
        @foreach([
            ['icon' => 'target', 'tone' => 'sky', 'title' => '1. Catat target', 'text' => 'Buka Target & Jadwal, lalu tambahkan pekerjaan, tenggat, dan prioritas agar progres dapat dipantau.'],
            ['icon' => 'mail', 'tone' => 'violet', 'title' => '2. Kelola surat', 'text' => 'Catat surat masuk atau keluar, unggah berkas digital, dan perbarui status tindak lanjutnya.'],
            ['icon' => 'chart', 'tone' => 'emerald', 'title' => '3. Rekap laporan', 'text' => 'Gunakan Laporan & Rekapitulasi untuk melihat capaian, melampirkan bukti, dan mencetak laporan.'],
        ] as $step)
            <article class="card p-5">
                <span class="icon-tile tone-{{ $step['tone'] }} h-11 w-11 rounded-xl"><x-icon :name="$step['icon']" class="h-5 w-5" /></span>
                <h3 class="mt-4 text-sm font-extrabold text-ink-900">{{ $step['title'] }}</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $step['text'] }}</p>
            </article>
        @endforeach
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(280px,0.8fr)]">
        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="text-base font-extrabold text-ink-900">Pintasan &amp; tips cepat</h2>
                <p class="mt-0.5 text-[11px] text-slate-500">Beberapa kebiasaan kecil yang mempercepat pekerjaan.</p>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach([
                    ['key' => '/', 'title' => 'Fokus ke pencarian global', 'text' => 'Tekan tombol garis miring di mana saja untuk langsung mencari laporan, surat, atau aset.'],
                    ['key' => 'Esc', 'title' => 'Tutup menu atau dialog', 'text' => 'Tombol Escape menutup dropdown dan sidebar tanpa kehilangan posisi halaman.'],
                    ['key' => 'PDF', 'title' => 'Cetak & unduh dokumen', 'text' => 'Halaman laporan, surat, dan aset menyediakan tombol cetak serta ekspor sesuai filter aktif.'],
                ] as $tip)
                    <div class="flex items-start gap-3 px-5 py-4">
                        <span class="flex h-8 min-w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-2 text-[10px] font-extrabold text-slate-600">{{ $tip['key'] }}</span>
                        <div>
                            <p class="text-[12px] font-bold text-slate-800">{{ $tip['title'] }}</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">{{ $tip['text'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <aside class="card p-5">
            <span class="icon-tile tone-emerald h-11 w-11 rounded-xl"><x-icon name="phone" class="h-5 w-5" /></span>
            <h2 class="mt-4 text-base font-extrabold text-ink-900">Butuh bantuan lain?</h2>
            <p class="mt-1.5 text-xs leading-relaxed text-slate-500">Hubungi admin sekretariat untuk masalah akses, data yang tidak sesuai, atau permintaan peran pengguna baru.</p>
            <div class="mt-4 space-y-2 rounded-xl border border-slate-100 bg-slate-50/60 p-3 text-[11px]">
                <p class="flex items-center gap-2 font-semibold text-slate-700"><x-icon name="mail" class="h-3.5 w-3.5 text-emerald-600" /> sekretariat@instansi.go.id</p>
                <p class="flex items-center gap-2 font-semibold text-slate-700"><x-icon name="phone" class="h-3.5 w-3.5 text-emerald-600" /> (0274) 123-456</p>
                <p class="flex items-center gap-2 font-semibold text-slate-700"><x-icon name="clock" class="h-3.5 w-3.5 text-emerald-600" /> Senin–Jumat, 08.00–16.00 WIB</p>
            </div>
        </aside>
    </div>
@endsection
