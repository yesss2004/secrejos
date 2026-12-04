@extends('layouts.app')

@section('title', 'Aset - '.$sectionLabel)

@section('content')
    <x-page-header
        eyebrow="Pengelolaan Aset"
        :title="$sectionLabel"
        subtitle="Catat dan pantau pemeliharaan serta biaya aset sekretariat."
    />

    @if($section === 'kendaraan')
        <nav class="mb-5 flex flex-wrap gap-2" aria-label="Kategori data kendaraan">
            @foreach($categories as $tab => $label)
                <a href="{{ route('assets.index', ['section' => $section, 'tab' => $tab]) }}"
                   class="{{ $category === $tab ? 'btn-primary' : 'btn-secondary' }} !min-h-10">
                    {{ $label }}
                </a>
            @endforeach
        </nav>
    @endif

    @if($canManage)
        @php
            $formAction = $editing
                ? route('assets.update', ['section' => $section, 'assetRecord' => $editing])
                : route('assets.store', ['section' => $section]);
        @endphp
        <section class="card mb-5 p-4 sm:p-6">
            <div class="mb-4">
                <h2 class="text-base font-extrabold text-slate-900">
                    {{ $editing ? 'Edit Data' : 'Tambah Data' }} {{ $sectionLabel }}
                    @if($section === 'kendaraan')
                        <span class="font-semibold text-slate-500">· {{ $categoryLabel }}</span>
                    @endif
                </h2>
                <p class="mt-1 text-xs text-slate-500">Isi data yang diperlukan lalu simpan untuk memperbarui riwayat aset.</p>
            </div>

            <form method="POST" action="{{ $formAction }}" class="space-y-4">
                @csrf
                @if($editing)
                    @method('PUT')
                @endif
                @if($section === 'kendaraan')
                    <input type="hidden" name="category" value="{{ $category }}">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="license_plate" class="label">Nomor Plat <span class="text-rose-500">*</span></label>
                            <input id="license_plate" name="license_plate" type="text" maxlength="20" required
                                   value="{{ old('license_plate', $editing?->license_plate) }}"
                                   placeholder="Contoh: B 1234 XYZ"
                                   class="input @error('license_plate') !border-rose-400 @enderror">
                            @error('license_plate')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="vehicle_type" class="label">Jenis Kendaraan <span class="text-rose-500">*</span></label>
                            <select id="vehicle_type" name="vehicle_type" required class="select @error('vehicle_type') !border-rose-400 @enderror">
                                <option value="">Pilih jenis kendaraan</option>
                                @foreach(['R2', 'R3', 'R6'] as $type)
                                    <option value="{{ $type }}" @selected(old('vehicle_type', $editing?->vehicle_type) === $type)>{{ $type }}</option>
                                @endforeach
                            </select>
                            @error('vehicle_type')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @else
                    <div>
                        <label for="item_name" class="label">Nama Unit / Lokasi <span class="text-rose-500">*</span></label>
                        <input id="item_name" name="item_name" type="text" maxlength="160" required
                               value="{{ old('item_name', $editing?->item_name) }}"
                               placeholder="{{ $section === 'pemeliharaan-ac' ? 'Contoh: AC Ruang Rapat' : 'Contoh: Pompa Air Gedung Utama' }}"
                               class="input @error('item_name') !border-rose-400 @enderror">
                        @error('item_name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="activity_date" class="label">
                            {{ $section === 'kendaraan' && $category === 'pajak' ? 'Tanggal Pembayaran / Pencatatan' : 'Tanggal' }}
                            <span class="text-rose-500">*</span>
                        </label>
                        <input id="activity_date" name="activity_date" type="date" required
                               value="{{ old('activity_date', $editing?->activity_date?->format('Y-m-d') ?? today()->toDateString()) }}"
                               class="input @error('activity_date') !border-rose-400 @enderror">
                        @error('activity_date')<p class="field-error">{{ $message }}</p>@enderror
                    </div>

                    @if($section === 'kendaraan' && $category === 'bbm')
                        <div>
                            <label for="liters" class="label">Liter <span class="text-rose-500">*</span></label>
                            <input id="liters" name="liters" type="number" min="0.01" max="99999999.99" step="0.01" required
                                   value="{{ old('liters', $editing?->liters) }}"
                                   class="input @error('liters') !border-rose-400 @enderror">
                            @error('liters')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="price" class="label">Harga <span class="text-rose-500">*</span></label>
                            <input id="price" name="price" type="number" min="0" step="0.01" required
                                   value="{{ old('price', $editing?->price) }}"
                                   class="input @error('price') !border-rose-400 @enderror">
                            @error('price')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    @elseif($section === 'kendaraan' && $category === 'pajak')
                        <div>
                            <label for="annual_tax" class="label">Pajak Tahunan <span class="text-rose-500">*</span></label>
                            <input id="annual_tax" name="annual_tax" type="number" min="0" step="0.01" required
                                   value="{{ old('annual_tax', $editing?->annual_tax) }}"
                                   class="input @error('annual_tax') !border-rose-400 @enderror">
                            @error('annual_tax')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    @elseif($section !== 'kendaraan' || $category === 'pemeliharaan')
                        <div>
                            <label for="price" class="label">Biaya</label>
                            <input id="price" name="price" type="number" min="0" step="0.01"
                                   value="{{ old('price', $editing?->price) }}"
                                   class="input @error('price') !border-rose-400 @enderror">
                            @error('price')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    @endif
                </div>

                @if($section !== 'kendaraan' || $category === 'pemeliharaan')
                    <div>
                        <label for="details" class="label">Rincian Pemeliharaan <span class="text-rose-500">*</span></label>
                        <textarea id="details" name="details" rows="3" maxlength="2000" required
                                  placeholder="Uraikan pekerjaan atau perbaikan yang dilakukan"
                                  class="textarea @error('details') !border-rose-400 @enderror">{{ old('details', $editing?->details) }}</textarea>
                        @error('details')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                @elseif($category === 'bbm' || $category === 'pajak')
                    <div>
                        <label for="details" class="label">Catatan</label>
                        <textarea id="details" name="details" rows="2" maxlength="2000"
                                  class="textarea @error('details') !border-rose-400 @enderror">{{ old('details', $editing?->details) }}</textarea>
                        @error('details')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-between">
                    @if($editing)
                        <a href="{{ route('assets.index', ['section' => $section, 'tab' => $category]) }}" class="btn-secondary">Batal</a>
                    @else
                        <span></span>
                    @endif
                    <button type="submit" class="btn-primary">
                        <x-icon name="save" class="h-4 w-4" />
                        {{ $editing ? 'Simpan Perubahan' : 'Simpan Data' }}
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-4 sm:px-5">
            <div>
                <h2 class="font-extrabold text-slate-900">Riwayat {{ $sectionLabel }}@if($section === 'kendaraan') · {{ $categoryLabel }}@endif</h2>
                <p class="mt-0.5 text-xs text-slate-500">{{ $records->total() }} data tercatat</p>
            </div>
        </div>

        @if($records->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Tanggal</th>
                            @if($section === 'kendaraan')
                                <th class="px-4 py-3">Nomor Plat</th>
                                <th class="px-4 py-3">Jenis</th>
                                <th class="px-4 py-3">Rincian</th>
                            @else
                                <th class="px-4 py-3">Unit / Lokasi</th>
                                <th class="px-4 py-3">Rincian Pemeliharaan</th>
                                <th class="px-4 py-3">Biaya</th>
                            @endif
                            @if($canManage)<th class="px-4 py-3 text-right">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($records as $record)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-4 py-4 text-xs font-medium text-slate-600">
                                    {{ $record->activity_date->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                @if($section === 'kendaraan')
                                    <td class="px-4 py-4 font-bold text-slate-800">{{ $record->license_plate }}</td>
                                    <td class="px-4 py-4"><span class="badge badge-sky">{{ $record->vehicle_type }}</span></td>
                                    <td class="px-4 py-4 text-xs text-slate-600">
                                        @if($category === 'bbm')
                                            <p class="font-bold">{{ number_format((float) $record->liters, 2, ',', '.') }} liter</p>
                                            <p class="mt-1">Harga: Rp{{ number_format((float) $record->price, 0, ',', '.') }}</p>
                                        @elseif($category === 'pajak')
                                            <p class="font-bold">Pajak tahunan: Rp{{ number_format((float) $record->annual_tax, 0, ',', '.') }}</p>
                                        @else
                                            <p class="whitespace-pre-line">{{ $record->details }}</p>
                                            @if($record->price !== null)<p class="mt-1">Biaya: Rp{{ number_format((float) $record->price, 0, ',', '.') }}</p>@endif
                                        @endif
                                        @if($record->details && $category !== 'pemeliharaan')
                                            <p class="mt-1 whitespace-pre-line text-slate-400">{{ $record->details }}</p>
                                        @endif
                                    </td>
                                @else
                                    <td class="px-4 py-4 font-bold text-slate-800">{{ $record->item_name }}</td>
                                    <td class="px-4 py-4 whitespace-pre-line text-xs text-slate-600">{{ $record->details }}</td>
                                    <td class="whitespace-nowrap px-4 py-4 text-xs font-semibold text-slate-700">
                                        {{ $record->price !== null ? 'Rp'.number_format((float) $record->price, 0, ',', '.') : '—' }}
                                    </td>
                                @endif
                                @if($canManage)
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <a href="{{ route('assets.index', ['section' => $section, 'tab' => $category, 'edit' => $record->id]) }}"
                                           class="inline-flex rounded-lg p-2 text-slate-400 transition hover:bg-amber-50 hover:text-amber-700"
                                           title="Edit data">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                        <form method="POST" action="{{ route('assets.destroy', ['section' => $section, 'assetRecord' => $record]) }}"
                                              class="inline" data-confirm="Hapus data aset ini?">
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
            <div class="border-t border-slate-100 px-5 py-4">{{ $records->links() }}</div>
        @else
            <x-empty-state
                icon="briefcase"
                title="Belum ada data aset"
                description="Data yang dicatat pada kategori ini akan muncul di sini."
            />
        @endif
    </section>
@endsection
