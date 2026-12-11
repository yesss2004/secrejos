<?php

namespace App\Http\Controllers;

use App\Models\AssetRecord;
use App\Models\Vehicle;
use App\Support\ActivityLogger;
use App\Support\ExcelWorkbook;
use App\Support\MoneyInput;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class AssetController extends Controller
{
    private const SECTIONS = [
        'kendaraan' => [
            'label' => 'Kendaraan',
            'categories' => [
                'pemeliharaan' => 'Pemeliharaan',
                'bbm' => 'BBM',
                'pajak' => 'Pajak',
            ],
        ],
        'pemeliharaan-ac' => [
            'label' => 'Pemeliharaan AC',
            'categories' => ['pemeliharaan' => 'Riwayat Pemeliharaan'],
        ],
        'pemeliharaan-pompa-air' => [
            'label' => 'Pemeliharaan Pompa Air',
            'categories' => ['pemeliharaan' => 'Riwayat Pemeliharaan'],
        ],
    ];

    private const VEHICLE_TYPES = ['R2', 'R3', 'R4', 'R6'];

    private const LOCATIONS = [
        'Ruang Sekretariat',
        'Ruang Pendamping',
        'Ruang Kepala Bidang Kedaruratan dan Logistik',
        'Ruang Pusdalops',
        'Ruang Bidang Pencegahan dan Kesiapsiagaan',
        'Ruang Rehab Rekon',
        'Ruang Staff Kedaruratan Logistik',
        'Ruang Record Center',
        'Ruang Sekretaris',
        'Ruang RPU',
        'Ruang TRC',
        'Ruang Kepala Pelaksana',
        'Mushola',
        'Ruang Media Center',
        'Ruang Sekretaris Badan',
        'Ruang Rapat Sisi Timur',
    ];

    private const PUMP_LOCATIONS = [
        'Gambiran',
        'Tegal Turi',
        'Pos 1',
    ];

    public function index(Request $request, string $section): View|RedirectResponse
    {
        $definition = $this->sectionDefinition($section);
        $category = $section === 'kendaraan'
            ? $request->query('tab', 'pemeliharaan')
            : 'pemeliharaan';

        abort_unless(array_key_exists($category, $definition['categories']), 404);
        [$month, $year] = $this->periodFilters($request, $section, $category);

        $recordsQuery = AssetRecord::query()
            ->where('section', $section)
            ->where('category', $category);
        $this->applyPeriodFilters($recordsQuery, $month, $year);
        if ($request->filled('record')) {
            $recordsQuery->whereKey($request->integer('record'));
        }

        $editing = null;
        if ($request->filled('edit')) {
            $editing = (clone $recordsQuery)->find($request->integer('edit'));
            if (! $editing) {
                if ($section === 'kendaraan' && $category === 'pemeliharaan') {
                    return redirect()->route('vehicles.index')
                        ->with('error', 'Data kendaraan telah dipindahkan ke tab Data Kendaraan. Silakan pilih kendaraan dari daftar tersebut.');
                }

                abort(404);
            }
        }

        $records = (clone $recordsQuery)
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $vehicleOptions = Vehicle::query()
            ->orderBy('license_plate')
            ->get(['license_plate', 'vehicle_type', 'vehicle_brand']);
        if ($section === 'kendaraan' && $category === 'bbm') {
            $fuelVehicleOptions = AssetRecord::query()
                ->where('section', 'kendaraan')
                ->where('category', 'bbm')
                ->whereNotNull('license_plate')
                ->whereNotNull('vehicle_type')
                ->whereNotNull('vehicle_brand')
                ->get(['license_plate', 'vehicle_type', 'vehicle_brand']);

            $vehicleOptions = $vehicleOptions
                ->concat($fuelVehicleOptions)
                ->unique(fn ($vehicle) => $vehicle->license_plate.'|'.$vehicle->vehicle_type.'|'.$vehicle->vehicle_brand)
                ->sortBy('license_plate')
                ->values();
        }
        $fuelYears = $section === 'kendaraan' && $category === 'bbm'
            ? AssetRecord::query()
                ->where('section', $section)
                ->where('category', $category)
                ->distinct()
                ->orderByDesc('activity_date')
                ->pluck('activity_date')
                ->map(fn ($date) => Carbon::parse($date)->year)
                ->push(now()->year)
                ->unique()
                ->sortDesc()
                ->values()
            : collect();

        return view('assets.index', [
            'section' => $section,
            'sectionLabel' => $definition['label'],
            'categories' => $definition['categories'],
            'category' => $category,
            'categoryLabel' => $definition['categories'][$category],
            'records' => $records,
            'totals' => $this->assetTotals($section, $category, $month, $year)['items'],
            'selectedMonth' => $month,
            'selectedYear' => $year,
            'fuelYears' => $fuelYears,
            'editing' => $editing,
            'locations' => $section === 'pemeliharaan-pompa-air' ? self::PUMP_LOCATIONS : self::LOCATIONS,
            'vehicleOptions' => $vehicleOptions,
            'canManage' => $request->user()->canManageData(),
        ]);
    }

    public function export(Request $request, string $section): BinaryFileResponse
    {
        $report = $this->reportData($request, $section);

        ActivityLogger::log('exported', 'Mengekspor data aset '.$report['title'].' ke Excel', null, 'download');

        return ExcelWorkbook::download(
            $report['columns'],
            $report['rows'],
            $report['numericColumns'],
            $report['totalRow'],
            'aset-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function print(Request $request, string $section): View
    {
        $report = $this->reportData($request, $section);

        return view('assets.print', $report + [
            'backUrl' => route('assets.index', [
                'section' => $section,
                'tab' => $report['category'],
                'month' => $report['month'],
                'year' => $report['year'],
            ]),
        ]);
    }

    public function pdf(Request $request, string $section): Response
    {
        $report = $this->reportData($request, $section);

        ActivityLogger::log('exported', 'Mengunduh PDF data aset '.$report['title'], null, 'download');

        return Pdf::loadView('assets.pdf', $report)
            ->setPaper('a4', 'landscape')
            ->download(Str::slug($report['title']).'-'.now()->format('Ymd-His').'.pdf');
    }

    public function store(Request $request, string $section): RedirectResponse
    {
        $this->sectionDefinition($section);
        if ($section === 'kendaraan' && $request->input('category') === 'bbm' && $request->has('transactions')) {
            return $this->storeFuelTransactions($request);
        }

        [$category, $validated] = $this->validateRecord($request, $section);

        $record = AssetRecord::create($this->recordValues($section, $category, $validated) + [
            'user_id' => $request->user()->id,
        ]);

        ActivityLogger::log('created', 'Menambahkan data aset '.$this->recordLabel($record), $record);

        return $this->redirectToSection($section, $category)
            ->with('success', 'Data aset berhasil ditambahkan.');
    }

    private function storeFuelTransactions(Request $request): RedirectResponse
    {
        $transactions = $request->input('transactions', []);
        if (is_array($transactions)) {
            foreach ($transactions as $index => $transaction) {
                if (is_array($transaction) && array_key_exists('unit_price', $transaction)) {
                    $transactions[$index]['unit_price'] = MoneyInput::normalize($transaction['unit_price']);
                }
            }
            $request->merge(['transactions' => $transactions]);
        }

        $validated = $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'digits:4', 'min:2000', 'max:'.(now()->year + 1)],
            'transactions' => ['required', 'array', 'min:1', 'max:50'],
            'transactions.*.day' => ['required', 'integer', 'between:1,31'],
            'transactions.*.vehicle_brand' => ['required', 'string', 'max:100'],
            'transactions.*.license_plate' => ['required', 'string', 'max:20'],
            'transactions.*.vehicle_type' => ['required', 'in:'.implode(',', self::VEHICLE_TYPES)],
            'transactions.*.liters' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'transactions.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'transactions.*.details' => ['nullable', 'string', 'max:2000'],
        ], [
            'transactions.max' => 'Maksimal 50 transaksi BBM dalam satu kali simpan.',
            'transactions.*.day.required' => 'Tanggal transaksi wajib diisi.',
            'transactions.*.vehicle_brand.required' => 'Merk kendaraan wajib diisi.',
            'transactions.*.license_plate.required' => 'Nomor plat wajib diisi.',
            'transactions.*.liters.required' => 'Jumlah liter wajib diisi.',
            'transactions.*.unit_price.required' => 'Harga BBM per liter wajib diisi.',
        ]);

        foreach ($validated['transactions'] as $index => $transaction) {
            if (! checkdate((int) $validated['month'], (int) $transaction['day'], (int) $validated['year'])) {
                throw ValidationException::withMessages([
                    "transactions.{$index}.day" => 'Tanggal tersebut tidak tersedia pada bulan dan tahun yang dipilih.',
                ]);
            }

            if ((float) $transaction['liters'] * (float) $transaction['unit_price'] > 9999999999999.99) {
                throw ValidationException::withMessages([
                    "transactions.{$index}.unit_price" => 'Total biaya BBM melebihi batas nilai yang dapat disimpan.',
                ]);
            }
        }

        DB::transaction(function () use ($validated, $request) {
            foreach ($validated['transactions'] as $transaction) {
                $total = round((float) $transaction['liters'] * (float) $transaction['unit_price'], 2);

                AssetRecord::create([
                    'user_id' => $request->user()->id,
                    'section' => 'kendaraan',
                    'category' => 'bbm',
                    'activity_date' => Carbon::createFromDate(
                        (int) $validated['year'],
                        (int) $validated['month'],
                        (int) $transaction['day']
                    )->toDateString(),
                    'vehicle_brand' => $transaction['vehicle_brand'],
                    'license_plate' => $transaction['license_plate'],
                    'vehicle_type' => $transaction['vehicle_type'],
                    'liters' => $transaction['liters'],
                    'unit_price' => $transaction['unit_price'],
                    'price' => $total,
                    'details' => $transaction['details'] ?? null,
                ]);
            }
        });

        $period = Carbon::createFromDate((int) $validated['year'], (int) $validated['month'], 1)
            ->locale('id')
            ->translatedFormat('F Y');
        ActivityLogger::log(
            'created',
            'Menambahkan '.count($validated['transactions']).' transaksi BBM untuk '.$period
        );

        return redirect()
            ->route('assets.index', [
                'section' => 'kendaraan',
                'tab' => 'bbm',
                'month' => $validated['month'],
                'year' => $validated['year'],
            ])
            ->with('success', count($validated['transactions']).' transaksi BBM berhasil disimpan.');
    }

    public function update(Request $request, string $section, AssetRecord $assetRecord): RedirectResponse
    {
        $this->sectionDefinition($section);
        [$category, $validated] = $this->validateRecord($request, $section, $assetRecord);
        abort_unless($assetRecord->section === $section && $assetRecord->category === $category, 404);

        $assetRecord->update($this->recordValues($section, $category, $validated, $assetRecord));
        ActivityLogger::log('updated', 'Memperbarui data aset '.$this->recordLabel($assetRecord), $assetRecord);

        return $this->redirectToSection($section, $category)
            ->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroy(string $section, int $assetRecord): RedirectResponse
    {
        $this->sectionDefinition($section);
        $record = AssetRecord::query()
            ->whereKey($assetRecord)
            ->where('section', $section)
            ->first();

        if (! $record) {
            return redirect()->back()
                ->with('error', 'Data aset ini sudah tidak ditemukan atau telah dihapus.');
        }

        $category = $record->category;
        $label = $this->recordLabel($record);
        $record->delete();

        ActivityLogger::log('deleted', 'Menghapus data aset '.$label);

        return $this->redirectToSection($section, $category)
            ->with('success', 'Data aset berhasil dihapus.');
    }

    private function sectionDefinition(string $section): array
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        return self::SECTIONS[$section];
    }

    private function reportData(Request $request, string $section): array
    {
        $definition = $this->sectionDefinition($section);
        $category = $section === 'kendaraan'
            ? $request->query('tab', 'pemeliharaan')
            : 'pemeliharaan';

        abort_unless(array_key_exists($category, $definition['categories']), 404);
        [$month, $year] = $this->periodFilters($request, $section, $category);

        $recordsQuery = AssetRecord::query()
            ->where('section', $section)
            ->where('category', $category);
        $this->applyPeriodFilters($recordsQuery, $month, $year);
        $records = $recordsQuery
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get();

        if ($section === 'kendaraan' && $category === 'pemeliharaan') {
            $columns = ['Merk', 'Nomor Plat', 'Jenis', 'Tanggal Servis', 'Biaya Servis (Rp)', 'Tanggal Servis', 'Biaya Servis (Rp)', 'Catatan'];
            $totalFieldsByColumn = [4 => 'five_year_tax_cost', 6 => 'annual_tax_cost'];
            $numericColumns = array_keys($totalFieldsByColumn);
            $rows = $records->map(fn (AssetRecord $record) => [
                $record->vehicle_brand,
                $record->license_plate,
                $record->vehicle_type,
                $record->five_year_tax_due_date?->format('d/m/Y'),
                $record->five_year_tax_cost,
                $record->annual_tax_due_date?->format('d/m/Y'),
                $record->annual_tax_cost,
                $record->details,
            ])->all();
        } elseif ($section === 'kendaraan' && $category === 'bbm') {
            $columns = ['Tanggal', 'Merk', 'Nomor Plat', 'Jenis', 'Liter', 'Harga/Liter (Rp)', 'Total BBM (Rp)', 'Catatan'];
            $totalFieldsByColumn = [4 => 'liters', 6 => 'price'];
            $numericColumns = [4, 5, 6];
            $rows = $records->map(fn (AssetRecord $record) => [
                $record->activity_date?->format('d/m/Y'),
                $record->vehicle_brand,
                $record->license_plate,
                $record->vehicle_type,
                $record->liters,
                $record->unit_price ?? ($record->liters > 0 ? round((float) $record->price / (float) $record->liters, 2) : null),
                $record->price,
                $record->details,
            ])->all();
        } elseif ($section === 'kendaraan' && $category === 'pajak') {
            $columns = ['Tanggal', 'Merk', 'Nomor Plat', 'Jenis', 'Pajak Tahunan (Rp)', 'Catatan'];
            $totalFieldsByColumn = [4 => 'annual_tax'];
            $numericColumns = array_keys($totalFieldsByColumn);
            $rows = $records->map(fn (AssetRecord $record) => [
                $record->activity_date?->format('d/m/Y'),
                $record->vehicle_brand,
                $record->license_plate,
                $record->vehicle_type,
                $record->annual_tax,
                $record->details,
            ])->all();
        } else {
            $columns = ['Tanggal', 'Unit / Lokasi', 'Rincian Pemeliharaan', 'Biaya (Rp)'];
            $totalFieldsByColumn = [3 => 'price'];
            $numericColumns = array_keys($totalFieldsByColumn);
            $rows = $records->map(fn (AssetRecord $record) => [
                $record->activity_date?->format('d/m/Y'),
                $record->item_name,
                $record->details,
                $record->price,
            ])->all();
        }

        $summary = $this->assetTotals($section, $category, $month, $year);
        $totalRow = array_fill(0, count($columns), null);
        $totalRow[0] = 'TOTAL ('.$summary['count'].' data)';
        foreach ($totalFieldsByColumn as $column => $field) {
            $totalRow[$column] = $summary['values'][$field];
        }

        $title = 'Riwayat '.$definition['label'].($section === 'kendaraan' ? ' - '.$definition['categories'][$category] : '');
        if ($month !== null) {
            $title .= ' - '.Carbon::createFromDate($year ?? now()->year, $month, 1)->locale('id')->translatedFormat('F');
        }
        if ($year !== null) {
            $title .= ' '.$year;
        }

        return [
            'title' => $title,
            'category' => $category,
            'month' => $month,
            'year' => $year,
            'columns' => $columns,
            'rows' => $rows,
            'numericColumns' => $numericColumns,
            'totalRow' => $totalRow,
            'totals' => $summary['items'],
        ];
    }

    private function assetTotals(string $section, string $category, ?int $month = null, ?int $year = null): array
    {
        $fields = match (true) {
            $section === 'kendaraan' && $category === 'pemeliharaan' => [
                'five_year_tax_cost' => ['label' => 'Total Biaya Servis', 'format' => 'currency'],
                'annual_tax_cost' => ['label' => 'Total Biaya Servis', 'format' => 'currency'],
            ],
            $section === 'kendaraan' && $category === 'bbm' => [
                'liters' => ['label' => 'Total Liter', 'format' => 'liters'],
                'price' => ['label' => 'Total Biaya BBM', 'format' => 'currency'],
            ],
            $section === 'kendaraan' && $category === 'pajak' => [
                'annual_tax' => ['label' => 'Total Pajak Tahunan', 'format' => 'currency'],
            ],
            default => [
                'price' => ['label' => 'Total Biaya Pemeliharaan', 'format' => 'currency'],
            ],
        };

        $selects = ['COUNT(*) AS data_count'];
        foreach (array_keys($fields) as $field) {
            $selects[] = 'COALESCE(SUM('.$field.'), 0) AS sum_'.$field;
        }

        $query = AssetRecord::query()
            ->where('section', $section)
            ->where('category', $category);
        $this->applyPeriodFilters($query, $month, $year);
        $summary = $query->selectRaw(implode(', ', $selects))->first();

        $values = [];
        $items = [];
        foreach ($fields as $field => $definition) {
            $values[$field] = $summary->{'sum_'.$field};
            $items[] = $definition + ['value' => $values[$field]];
        }

        return [
            'count' => (int) $summary->data_count,
            'values' => $values,
            'items' => $items,
        ];
    }

    private function validateRecord(Request $request, string $section, ?AssetRecord $editing = null): array
    {
        $definition = $this->sectionDefinition($section);
        $category = $section === 'kendaraan'
            ? $request->input('category')
            : 'pemeliharaan';

        abort_unless(array_key_exists($category, $definition['categories']), 404);

        foreach (['price', 'unit_price', 'annual_tax', 'five_year_tax_cost', 'annual_tax_cost'] as $field) {
            if ($request->exists($field)) {
                $request->merge([$field => MoneyInput::normalize($request->input($field))]);
            }
        }

        $isVehicleMaintenance = $section === 'kendaraan' && $category === 'pemeliharaan';
        $rules = [
            'activity_date' => $isVehicleMaintenance ? ['nullable', 'date'] : ['required', 'date'],
        ];

        if ($section === 'kendaraan') {
            $rules += [
                'license_plate' => ['required', 'string', 'max:20'],
                'vehicle_type' => ['required', 'in:'.implode(',', self::VEHICLE_TYPES)],
                'vehicle_brand' => ['required', 'string', 'max:100'],
            ];

            if ($category === 'pemeliharaan') {
                $rules += [
                    'five_year_tax_due_date' => ['nullable', 'date'],
                    'five_year_tax_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
                    'annual_tax_due_date' => ['nullable', 'date'],
                    'annual_tax_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
                    'details' => ['nullable', 'string', 'max:2000'],
                ];
            } elseif ($category === 'bbm') {
                $rules += [
                    'liters' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
                    'unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
                    'details' => ['nullable', 'string', 'max:2000'],
                ];
            } else {
                $rules += [
                    'annual_tax' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
                    'details' => ['nullable', 'string', 'max:2000'],
                ];
            }
        } else {
            $locations = $section === 'pemeliharaan-pompa-air'
                ? self::PUMP_LOCATIONS
                : self::LOCATIONS;
            if ($editing?->item_name && ! in_array($editing->item_name, $locations, true)) {
                $locations[] = $editing->item_name;
            }

            $rules += [
                'item_name' => ['required', 'string', 'max:160', Rule::in($locations)],
                'details' => ['required', 'string', 'max:2000'],
                'price' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            ];
        }

        $validated = $request->validate($rules);
        if ($section === 'kendaraan' && $category === 'bbm'
            && (float) $validated['liters'] * (float) $validated['unit_price'] > 9999999999999.99) {
            throw ValidationException::withMessages([
                'unit_price' => 'Total biaya BBM melebihi batas nilai yang dapat disimpan.',
            ]);
        }

        return [$category, $validated];
    }

    private function recordValues(string $section, string $category, array $validated, ?AssetRecord $editing = null): array
    {
        $fuelTotal = $section === 'kendaraan' && $category === 'bbm'
            ? round((float) $validated['liters'] * (float) $validated['unit_price'], 2)
            : null;

        return [
            'section' => $section,
            'category' => $category,
            'activity_date' => $validated['activity_date'] ?? $editing?->activity_date?->toDateString() ?? today()->toDateString(),
            'license_plate' => $validated['license_plate'] ?? null,
            'vehicle_type' => $validated['vehicle_type'] ?? null,
            'vehicle_brand' => $validated['vehicle_brand'] ?? null,
            'item_name' => $validated['item_name'] ?? null,
            'details' => $validated['details'] ?? null,
            'liters' => $validated['liters'] ?? null,
            'unit_price' => $section === 'kendaraan' && $category === 'bbm' ? $validated['unit_price'] : null,
            'price' => $fuelTotal ?? ($validated['price'] ?? null),
            'annual_tax' => $validated['annual_tax'] ?? null,
            'five_year_tax_due_date' => $validated['five_year_tax_due_date'] ?? null,
            'five_year_tax_cost' => $validated['five_year_tax_cost'] ?? null,
            'annual_tax_due_date' => $validated['annual_tax_due_date'] ?? null,
            'annual_tax_cost' => $validated['annual_tax_cost'] ?? null,
        ];
    }

    private function periodFilters(Request $request, string $section, string $category): array
    {
        if ($section !== 'kendaraan' || $category !== 'bbm') {
            return [null, null];
        }

        $filters = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'digits:4', 'min:2000', 'max:'.(now()->year + 1)],
        ]);

        return [
            isset($filters['month']) ? (int) $filters['month'] : null,
            isset($filters['year']) ? (int) $filters['year'] : null,
        ];
    }

    private function applyPeriodFilters(Builder $query, ?int $month, ?int $year): void
    {
        if ($month !== null) {
            $query->whereMonth('activity_date', $month);
        }
        if ($year !== null) {
            $query->whereYear('activity_date', $year);
        }
    }

    private function recordLabel(AssetRecord $record): string
    {
        return $record->license_plate
            ? '"'.$record->license_plate.'" ('.strtoupper($record->category).')'
            : '"'.$record->item_name.'" - '.$record->section;
    }

    private function redirectToSection(string $section, string $category): RedirectResponse
    {
        return redirect()->route('assets.index', [
            'section' => $section,
            'tab' => $category,
        ]);
    }
}
