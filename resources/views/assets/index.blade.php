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
            <a href="{{ route('vehicles.index') }}" class="btn-secondary !min-h-10">Data Kendaraan</a>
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
            // $selectedVehicleType dari controller = filter pajak (query param). Jangan ditimpa.
            $formVehicleType = old('vehicle_type', $editing?->vehicle_type);
            $formVehicleType = in_array($formVehicleType, ['R2', 'R3', 'R4', 'R6'], true)
                ? $formVehicleType
                : null;
            $selectedVehicleBrand = old('vehicle_brand', $editing?->vehicle_brand);
            $editingUnitPrice = $editing?->unit_price;
            if ($editing && $editingUnitPrice === null && (float) $editing->liters > 0) {
                $editingUnitPrice = round((float) $editing->price / (float) $editing->liters, 2);
            }
            $isFuelBatch = $section === 'kendaraan' && $category === 'bbm' && !$editing;
            $transactionRows = old('transactions', [['day' => 1]]);
            if (!is_array($transactionRows) || $transactionRows === []) {
                $transactionRows = [['day' => 1]];
            }
            $selectedFuelMonth = (int) old('month', now()->month);
            $selectedFuelYear = (int) old('year', now()->year);
            $selectedPlateOptions = $vehicleOptions->where('vehicle_type', $formVehicleType);
            if ($selectedVehicleBrand) {
                $selectedPlateOptions = $selectedPlateOptions->where('vehicle_brand', $selectedVehicleBrand);
            }
        @endphp
        <section class="card mx-auto mb-5 w-full max-w-6xl p-4 sm:p-6">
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
                @if($isFuelBatch)
                    <input type="hidden" name="category" value="bbm">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="fuel-month" class="label">Bulan transaksi <span class="text-rose-500">*</span></label>
                            <select id="fuel-month" name="month" required class="select">
                                @foreach(range(1, 12) as $monthNumber)
                                    <option value="{{ $monthNumber }}" @selected($selectedFuelMonth === $monthNumber)>
                                        {{ \Illuminate\Support\Carbon::createFromDate(2000, $monthNumber, 1)->locale('id')->translatedFormat('F') }}
                                    </option>
                                @endforeach
                            </select>
                            @error('month')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="fuel-year" class="label">Tahun transaksi <span class="text-rose-500">*</span></label>
                            <select id="fuel-year" name="year" required class="select">
                                @foreach(range((int) now()->year + 1, (int) now()->year - 4) as $yearOption)
                                    <option value="{{ $yearOption }}" @selected($selectedFuelYear === $yearOption)>{{ $yearOption }}</option>
                                @endforeach
                            </select>
                            @error('year')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <p class="help-text">Pilih bulan dan tahun sekali. Setiap baris di bawah adalah transaksi pada tanggal berbeda di periode tersebut.</p>
                    <p class="help-text">Pilih jenis kendaraan dahulu agar saran merk dan plat terpisah. Pilih plat untuk mengisi merk otomatis. Baris baru mengikuti kendaraan dari transaksi sebelumnya.</p>

                    @foreach(['R2', 'R3', 'R4', 'R6'] as $type)
                        <datalist id="bbm-vehicle-brands-{{ $type }}">
                            @foreach($vehicleOptions->where('vehicle_type', $type)->pluck('vehicle_brand')->filter()->unique()->sort()->values() as $brand)
                                <option value="{{ $brand }}"></option>
                            @endforeach
                        </datalist>
                    @endforeach
                    <datalist id="bbm-vehicle-plate-options">
                        @foreach($vehicleOptions as $vehicle)
                            <option value="{{ $vehicle->license_plate }}"
                                    data-vehicle-brand="{{ $vehicle->vehicle_brand }}"
                                    data-vehicle-type="{{ $vehicle->vehicle_type }}"></option>
                        @endforeach
                    </datalist>

                    <div id="bbm-transaction-rows" class="space-y-4">
                        @foreach($transactionRows as $index => $transaction)
                            <fieldset data-bbm-row class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                                <div class="mb-4 flex items-center justify-between gap-3">
                                    <legend class="text-sm font-bold text-slate-800">Transaksi <span data-row-number>{{ $loop->iteration }}</span></legend>
                                    <button type="button" data-remove-bbm-row class="btn-secondary !min-h-8 !px-2.5 !text-xs" @disabled(count($transactionRows) === 1)>Hapus baris</button>
                                </div>
                                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                    <div>
                                        <label for="bbm-day-{{ $index }}" class="label">Tanggal (hari) <span class="text-rose-500">*</span></label>
                                        <input id="bbm-day-{{ $index }}" name="transactions[{{ $index }}][day]" type="number" min="1" max="31" required
                                               value="{{ $transaction['day'] ?? '' }}" class="input @error("transactions.$index.day") !border-rose-400 @enderror">
                                        @error("transactions.$index.day")<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="bbm-type-{{ $index }}" class="label">Jenis kendaraan <span class="text-rose-500">*</span></label>
                                        <select id="bbm-type-{{ $index }}" name="transactions[{{ $index }}][vehicle_type]" required class="select @error("transactions.$index.vehicle_type") !border-rose-400 @enderror">
                                            <option value="">Pilih jenis</option>
                                            @foreach(['R2', 'R3', 'R4', 'R6'] as $type)
                                                <option value="{{ $type }}" @selected(($transaction['vehicle_type'] ?? '') === $type)>{{ $type }}</option>
                                            @endforeach
                                        </select>
                                        @error("transactions.$index.vehicle_type")<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="bbm-brand-{{ $index }}" class="label">Merk <span class="text-rose-500">*</span></label>
                                        <input id="bbm-brand-{{ $index }}" name="transactions[{{ $index }}][vehicle_brand]" type="text" maxlength="100" required
                                               @if(in_array($transaction['vehicle_type'] ?? '', ['R2', 'R3', 'R4', 'R6'], true)) list="bbm-vehicle-brands-{{ $transaction['vehicle_type'] }}" @endif
                                               value="{{ $transaction['vehicle_brand'] ?? '' }}" data-fuel-brand class="input @error("transactions.$index.vehicle_brand") !border-rose-400 @enderror">
                                        @error("transactions.$index.vehicle_brand")<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="bbm-plate-{{ $index }}" class="label">Nomor plat <span class="text-rose-500">*</span></label>
                                        <input id="bbm-plate-{{ $index }}" name="transactions[{{ $index }}][license_plate]" type="text" maxlength="20" required
                                               list="bbm-vehicle-plates-{{ $index }}" value="{{ $transaction['license_plate'] ?? '' }}" placeholder="Contoh: B 1234 XYZ" data-fuel-plate class="input @error("transactions.$index.license_plate") !border-rose-400 @enderror">
                                        <datalist id="bbm-vehicle-plates-{{ $index }}" data-bbm-plate-suggestions></datalist>
                                        @error("transactions.$index.license_plate")<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="bbm-liters-{{ $index }}" class="label">Liter <span class="text-rose-500">*</span></label>
                                        <input id="bbm-liters-{{ $index }}" name="transactions[{{ $index }}][liters]" type="number" min="0.01" max="99999999.99" step="0.01" required
                                               value="{{ $transaction['liters'] ?? '' }}" data-fuel-liters class="input @error("transactions.$index.liters") !border-rose-400 @enderror">
                                        @error("transactions.$index.liters")<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label for="bbm-price-{{ $index }}" class="label">Harga per liter <span class="text-rose-500">*</span></label>
                                        <input id="bbm-price-{{ $index }}" name="transactions[{{ $index }}][unit_price]" type="text" inputmode="decimal" data-money-input data-fuel-unit-price required
                                               value="{{ $transaction['unit_price'] ?? '' }}" placeholder="Contoh: 15.000" class="input @error("transactions.$index.unit_price") !border-rose-400 @enderror">
                                        @error("transactions.$index.unit_price")<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                    <div>
                                        <label class="label">Total biaya</label>
                                        <p class="rounded-lg border border-emerald-100 bg-white px-3 py-2.5 text-sm font-bold text-emerald-700" data-fuel-total-preview aria-live="polite">Rp0</p>
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-4">
                                        <label for="bbm-details-{{ $index }}" class="label">Catatan</label>
                                        <textarea id="bbm-details-{{ $index }}" name="transactions[{{ $index }}][details]" rows="2" maxlength="2000"
                                                  class="textarea @error("transactions.$index.details") !border-rose-400 @enderror">{{ $transaction['details'] ?? '' }}</textarea>
                                        @error("transactions.$index.details")<p class="field-error">{{ $message }}</p>@enderror
                                    </div>
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                    @error('transactions')<p class="field-error">{{ $message }}</p>@enderror
                    <button type="button" id="add-bbm-row" class="btn-secondary disabled:cursor-not-allowed disabled:opacity-50">+ Tambah Transaksi</button>
                    <p class="help-text">Maksimal 50 transaksi dalam satu kali simpan.</p>
                @elseif($section === 'kendaraan')
                    <input type="hidden" name="category" value="{{ $category }}">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="vehicle_brand" class="label">Merk <span class="text-rose-500">*</span></label>
                            <input id="vehicle_brand" name="vehicle_brand"
                                   @if($formVehicleType) list="vehicle-brands-{{ $formVehicleType }}" @endif
                                   type="text" maxlength="100" required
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
                            <p class="mt-1 text-xs text-slate-500">Daftar merk dan plat menyesuaikan jenis kendaraan.</p>
                            @error('vehicle_type')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="license_plate" class="label">Nomor Plat <span class="text-rose-500">*</span></label>
                            <input id="license_plate" name="license_plate"
                                   list="vehicle-plates"
                                   type="text" maxlength="20" required
                                   value="{{ old('license_plate', $editing?->license_plate) }}"
                                   placeholder="Contoh: B 1234 XYZ"
                                   class="input @error('license_plate') !border-rose-400 @enderror">
                            @error('license_plate')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    @foreach(['R2', 'R3', 'R4', 'R6'] as $type)
                        @php($vehiclesOfType = $vehicleOptions->where('vehicle_type', $type))
                        <datalist id="vehicle-brands-{{ $type }}">
                            @foreach($vehiclesOfType->pluck('vehicle_brand')->filter()->unique()->sort()->values() as $brand)
                                <option value="{{ $brand }}"></option>
                            @endforeach
                        </datalist>
                    @endforeach
                    <datalist id="vehicle-plates">
                        @foreach($selectedPlateOptions as $vehicle)
                        <option value="{{ $vehicle->license_plate }}"
                                data-vehicle-brand="{{ $vehicle->vehicle_brand }}"
                                data-vehicle-type="{{ $vehicle->vehicle_type }}"></option>
                        @endforeach
                    </datalist>
                    <datalist id="vehicle-plate-options">
                        @foreach($vehicleOptions as $vehicle)
                        <option value="{{ $vehicle->license_plate }}"
                                data-vehicle-brand="{{ $vehicle->vehicle_brand }}"
                                data-vehicle-type="{{ $vehicle->vehicle_type }}"></option>
                        @endforeach
                    </datalist>
                @else
                    <div>
                        <label for="item_name" class="label">Nama Unit / Lokasi <span class="text-rose-500">*</span></label>
                        <select id="item_name" name="item_name" required class="select @error('item_name') !border-rose-400 @enderror">
                            <option value="">Pilih nama unit / lokasi</option>
                            @if($editing && $editing->item_name && !in_array($editing->item_name, $locations, true))
                                <option value="{{ $editing->item_name }}" @selected(old('item_name', $editing->item_name) === $editing->item_name)>
                                    {{ $editing->item_name }} (data sebelumnya)
                                </option>
                            @endif
                            @foreach($locations as $location)
                                <option value="{{ $location }}" @selected(old('item_name', $editing?->item_name) === $location)>{{ $location }}</option>
                            @endforeach
                        </select>
                        @error('item_name')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                @endif

                @if(!$isFuelBatch)
                <div class="grid gap-4 sm:grid-cols-2">
                    @if(!($section === 'kendaraan' && $category === 'pemeliharaan'))
                        <div>
                            <label for="activity_date" class="label">
                                {{ $section === 'kendaraan' && $category === 'pajak' ? 'Tanggal Pembayaran / Pencatatan' : 'Tanggal' }}
                                <span class="text-rose-500">*</span>
                            </label>
                            <input id="activity_date" name="activity_date" type="date" required
                                   value="{{ old('activity_date', $editing?->activity_date?->format('Y-m-d') ?? today()->toDateString()) }}"
                                   class="input @error('activity_date') !border-rose-400 @enderror">
                            @if($section === 'kendaraan' && $category === 'bbm')
                                <p class="help-text">Pilih tanggal transaksi; rekap dapat difilter berdasarkan bulan dan tahun.</p>
                            @endif
                            @error('activity_date')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        @endif

                    @if($section === 'kendaraan' && $category === 'bbm')
                        <div>
                            <label for="liters" class="label">Liter <span class="text-rose-500">*</span></label>
                            <input id="liters" name="liters" type="number" min="0.01" max="99999999.99" step="0.01" required
                                   value="{{ old('liters', $editing?->liters) }}"
                                   class="input @error('liters') !border-rose-400 @enderror">
                            @error('liters')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="unit_price" class="label">Harga BBM per Liter <span class="text-rose-500">*</span></label>
                            <input id="unit_price" name="unit_price" type="text" inputmode="decimal" data-money-input
                                   placeholder="Contoh: 15.000" required
                                   value="{{ old('unit_price', $editingUnitPrice) }}"
                                   class="input @error('unit_price') !border-rose-400 @enderror">
                            @error('unit_price')<p class="field-error">{{ $message }}</p>@enderror
                            <p class="help-text">Total biaya dihitung otomatis dari jumlah liter × harga per liter.</p>
                            <p class="mt-1 text-xs font-bold text-emerald-700" aria-live="polite">
                                Perkiraan total: <span id="fuel-total-preview">Rp0</span>
                            </p>
                        </div>
                    @elseif($section === 'kendaraan' && $category === 'pajak')
                        <div>
                            <label for="annual_tax" class="label">Pajak Tahunan (Rp)</label>
                            <input id="annual_tax" name="annual_tax" type="text" inputmode="decimal" data-money-input
                                   placeholder="Contoh: 1.000.000"
                                   value="{{ old('annual_tax', $editing?->annual_tax) }}"
                                   class="input @error('annual_tax') !border-rose-400 @enderror">
                            @error('annual_tax')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="five_year_tax_cost" class="label">Pajak 5 Tahunan (Rp)</label>
                            <input id="five_year_tax_cost" name="five_year_tax_cost" type="text" inputmode="decimal" data-money-input
                                   placeholder="Contoh: 2.500.000"
                                   value="{{ old('five_year_tax_cost', $editing?->five_year_tax_cost) }}"
                                   class="input @error('five_year_tax_cost') !border-rose-400 @enderror">
                            @error('five_year_tax_cost')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <p class="help-text sm:col-span-2">Isi minimal salah satu: pajak tahunan atau pajak 5 tahunan.</p>
                    @elseif($section === 'kendaraan' && $category === 'pemeliharaan')
                        <div>
                            <label for="five_year_tax_due_date" class="label">Servis <span class="text-xs font-medium text-slate-400">Tanggal jatuh tempo</span></label>
                            <input id="five_year_tax_due_date" name="five_year_tax_due_date" type="date"
                                   value="{{ old('five_year_tax_due_date', $editing?->five_year_tax_due_date?->format('Y-m-d')) }}"
                                   class="input @error('five_year_tax_due_date') !border-rose-400 @enderror">
                            @error('five_year_tax_due_date')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="five_year_tax_cost" class="label">Biaya</label>
                            <input id="five_year_tax_cost" name="five_year_tax_cost" type="text" inputmode="decimal" data-money-input
                                   placeholder="Contoh: 1.000.000"
                                   value="{{ old('five_year_tax_cost', $editing?->five_year_tax_cost) }}"
                                   class="input @error('five_year_tax_cost') !border-rose-400 @enderror">
                            @error('five_year_tax_cost')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="annual_tax_due_date" class="label">Servis <span class="text-xs font-medium text-slate-400">Tanggal jatuh tempo</span></label>
                            <input id="annual_tax_due_date" name="annual_tax_due_date" type="date"
                                   value="{{ old('annual_tax_due_date', $editing?->annual_tax_due_date?->format('Y-m-d')) }}"
                                   class="input @error('annual_tax_due_date') !border-rose-400 @enderror">
                            @error('annual_tax_due_date')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="annual_tax_cost" class="label">Biaya</label>
                            <input id="annual_tax_cost" name="annual_tax_cost" type="text" inputmode="decimal" data-money-input
                                   placeholder="Contoh: 1.000.000"
                                   value="{{ old('annual_tax_cost', $editing?->annual_tax_cost) }}"
                                   class="input @error('annual_tax_cost') !border-rose-400 @enderror">
                            @error('annual_tax_cost')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="details" class="label">Catatan</label>
                            <textarea id="details" name="details" rows="2" maxlength="2000"
                                      placeholder="Tambahkan catatan pemeliharaan"
                                      class="textarea @error('details') !border-rose-400 @enderror">{{ old('details', $editing?->details) }}</textarea>
                            @error('details')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    @elseif($section !== 'kendaraan' || $category === 'pemeliharaan')
                        <div>
                            <label for="price" class="label">Biaya</label>
                            <input id="price" name="price" type="text" inputmode="decimal" data-money-input
                                   placeholder="Contoh: 1.000.000"
                                   value="{{ old('price', $editing?->price) }}"
                                   class="input @error('price') !border-rose-400 @enderror">
                            @error('price')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    @endif
                </div>
                @endif

                @if($section !== 'kendaraan')
                    <div>
                        <label for="details" class="label">Rincian Pemeliharaan <span class="text-rose-500">*</span></label>
                        <textarea id="details" name="details" rows="3" maxlength="2000" required
                                  placeholder="Uraikan pekerjaan atau perbaikan yang dilakukan"
                                  class="textarea @error('details') !border-rose-400 @enderror">{{ old('details', $editing?->details) }}</textarea>
                        @error('details')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                @elseif($category === 'pajak')
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="details" class="label">Catatan Pajak 1 Tahun</label>
                            <textarea id="details" name="details" rows="2" maxlength="2000"
                                      placeholder="Catatan pembayaran pajak tahunan (1 tahun)"
                                      class="textarea @error('details') !border-rose-400 @enderror">{{ old('details', $editing?->details) }}</textarea>
                            @error('details')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="five_year_tax_note" class="label">Catatan Pajak 5 Tahunan</label>
                            <textarea id="five_year_tax_note" name="five_year_tax_note" rows="2" maxlength="2000"
                                      placeholder="Catatan pembayaran pajak 5 tahunan"
                                      class="textarea @error('five_year_tax_note') !border-rose-400 @enderror">{{ old('five_year_tax_note', $editing?->five_year_tax_note) }}</textarea>
                            @error('five_year_tax_note')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                @elseif($category === 'bbm' && $editing)
                    <div>
                        <label for="details" class="label">Catatan</label>
                        <textarea id="details" name="details" rows="2" maxlength="2000"
                                  placeholder="Tambahkan catatan transaksi"
                                  class="textarea @error('details') !border-rose-400 @enderror">{{ old('details', $editing?->details) }}</textarea>
                        @error('details')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-between">
                    @if($editing)
                        <a href="{{ route('assets.index', array_filter(['section' => $section, 'tab' => $category, 'vehicle_type' => ($section === 'kendaraan' && $category === 'pajak') ? ($selectedVehicleType ?? $editing->vehicle_type) : null], fn ($v) => $v !== null && $v !== '')) }}" class="btn-secondary">Batal</a>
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

    <section class="card mx-auto w-full max-w-6xl min-w-0 overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-start sm:justify-between sm:gap-5">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-xl font-extrabold text-slate-900">Riwayat {{ $sectionLabel }}@if($section === 'kendaraan') - {{ $categoryLabel }}@endif</h2>
                </div>
                @if($section === 'kendaraan' && $category === 'pajak')
                    <p class="mt-0.5 text-sm text-slate-500">
                        Pajak tahunan dan pajak 5 tahunan ditampilkan terpisah.
                        @if(!empty($selectedVehicleType))
                            <span class="font-semibold text-slate-700">(Jenis kendaraan: {{ $selectedVehicleType }})</span>
                        @endif
                    </p>
                @else
                    <p class="mt-0.5 text-sm text-slate-500">{{ $records->total() }} data tercatat</p>
                @endif
                @if($totals && !($section === 'kendaraan' && $category === 'pajak'))
                    <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600">
                        @foreach($totals as $total)
                            <p>
                                {{ $total['label'] }}:
                                <strong class="text-slate-900">
                                    @if($total['format'] === 'currency')
                                        Rp{{ number_format((float) $total['value'], 0, ',', '.') }}
                                    @else
                                        {{ number_format((float) $total['value'], 2, ',', '.') }} liter
                                    @endif
                                </strong>
                            </p>
                        @endforeach
                    </div>
                @endif
                @if($section === 'kendaraan' && $category === 'bbm')
                    <form method="GET" action="{{ route('assets.index', ['section' => $section]) }}" class="mt-3 flex max-w-full flex-wrap items-end gap-2">
                        <input type="hidden" name="tab" value="bbm">
                        <div class="w-36 shrink-0">
                            <label for="month-filter" class="label">Bulan</label>
                            <select id="month-filter" name="month" class="select !min-h-11 !py-2 !text-sm">
                                <option value="">Semua bulan</option>
                                @foreach(range(1, 12) as $monthNumber)
                                    <option value="{{ $monthNumber }}" @selected($selectedMonth === $monthNumber)>
                                        {{ \Illuminate\Support\Carbon::createFromDate(2000, $monthNumber, 1)->locale('id')->translatedFormat('F') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="w-32 shrink-0">
                            <label for="year-filter" class="label">Tahun</label>
                            <select id="year-filter" name="year" class="select !min-h-11 !py-2 !text-sm">
                                <option value="">Semua tahun</option>
                                @foreach($fuelYears as $fuelYear)
                                    <option value="{{ $fuelYear }}" @selected($selectedYear === $fuelYear)>{{ $fuelYear }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn-secondary whitespace-nowrap !min-h-11 !px-4 !text-sm">Tampilkan</button>
                        @if($selectedMonth !== null || $selectedYear !== null)
                            <a href="{{ route('assets.index', ['section' => $section, 'tab' => $category]) }}" class="btn-secondary whitespace-nowrap !min-h-11 !px-4 !text-sm">Hapus filter</a>
                        @endif
                    </form>
                @endif
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <a href="{{ route('assets.export', array_filter(['section' => $section, 'tab' => $category, 'month' => $selectedMonth, 'year' => $selectedYear, 'vehicle_type' => $selectedVehicleType ?? null], fn ($v) => $v !== null && $v !== '')) }}" class="btn-secondary !min-h-11 !px-4 !text-sm">Excel</a>
                <a href="{{ route('assets.pdf', array_filter(['section' => $section, 'tab' => $category, 'month' => $selectedMonth, 'year' => $selectedYear, 'vehicle_type' => $selectedVehicleType ?? null], fn ($v) => $v !== null && $v !== '')) }}" class="btn-secondary !min-h-11 !px-4 !text-sm">Unduh PDF</a>
            </div>
        </div>

        @if($section === 'kendaraan' && $category === 'pajak')
            <div class="border-b border-slate-100 px-6 py-4">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Filter Jenis Kendaraan</p>
                </div>
                <p class="mt-2 text-xs text-slate-500">Pilih jenis kendaraan, lalu klik <strong>Tampilkan</strong>.</p>
                <form method="GET" action="{{ route('assets.index', ['section' => $section]) }}" class="mt-3 flex flex-wrap items-end gap-2">
                    <input type="hidden" name="tab" value="pajak">
                    @if($selectedMonth !== null)
                        <input type="hidden" name="month" value="{{ $selectedMonth }}">
                    @endif
                    @if($selectedYear !== null)
                        <input type="hidden" name="year" value="{{ $selectedYear }}">
                    @endif
                    <div class="w-40">
                        <label for="pajak_vehicle_type_filter" class="label">Pilih Jenis</label>
                        <select id="pajak_vehicle_type_filter" name="vehicle_type" class="select !min-h-10 !py-2 !text-sm" autocomplete="off" data-selected-type="{{ $selectedVehicleType ?? 'R2' }}">
                            @foreach(['R2', 'R3', 'R4', 'R6'] as $type)
                                <option value="{{ $type }}" @selected(($selectedVehicleType ?? 'R2') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn-primary !min-h-10 !px-4 !text-sm">Tampilkan</button>
                </form>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach(['R2', 'R3', 'R4', 'R6'] as $type)
                        @php($isActiveType = ($selectedVehicleType ?? 'R2') === $type)
                        <form method="GET" action="{{ route('assets.index', ['section' => $section]) }}">
                            <input type="hidden" name="tab" value="pajak">
                            <input type="hidden" name="vehicle_type" value="{{ $type }}">
                            @if($selectedMonth !== null)
                                <input type="hidden" name="month" value="{{ $selectedMonth }}">
                            @endif
                            @if($selectedYear !== null)
                                <input type="hidden" name="year" value="{{ $selectedYear }}">
                            @endif
                            <button type="submit"
                               class="inline-flex min-h-9 items-center gap-2 rounded-xl border px-4 text-xs font-semibold transition {{ $isActiveType ? 'border-emerald-500 bg-emerald-50 text-emerald-800 shadow-sm ring-2 ring-emerald-200' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50' }}"
                               @if($isActiveType) aria-current="true" @endif>
                                <span>{{ $type }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-slate-500">Sedang ditampilkan: <strong class="text-emerald-700">{{ $selectedVehicleType ?? 'R2' }}</strong>.</p>

                </form>

                @if($canManage)
                    <div class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">Atur Anggaran Pajak per Jenis Kendaraan</h3>
                                <p class="text-xs text-slate-500">Masukkan nominal anggaran untuk jenis kendaraan yang dipilih. Nominal ini dipakai pada perhitungan sisa anggaran.</p>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('assets.pajak-budget.store') }}" class="mt-3 grid gap-3 sm:grid-cols-[160px_minmax(0,1fr)_auto] sm:items-end" id="pajak-budget-form">
                            @csrf
                            <div>
                                <label for="budget_vehicle_type" class="label">Jenis Kendaraan <span class="text-rose-500">*</span></label>
                                <select id="budget_vehicle_type" name="vehicle_type" required class="select @error('vehicle_type') !border-rose-400 @enderror" autocomplete="off" data-selected-type="{{ $selectedVehicleType ?? 'R2' }}">
                                    @foreach(['R2', 'R3', 'R4', 'R6'] as $type)
                                        <option value="{{ $type }}" @selected(old('vehicle_type', $selectedVehicleType ?? 'R2') === $type)>{{ $type }}</option>
                                    @endforeach
                                </select>
                                @error('vehicle_type')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="budget_amount" class="label">Nominal Anggaran (Rp) <span class="text-rose-500">*</span></label>
                                <input id="budget_amount" name="amount" type="text" inputmode="decimal" data-money-input required
                                       value="{{ old('amount', isset($pajakBudgets[$selectedVehicleType ?? 'R2']) ? number_format((float) $pajakBudgets[$selectedVehicleType ?? 'R2'], 0, ',', '.') : '') }}"
                                       placeholder="Contoh: 100.000.000"
                                       class="input @error('amount') !border-rose-400 @enderror">
                                @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <button type="submit" class="btn-primary w-full sm:w-auto">Simpan Anggaran</button>
                            </div>
                        </form>
                        <script>
                            (function () {
                                const budgets = @json($pajakBudgets ?? []);
                                const typeSelect = document.getElementById('budget_vehicle_type');
                                const amountInput = document.getElementById('budget_amount');
                                const filterSelect = document.getElementById('pajak_vehicle_type_filter');
                                const selectedType = @json($selectedVehicleType ?? 'R2');

                                // Paksa select mengikuti jenis aktif dari server (mencegah browser restore nilai lama).
                                if (filterSelect) filterSelect.value = selectedType;
                                if (typeSelect) typeSelect.value = selectedType;

                                if (!typeSelect || !amountInput) return;
                                const format = (value) => {
                                    const n = Number(value || 0);
                                    return new Intl.NumberFormat('id-ID').format(n);
                                };
                                const syncAmount = (type) => {
                                    if (Object.prototype.hasOwnProperty.call(budgets, type)) {
                                        amountInput.value = format(budgets[type]);
                                    }
                                };
                                syncAmount(typeSelect.value);
                                typeSelect.addEventListener('change', function () {
                                    syncAmount(this.value);
                                });
                            })();
                        </script>
                    </div>
                @endif
            </div>
        @endif

        @if($pajakBudget)
            @php($sisaDana = (float) $pajakBudget['remaining'])
            <div class="border-b border-slate-100 bg-slate-50/60 px-6 py-5">
                <div class="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                    <h3 class="text-sm font-extrabold uppercase tracking-wide text-slate-700">Ringkasan Dana Pajak {{ $selectedVehicleType ? '· '.$selectedVehicleType : '' }}</h3>
                    <p class="text-xs text-slate-500">Sisa anggaran = Total anggaran {{ $selectedVehicleType ?? '' }} dikurangi total pajak yang digunakan (pajak tahunan + pajak 5 tahunan).</p>
                </div>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Anggaran{{ $selectedVehicleType ? ' '.$selectedVehicleType : '' }}</p>
                        <p class="mt-1 whitespace-nowrap text-base font-extrabold text-slate-900">Rp{{ number_format((float) $pajakBudget['income'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Pajak Tahunan</p>
                        <p class="mt-1 whitespace-nowrap text-base font-extrabold text-slate-900">Rp{{ number_format((float) $pajakBudget['annual'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Pajak 5 Tahunan</p>
                        <p class="mt-1 whitespace-nowrap text-base font-extrabold text-slate-900">Rp{{ number_format((float) $pajakBudget['five_year'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Total Anggaran yang Digunakan</p>
                        <p class="mt-1 whitespace-nowrap text-base font-extrabold text-amber-900">Rp{{ number_format((float) $pajakBudget['tax_total'], 0, ',', '.') }}</p>
                        <p class="mt-1 text-[11px] text-amber-700">Pajak tahunan + pajak 5 tahunan</p>
                    </div>
                    <div class="rounded-xl border p-4 {{ $sisaDana < 0 ? 'border-rose-200 bg-rose-50' : 'border-emerald-200 bg-emerald-50' }}">
                        <p class="text-[11px] font-semibold uppercase tracking-wide {{ $sisaDana < 0 ? 'text-rose-700' : 'text-emerald-700' }}">Sisa Anggaran</p>
                        <p class="mt-1 whitespace-nowrap text-base font-extrabold {{ $sisaDana < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                            {{ $sisaDana < 0 ? '-Rp'.number_format(abs($sisaDana), 0, ',', '.') : 'Rp'.number_format($sisaDana, 0, ',', '.') }}
                        </p>
                        <p class="mt-1 text-[11px] {{ $sisaDana < 0 ? 'text-rose-700' : 'text-emerald-700' }}">Total anggaran dikurangi total digunakan</p>
                    </div>
                </div>
            </div>
        @endif

        @if($section === 'kendaraan' && $category === 'pajak')
            @foreach($pajakSections as $pajakSection)
                @include('assets._pajak-history', [
                    'taxType' => $pajakSection['key'],
                    'records' => $pajakSection['records'],
                    'total' => $pajakSection['total'],
                    'canManage' => $canManage,
                    'section' => $section,
                    'category' => $category,
                ])
            @endforeach

            @if($pajakBudget)
                @php($sisaDanaAkhir = (float) $pajakBudget['remaining'])
                <div class="border-t border-slate-200 bg-slate-50/80 px-6 py-5">
                    <h3 class="text-sm font-extrabold uppercase tracking-wide text-slate-700">Perhitungan Akhir Riwayat{{ $selectedVehicleType ? ' · '.$selectedVehicleType : '' }}</h3>
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full max-w-xl text-sm">
                            <tbody class="divide-y divide-slate-200">
                                <tr>
                                    <td class="py-2 pr-4 text-slate-600">Total Anggaran{{ $selectedVehicleType ? ' ('.$selectedVehicleType.')' : '' }}</td>
                                    <td class="py-2 text-right font-bold text-slate-900">Rp{{ number_format((float) $pajakBudget['income'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="py-2 pr-4 text-slate-600">Total Anggaran yang Digunakan (Pajak Tahunan + 5 Tahunan)</td>
                                    <td class="py-2 text-right font-bold text-amber-700">Rp{{ number_format((float) $pajakBudget['tax_total'], 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="py-2 pr-4 font-semibold text-slate-800">Sisa Anggaran</td>
                                    <td class="py-2 text-right font-extrabold {{ $sisaDanaAkhir < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                        {{ $sisaDanaAkhir < 0 ? '-Rp'.number_format(abs($sisaDanaAkhir), 0, ',', '.') : 'Rp'.number_format($sisaDanaAkhir, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">Sisa Anggaran = Total Anggaran − Total Anggaran yang Digunakan.</p>
                </div>
            @endif
        @else
        @if($records->isNotEmpty())
            <div class="asset-table-scroll max-w-full" tabindex="0" role="region" aria-label="Tabel riwayat aset">
                <p class="px-4 py-2 text-[10px] font-medium text-slate-400 xl:hidden">Geser tabel ke kiri atau kanan jika ada kolom yang belum terlihat.</p>
                <table class="asset-records-table w-full table-fixed text-left text-xs">
                    <colgroup>
                        @if($section === 'kendaraan')
                            @if($category === 'pemeliharaan')
                                <col style="width: {{ $canManage ? '12%' : '14%' }}">
                                <col style="width: {{ $canManage ? '12%' : '13%' }}">
                                <col style="width: {{ $canManage ? '9%' : '10%' }}">
                                <col style="width: 12%">
                                <col style="width: {{ $canManage ? '10%' : '12%' }}">
                                <col style="width: 12%">
                                <col style="width: {{ $canManage ? '10%' : '12%' }}">
                                <col style="width: {{ $canManage ? '14%' : '17%' }}">
                            @else
                                <col style="width: {{ $canManage ? '12%' : '14%' }}">
                                <col style="width: {{ $canManage ? '16%' : '18%' }}">
                                <col style="width: {{ $canManage ? '16%' : '18%' }}">
                                <col style="width: {{ $canManage ? '10%' : '12%' }}">
                                <col style="width: {{ $canManage ? '32%' : '38%' }}">
                            @endif
                        @else
                            <col style="width: {{ $canManage ? '12%' : '14%' }}">
                            <col style="width: {{ $canManage ? '20%' : '22%' }}">
                            <col style="width: {{ $canManage ? '40%' : '44%' }}">
                            <col style="width: {{ $canManage ? '15%' : '20%' }}">
                        @endif
                        @if($canManage)<col style="width: {{ $section === 'kendaraan' && $category === 'pemeliharaan' ? '12%' : ($section === 'kendaraan' ? '14%' : '13%') }}">@endif
                    </colgroup>
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500">
                        <tr>
                            @if($section !== 'kendaraan' || $category !== 'pemeliharaan')
                                <th class="px-2 py-3 sm:px-3">Tanggal</th>
                            @endif
                            @if($section === 'kendaraan')
                                @if($category === 'pemeliharaan')
                                    <th class="px-2 py-3 sm:px-3">Merk</th>
                                    <th class="px-2 py-3 sm:px-3">Plat</th>
                                    <th class="px-2 py-3 sm:px-3">Jenis</th>
                                    <th class="px-2 py-3 sm:px-3">Servis</th>
                                    <th class="px-2 py-3 sm:px-3">Biaya</th>
                                    <th class="px-2 py-3 sm:px-3">Servis</th>
                                    <th class="px-2 py-3 sm:px-3">Biaya</th>
                                    <th class="px-2 py-3 sm:px-3">Catatan</th>
                                @else
                                    <th class="px-2 py-3 sm:px-3">Merk</th>
                                    <th class="px-2 py-3 sm:px-3">Nomor Plat</th>
                                    <th class="px-2 py-3 sm:px-3">Jenis</th>
                                    <th class="px-2 py-3 sm:px-3">Rincian</th>
                                @endif
                            @else
                                <th class="px-2 py-3 sm:px-3">Unit / Lokasi</th>
                                <th class="px-2 py-3 sm:px-3">Rincian Pemeliharaan</th>
                                <th class="px-2 py-3 sm:px-3">Biaya</th>
                            @endif
                            @if($canManage)<th class="px-2 py-3 text-right sm:px-3">Aksi</th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($records as $record)
                            <tr class="align-top">
                                @if($section !== 'kendaraan' || $category !== 'pemeliharaan')
                                    <td class="break-words px-2 py-3 text-xs font-medium text-slate-600 sm:px-3">
                                        {{ $record->activity_date->locale('id')->translatedFormat('d M Y') }}
                                    </td>
                                @endif
                                @if($section === 'kendaraan')
                                    @if($category === 'pemeliharaan')
                                        <td class="break-words px-2 py-3 font-bold text-slate-800 sm:px-3">{{ $record->vehicle_brand ?: '—' }}</td>
                                        <td class="break-words px-2 py-3 font-bold text-slate-800 sm:px-3">{{ $record->license_plate }}</td>
                                        <td class="break-words px-2 py-3 sm:px-3"><span class="badge badge-sky">{{ $record->vehicle_type }}</span></td>
                                        <td class="break-words px-2 py-3 text-xs text-slate-600 sm:px-3">
                                            {{ $record->five_year_tax_due_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}
                                        </td>
                                        <td class="break-words px-2 py-3 text-xs font-semibold text-slate-700 sm:px-3">
                                            {{ $record->five_year_tax_cost !== null ? 'Rp'.number_format((float) $record->five_year_tax_cost, 0, ',', '.') : '—' }}
                                        </td>
                                        <td class="break-words px-2 py-3 text-xs text-slate-600 sm:px-3">
                                            {{ $record->annual_tax_due_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}
                                        </td>
                                        <td class="break-words px-2 py-3 text-xs font-semibold text-slate-700 sm:px-3">
                                            {{ $record->annual_tax_cost !== null ? 'Rp'.number_format((float) $record->annual_tax_cost, 0, ',', '.') : '—' }}
                                        </td>
                                        <td class="break-words whitespace-pre-line px-2 py-3 text-xs text-slate-600 sm:px-3">{{ $record->details ?: '—' }}</td>
                                    @else
                                        <td class="break-words px-2 py-3 font-bold text-slate-800 sm:px-3">{{ $record->vehicle_brand ?: '—' }}</td>
                                        <td class="break-words px-2 py-3 font-bold text-slate-800 sm:px-3">{{ $record->license_plate }}</td>
                                        <td class="break-words px-2 py-3 sm:px-3"><span class="badge badge-sky">{{ $record->vehicle_type }}</span></td>
                                        <td class="break-words px-2 py-3 text-xs text-slate-600 sm:px-3 [overflow-wrap:anywhere]">
                                            <p class="font-bold">{{ number_format((float) $record->liters, 2, ',', '.') }} liter</p>
                                            @php($unitPrice = $record->unit_price ?? ((float) $record->liters > 0 ? round((float) $record->price / (float) $record->liters, 2) : 0))
                                            <p class="mt-1">Harga/liter: Rp{{ number_format((float) $unitPrice, 0, ',', '.') }}</p>
                                            <p class="mt-1 font-bold text-emerald-700">Total: Rp{{ number_format((float) $record->price, 0, ',', '.') }}</p>
                                            @if($record->details)
                                                <p class="mt-1 whitespace-pre-line text-slate-400">{{ $record->details }}</p>
                                            @endif
                                        </td>
                                    @endif
                                @else
                                    <td class="break-words px-2 py-3 font-bold text-slate-800 sm:px-3">{{ $record->item_name }}</td>
                                    <td class="break-words whitespace-pre-line px-2 py-3 text-xs text-slate-600 sm:px-3">{{ $record->details }}</td>
                                    <td class="break-words px-2 py-3 text-xs font-semibold text-slate-700 sm:px-3">
                                        {{ $record->price !== null ? 'Rp'.number_format((float) $record->price, 0, ',', '.') : '—' }}
                                    </td>
                                @endif
                                @if($canManage)
                                    <td class="whitespace-nowrap px-2 py-3 text-right sm:px-3">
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
                class="asset-history-empty"
            />
        @endif
        @endif
    </section>
    @if($section === 'kendaraan' && $canManage && !$isFuelBatch)
        <script>
            const plateInput = document.getElementById('license_plate');
            const vehicleTypeSelect = document.getElementById('vehicle_type');
            const vehicleBrandInput = document.getElementById('vehicle_brand');
            const supportedVehicleTypes = ['R2', 'R3', 'R4', 'R6'];
            const plateSuggestions = document.getElementById('vehicle-plates');
            const savedVehicleOptions = Array.from(document.querySelectorAll('#vehicle-plate-options option'));

            const updateVehicleSuggestions = (clearMismatchedValues = false) => {
                const type = vehicleTypeSelect.value;
                if (!supportedVehicleTypes.includes(type)) {
                    if (vehicleBrandInput) {
                        vehicleBrandInput.removeAttribute('list');
                        if (clearMismatchedValues) vehicleBrandInput.value = '';
                    }
                    plateInput.removeAttribute('list');
                    if (clearMismatchedValues) plateInput.value = '';
                    plateSuggestions.replaceChildren();
                    return;
                }

                const brandOptions = document.getElementById(`vehicle-brands-${type}`);
                if (vehicleBrandInput) vehicleBrandInput.setAttribute('list', brandOptions.id);
                plateInput.setAttribute('list', plateSuggestions.id);
                const vehiclesOfType = savedVehicleOptions.filter(({ dataset }) => dataset.vehicleType === type);

                if (clearMismatchedValues) {
                    const brands = Array.from(brandOptions.options, ({ value }) => value);
                    if (vehicleBrandInput && !brands.includes(vehicleBrandInput.value)) vehicleBrandInput.value = '';
                }

                const selectedBrand = vehicleBrandInput?.value.trim();
                const matchingVehicles = vehiclesOfType.filter(({ dataset }) => !selectedBrand || dataset.vehicleBrand === selectedBrand);
                if (clearMismatchedValues && plateInput.value && !matchingVehicles.some(({ value }) => value === plateInput.value)) {
                    plateInput.value = '';
                }

                plateSuggestions.replaceChildren(...matchingVehicles.map((option) => option.cloneNode(true)));
            };

            const applyVehicleDetails = () => {
                const option = savedVehicleOptions.find(({ value }) => value === plateInput.value);
                if (!option) return;

                if (vehicleBrandInput) vehicleBrandInput.value = option.dataset.vehicleBrand;
                vehicleTypeSelect.value = option.dataset.vehicleType;
                updateVehicleSuggestions();
            };

            const clearMismatchedPlate = () => {
                const brand = vehicleBrandInput.value.trim();
                const validPlates = savedVehicleOptions.filter(({ dataset }) =>
                    dataset.vehicleType === vehicleTypeSelect.value
                    && (!brand || dataset.vehicleBrand === brand)
                );
                if (plateInput.value && !validPlates.some(({ value }) => value === plateInput.value)) {
                    plateInput.value = '';
                }
                updateVehicleSuggestions();
            };

            vehicleTypeSelect?.addEventListener('change', () => updateVehicleSuggestions(true));
            vehicleBrandInput?.addEventListener('input', () => updateVehicleSuggestions());
            vehicleBrandInput?.addEventListener('change', clearMismatchedPlate);
            plateInput?.addEventListener('input', applyVehicleDetails);
            plateInput?.addEventListener('change', applyVehicleDetails);
            updateVehicleSuggestions();
        </script>
    @endif
@endsection
