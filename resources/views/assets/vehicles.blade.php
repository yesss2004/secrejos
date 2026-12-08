@extends('layouts.app')

@section('title', 'Aset - Data Kendaraan')

@section('content')
    <x-page-header
        eyebrow="Pengelolaan Aset"
        title="Data Kendaraan"
        subtitle="Kelola daftar kendaraan yang digunakan pada data BBM, pajak, dan pemeliharaan."
    />

    <nav class="mb-5 flex flex-wrap gap-2" aria-label="Kategori data kendaraan">
        <a href="{{ route('vehicles.index') }}" class="btn-primary !min-h-10">Data Kendaraan</a>
        @foreach($categories as $tab => $label)
            <a href="{{ route('assets.index', ['section' => 'kendaraan', 'tab' => $tab]) }}"
               class="btn-secondary !min-h-10">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if($canManage)
        @php
            $formAction = $editing
                ? route('vehicles.update', ['vehicle' => $editing])
                : route('vehicles.store');
        @endphp
        <section class="card mb-5 p-4 sm:p-6">
            <div class="mb-4">
                <h2 class="text-base font-extrabold text-slate-900">
                    {{ $editing ? 'Edit Data Kendaraan' : 'Tambah Data Kendaraan' }}
                </h2>
                <p class="mt-1 text-xs text-slate-500">Masukkan merk, jenis, dan nomor plat kendaraan.</p>
            </div>

            <form method="POST" action="{{ $formAction }}" class="space-y-4">
                @csrf
                @if($editing)
                    @method('PUT')
                @endif
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="vehicle_brand" class="label">Merk <span class="text-rose-500">*</span></label>
                        <input id="vehicle_brand" name="vehicle_brand" type="text" maxlength="100" required
                               value="{{ old('vehicle_brand', $editing?->vehicle_brand) }}"
                               class="input @error('vehicle_brand') !border-rose-400 @enderror">
                        @error('vehicle_brand')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="vehicle_type" class="label">Jenis Kendaraan <span class="text-rose-500">*</span></label>
                        <select id="vehicle_type" name="vehicle_type" required class="select @error('vehicle_type') !border-rose-400 @enderror">
                            <option value="">Pilih jenis kendaraan</option>
                            @foreach(['R2', 'R3', 'R4', 'R6'] as $type)
                                <option value="{{ $type }}" @selected(old('vehicle_type', $editing?->vehicle_type) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('vehicle_type')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="license_plate" class="label">Nomor Plat <span class="text-rose-500">*</span></label>
                        <input id="license_plate" name="license_plate" type="text" maxlength="20" required
                               value="{{ old('license_plate', $editing?->license_plate) }}"
                               placeholder="Contoh: AB 1234 XYZ"
                               class="input @error('license_plate') !border-rose-400 @enderror">
                        @error('license_plate')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4">
                    @if($editing)
                        <a href="{{ route('vehicles.index') }}" class="btn-secondary">Batal</a>
                    @endif
                    <button type="submit" class="btn-primary">
                        {{ $editing ? 'Simpan Perubahan' : 'Tambah Kendaraan' }}
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="font-extrabold text-slate-900">Daftar Kendaraan</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ $vehicles->total() }} kendaraan terdaftar</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('vehicles.export') }}" class="btn-secondary !min-h-9 !px-3 !text-xs">Excel</a>
                <a href="{{ route('vehicles.print') }}" class="btn-secondary !min-h-9 !px-3 !text-xs">Pilih Data Cetak</a>
            </div>
        </div>
        @if($vehicles->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Jenis</th>
                            <th class="px-4 py-3">Merk</th>
                            <th class="px-4 py-3">Nomor Plat</th>
                            @if($canManage)<th class="px-4 py-3 text-right">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($vehicles as $vehicle)
                            <tr>
                                <td class="px-4 py-4"><span class="badge badge-sky">{{ $vehicle->vehicle_type }}</span></td>
                                <td class="px-4 py-4 font-bold text-slate-800">{{ $vehicle->vehicle_brand }}</td>
                                <td class="px-4 py-4 font-bold text-slate-800">{{ $vehicle->license_plate }}</td>
                                @if($canManage)
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <a href="{{ route('vehicles.index', ['edit' => $vehicle->id]) }}"
                                           class="inline-flex rounded-lg p-2 text-slate-400 transition hover:bg-amber-50 hover:text-amber-700"
                                           title="Edit data">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" action="{{ route('vehicles.destroy', $vehicle) }}"
                                              class="inline" data-confirm="Hapus data kendaraan ini?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus data">
                                                <x-icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-5 py-4">{{ $vehicles->links() }}</div>
        @else
            <x-empty-state
                icon="briefcase"
                title="Belum ada kendaraan terdaftar"
                description="Tambahkan data kendaraan untuk mulai menggunakannya pada aset."
            />
        @endif
    </section>
@endsection
