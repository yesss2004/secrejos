@extends('layouts.app')

@section('title', 'Pengaturan & Master Data')
@section('eyebrow', 'Administrasi')

@section('content')
    <x-page-header
        eyebrow="Administrasi Sistem"
        title="Pengaturan &amp; Master Data"
        subtitle="Kelola referensi data, peran pengguna, dan preferensi dasar aplikasi sekretariat."
    >
        <a href="{{ route('users.index') }}" class="btn-secondary">
            <x-icon name="users" class="h-4 w-4" /> Manajemen pengguna
        </a>
        <button type="button" class="btn-primary" disabled title="Formulir pengaturan akan tersedia pada pembaruan berikutnya">
            <x-icon name="save" class="h-4 w-4" /> Simpan perubahan
        </button>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach([
            ['label' => 'Klasifikasi surat', 'value' => '12', 'icon' => 'mail', 'tone' => 'sky', 'hint' => 'Referensi persuratan'],
            ['label' => 'Kategori aset', 'value' => '8', 'icon' => 'briefcase', 'tone' => 'amber', 'hint' => 'Inventaris & pemeliharaan'],
            ['label' => 'Unit kerja', 'value' => '6', 'icon' => 'building', 'tone' => 'violet', 'hint' => 'Struktur organisasi'],
            ['label' => 'Peran pengguna', 'value' => '4', 'icon' => 'shield', 'tone' => 'emerald', 'hint' => 'Hak akses sistem'],
        ] as $item)
            <article class="card p-4">
                <div class="flex items-start justify-between">
                    <span class="icon-tile tone-{{ $item['tone'] }} h-10 w-10 rounded-xl"><x-icon :name="$item['icon']" class="h-[18px] w-[18px]" /></span>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-slate-500">Aktif</span>
                </div>
                <p class="mt-4 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">{{ $item['label'] }}</p>
                <p class="mt-1 text-2xl font-extrabold leading-none text-ink-900">{{ $item['value'] }}</p>
                <p class="mt-2 text-[10px] text-slate-500">{{ $item['hint'] }}</p>
            </article>
        @endforeach
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(300px,0.85fr)]">
        <section class="card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="text-base font-extrabold text-ink-900">Klasifikasi surat</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">Referensi yang dipakai saat mencatat surat masuk dan keluar.</p>
                </div>
                <span class="badge badge-slate">Contoh data</span>
            </div>

            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama klasifikasi</th>
                            <th>Retensi</th>
                            <th class="text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach([
                            ['kode' => 'UND', 'nama' => 'Undangan', 'retensi' => '5 tahun', 'status' => 'Aktif'],
                            ['kode' => 'ND', 'nama' => 'Nota Dinas', 'retensi' => '5 tahun', 'status' => 'Aktif'],
                            ['kode' => 'ST', 'nama' => 'Surat Tugas', 'retensi' => '10 tahun', 'status' => 'Aktif'],
                            ['kode' => 'SE', 'nama' => 'Surat Edaran', 'retensi' => '5 tahun', 'status' => 'Aktif'],
                            ['kode' => 'AR', 'nama' => 'Arsip Umum', 'retensi' => 'Permanen', 'status' => 'Aktif'],
                        ] as $row)
                            <tr>
                                <td class="!font-mono !text-[11px] !font-bold !text-slate-500">{{ $row['kode'] }}</td>
                                <td class="!font-semibold !text-slate-800">{{ $row['nama'] }}</td>
                                <td>{{ $row['retensi'] }}</td>
                                <td class="text-right"><span class="badge badge-emerald">{{ $row['status'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="space-y-5">
            <section class="card p-5">
                <div class="flex items-center gap-3">
                    <span class="icon-tile tone-emerald h-10 w-10 rounded-xl"><x-icon name="settings" class="h-[18px] w-[18px]" /></span>
                    <div>
                        <h2 class="text-sm font-extrabold text-ink-900">Preferensi sistem</h2>
                        <p class="mt-0.5 text-[10px] text-slate-500">Pengaturan dasar ruang kerja.</p>
                    </div>
                </div>

                <div class="mt-4 space-y-3">
                    @foreach([
                        ['label' => 'Notifikasi laporan baru', 'desc' => 'Tampilkan pemberitahuan saat ada laporan masuk.', 'checked' => true],
                        ['label' => 'Pengingat tenggat target', 'desc' => 'Kirim ringkasan target yang mendekati tenggat.', 'checked' => true],
                        ['label' => 'Mode arsip ketat', 'desc' => 'Wajibkan berkas digital pada setiap surat.', 'checked' => false],
                    ] as $pref)
                        <label class="flex items-start gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3">
                            <input type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" @checked($pref['checked']) disabled>
                            <span class="min-w-0">
                                <span class="block text-[11.5px] font-bold text-slate-700">{{ $pref['label'] }}</span>
                                <span class="mt-0.5 block text-[10px] leading-relaxed text-slate-500">{{ $pref['desc'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="card p-5">
                <div class="flex items-center gap-3">
                    <span class="icon-tile tone-violet h-10 w-10 rounded-xl"><x-icon name="building" class="h-[18px] w-[18px]" /></span>
                    <div>
                        <h2 class="text-sm font-extrabold text-ink-900">Identitas instansi</h2>
                        <p class="mt-0.5 text-[10px] text-slate-500">Digunakan pada kop laporan dan cetakan.</p>
                    </div>
                </div>
                <dl class="mt-4 space-y-2.5 text-[11px]">
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2.5">
                        <dt class="font-semibold text-slate-500">Nama instansi</dt>
                        <dd class="text-right font-bold text-slate-800">Sekretariat Daerah</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2.5">
                        <dt class="font-semibold text-slate-500">Alamat</dt>
                        <dd class="text-right font-bold text-slate-800">Jl. Kenanga No. 12, Yogyakarta</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="font-semibold text-slate-500">Tahun anggaran</dt>
                        <dd class="text-right font-bold text-slate-800">{{ now()->year }}</dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>
@endsection
