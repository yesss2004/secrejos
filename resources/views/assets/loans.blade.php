@extends('layouts.app')

@section('title', 'Peminjaman & Mutasi Aset')
@section('eyebrow', 'Aset / Peminjaman')

@section('content')
    <x-page-header
        eyebrow="Pengelolaan Aset"
        title="Peminjaman &amp; Mutasi"
        subtitle="Pantau aset yang dipinjam, jadwal pengembalian, dan perpindahan lokasi barang."
    >
        <a href="{{ route('vehicles.index') }}" class="btn-secondary">
            <x-icon name="briefcase" class="h-4 w-4" /> Daftar aset
        </a>
        <button type="button" class="btn-primary" disabled title="Formulir peminjaman akan tersedia pada pembaruan berikutnya">
            <x-icon name="plus" class="h-4 w-4" /> Ajukan peminjaman
        </button>
    </x-page-header>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        @foreach([
            ['label' => 'Sedang dipinjam', 'value' => '6', 'icon' => 'briefcase', 'tone' => 'sky', 'hint' => '3 unit kembali minggu ini'],
            ['label' => 'Jatuh tempo', 'value' => '2', 'icon' => 'clock', 'tone' => 'amber', 'hint' => 'Perlu pengingat peminjam'],
            ['label' => 'Mutasi bulan ini', 'value' => '4', 'icon' => 'refresh', 'tone' => 'violet', 'hint' => 'Perpindahan antarruang'],
            ['label' => 'Selesai', 'value' => '18', 'icon' => 'check-circle', 'tone' => 'emerald', 'hint' => 'Sudah dikembalikan'],
        ] as $stat)
            <article class="card flex items-center gap-3 p-4">
                <span class="icon-tile tone-{{ $stat['tone'] }} h-10 w-10 rounded-lg"><x-icon :name="$stat['icon']" class="h-[18px] w-[18px]" /></span>
                <div class="min-w-0">
                    <p class="text-[9px] font-bold uppercase tracking-[0.12em] text-slate-400">{{ $stat['label'] }}</p>
                    <p class="text-xl font-extrabold leading-tight text-ink-900">{{ $stat['value'] }}</p>
                    <p class="mt-0.5 hidden truncate text-[9px] text-slate-400 sm:block">{{ $stat['hint'] }}</p>
                </div>
            </article>
        @endforeach
    </div>

    <section class="card mt-5 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="text-[15px] font-extrabold text-ink-900 sm:text-base">Riwayat peminjaman &amp; mutasi</h2>
                <p class="mt-0.5 text-[11px] text-slate-500">Catatan terbaru perpindahan dan pemakaian aset.</p>
            </div>
            <span class="badge badge-slate">Contoh data</span>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table min-w-[760px]">
                <thead>
                    <tr>
                        <th>Aset</th>
                        <th>Peminjam / Tujuan</th>
                        <th>Tanggal</th>
                        <th>Jenis</th>
                        <th class="text-right">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach([
                        ['aset' => 'Laptop Lenovo ThinkPad', 'kode' => 'AST-024', 'tujuan' => 'Rapat koordinasi pimpinan', 'peminjam' => 'Nadia Kusuma', 'tanggal' => '12 Des 2026', 'jenis' => 'Peminjaman', 'status' => 'Dipinjam', 'tone' => 'amber'],
                        ['aset' => 'Proyektor Epson EB-X06', 'kode' => 'AST-017', 'tujuan' => 'Ruang Rapat Sisi Timur', 'peminjam' => 'Raka Saputra', 'tanggal' => '11 Des 2026', 'jenis' => 'Mutasi', 'status' => 'Selesai', 'tone' => 'emerald'],
                        ['aset' => 'Kamera Canon EOS 250D', 'kode' => 'AST-031', 'tujuan' => 'Dokumentasi kegiatan lapangan', 'peminjam' => 'Bagas Pratama', 'tanggal' => '10 Des 2026', 'jenis' => 'Peminjaman', 'status' => 'Dipinjam', 'tone' => 'amber'],
                        ['aset' => 'Printer HP LaserJet Pro', 'kode' => 'AST-009', 'tujuan' => 'Ruang Record Center', 'peminjam' => 'Intan Prameswari', 'tanggal' => '08 Des 2026', 'jenis' => 'Mutasi', 'status' => 'Selesai', 'tone' => 'emerald'],
                        ['aset' => 'Tenda Kegiatan 4x6', 'kode' => 'AST-042', 'tujuan' => 'Gudang Logistik', 'peminjam' => 'Tim Logistik', 'tanggal' => '05 Des 2026', 'jenis' => 'Mutasi', 'status' => 'Selesai', 'tone' => 'emerald'],
                    ] as $row)
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-600"><x-icon name="briefcase" class="h-4 w-4" /></span>
                                    <div class="min-w-0">
                                        <p class="truncate text-[12px] font-bold text-slate-800">{{ $row['aset'] }}</p>
                                        <p class="text-[10px] text-slate-400">{{ $row['kode'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="text-[12px] font-semibold text-slate-700">{{ $row['tujuan'] }}</p>
                                <p class="text-[10px] text-slate-400">{{ $row['peminjam'] }}</p>
                            </td>
                            <td class="!text-[11px] !text-slate-500">{{ $row['tanggal'] }}</td>
                            <td><span class="badge badge-slate">{{ $row['jenis'] }}</span></td>
                            <td class="text-right"><span class="badge badge-{{ $row['tone'] }}">{{ $row['status'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
