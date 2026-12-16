<?php

namespace App\Http\Controllers;

use App\Models\AssetRecord;
use App\Models\Vehicle;
use App\Models\VehicleTaxBudget;
use App\Support\ActivityLogger;
use App\Support\ExcelWorkbook;
use App\Support\MoneyInput;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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

    private const PAJAK_BUDGETS = [
        'R2' => 100000000.0,
        'R3' => 100000000.0,
        'R4' => 100000000.0,
        'R6' => 100000000.0,
    ];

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
        $vehicleType = $this->selectedVehicleType($request, $section, $category);

        $recordsQuery = AssetRecord::query()
            ->where('section', $section)
            ->where('category', $category);
        $this->applyPeriodFilters($recordsQuery, $month, $year);
        $this->applyVehicleTypeFilter($recordsQuery, $section, $category, $vehicleType);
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
        $pajakSections = $section === 'kendaraan' && $category === 'pajak'
            ? $this->pajakHistorySections($request, $section, $month, $year, $vehicleType)
            : [];
        $pajakBudget = $section === 'kendaraan' && $category === 'pajak'
            ? $this->pajakBudgetSummary($section, $category, $month, $year, $vehicleType)
            : null;
        $pajakBudgets = $section === 'kendaraan' && $category === 'pajak'
            ? $this->pajakBudgetAmounts()
            : [];

        return view('assets.index', [
            'section' => $section,
            'sectionLabel' => $definition['label'],
            'categories' => $definition['categories'],
            'category' => $category,
            'categoryLabel' => $definition['categories'][$category],
            'records' => $records,
            'totals' => $this->assetTotals($section, $category, $month, $year, $vehicleType)['items'],
            'selectedMonth' => $month,
            'selectedYear' => $year,
            'selectedVehicleType' => $vehicleType,
            'fuelYears' => $fuelYears,
            'pajakSections' => $pajakSections,
            'pajakBudget' => $pajakBudget,
            'pajakBudgets' => $pajakBudgets,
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

        if (isset($report['sheets'])) {
            return ExcelWorkbook::downloadSheets(
                $report['sheets'],
                'aset-'.now()->format('Ymd-His').'.xlsx'
            );
        }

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
            'backUrl' => route('assets.index', array_filter([
                'section' => $section,
                'tab' => $report['category'],
                'month' => $report['month'],
                'year' => $report['year'],
                'vehicle_type' => $report['vehicleType'] ?? null,
            ], fn ($value) => $value !== null && $value !== '')),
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

    public function storePajakBudget(Request $request): RedirectResponse
    {
        if ($request->has('amount')) {
            $request->merge(['amount' => MoneyInput::normalize($request->input('amount'))]);
        }

        $validated = $request->validate([
            'vehicle_type' => ['required', Rule::in(self::VEHICLE_TYPES)],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
        ], [
            'vehicle_type.required' => 'Pilih jenis kendaraan.',
            'vehicle_type.in' => 'Jenis kendaraan tidak valid.',
            'amount.required' => 'Nominal anggaran wajib diisi.',
            'amount.numeric' => 'Nominal anggaran harus berupa angka.',
            'amount.min' => 'Nominal anggaran tidak boleh negatif.',
        ]);

        $budget = VehicleTaxBudget::query()->updateOrCreate(
            ['vehicle_type' => $validated['vehicle_type']],
            ['amount' => $validated['amount']]
        );

        ActivityLogger::log(
            'updated',
            'Mengatur anggaran pajak kendaraan '.$budget->vehicle_type.' sebesar Rp'.number_format((float) $budget->amount, 0, ',', '.'),
            $budget
        );

        return redirect()->route('assets.index', [
            'section' => 'kendaraan',
            'tab' => 'pajak',
            'vehicle_type' => $budget->vehicle_type,
        ])->with('success', 'Anggaran pajak '.$budget->vehicle_type.' berhasil disimpan.');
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

        $params = ['section' => $section];
        if ($section === 'kendaraan') {
            $params['tab'] = $category;
            if ($category === 'pajak' && $record->vehicle_type) {
                $params['vehicle_type'] = $record->vehicle_type;
            }
        }

        return redirect()->route('assets.index', $params)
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

        $params = ['section' => $section];
        if ($section === 'kendaraan') {
            $params['tab'] = $category;
            if ($category === 'pajak' && $assetRecord->vehicle_type) {
                $params['vehicle_type'] = $assetRecord->vehicle_type;
            }
        }

        return redirect()->route('assets.index', $params)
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

    private function selectedVehicleType(Request $request, string $section, string $category): ?string
    {
        if ($section !== 'kendaraan' || $category !== 'pajak') {
            return null;
        }

        $raw = $request->input('vehicle_type');
        if ($raw === null || $raw === '') {
            $raw = $request->input('jenis_kendaraan');
        }
        if ($raw === null || $raw === '') {
            $raw = $request->input('type');
        }
        if ($raw === null || $raw === '') {
            $raw = 'R2';
        }

        $type = strtoupper(trim((string) $raw));

        return in_array($type, self::VEHICLE_TYPES, true) ? $type : 'R2';
    }

    private function applyVehicleTypeFilter(Builder $query, string $section, string $category, ?string $vehicleType): void
    {
        if ($section === 'kendaraan' && $category === 'pajak' && $vehicleType !== null) {
            $query->where('vehicle_type', $vehicleType);
        }
    }

    private function pajakHistorySections(Request $request, string $section, ?int $month, ?int $year, ?string $vehicleType = null): array
    {
        $build = function (string $field, string $pageName) use ($request, $section, $month, $year, $vehicleType): array {
            $query = AssetRecord::query()
                ->where('section', $section)
                ->where('category', 'pajak')
                ->where($field, '>', 0);
            $this->applyPeriodFilters($query, $month, $year);
            $this->applyVehicleTypeFilter($query, $section, 'pajak', $vehicleType);
            if ($request->filled('record')) {
                $query->whereKey($request->integer('record'));
            }

            $records = (clone $query)
                ->orderByDesc('activity_date')
                ->orderByDesc('id')
                ->paginate(10, ['*'], $pageName)
                ->withQueryString();

            return [
                'records' => $records,
                'total' => (float) $query->sum($field),
            ];
        };

        return [
            ['key' => 'annual'] + $build('annual_tax', 'annual_page'),
            ['key' => 'five_year'] + $build('five_year_tax_cost', 'five_year_page'),
        ];
    }

    private function pajakReportSections(Collection $records): array
    {
        $annualRecords = $records
            ->filter(fn (AssetRecord $record) => (float) $record->annual_tax > 0)
            ->values();
        $fiveYearRecords = $records
            ->filter(fn (AssetRecord $record) => (float) $record->five_year_tax_cost > 0)
            ->values();

        $sections = [];
        foreach ([
            [
                'name' => 'Pajak Tahunan',
                'title' => 'Pajak Tahunan (1 Tahun)',
                'records' => $annualRecords,
                'amountField' => 'annual_tax',
                'noteField' => 'details',
                'amountColumn' => 'Pajak Tahunan (Rp)',
                'noteColumn' => 'Catatan Pajak 1 Tahun',
            ],
            [
                'name' => 'Pajak 5 Tahunan',
                'title' => 'Pajak 5 Tahunan',
                'records' => $fiveYearRecords,
                'amountField' => 'five_year_tax_cost',
                'noteField' => 'five_year_tax_note',
                'amountColumn' => 'Pajak 5 Tahunan (Rp)',
                'noteColumn' => 'Catatan Pajak 5 Tahunan',
            ],
        ] as $definition) {
            $columns = ['Tanggal', 'Merk', 'Nomor Plat', 'Jenis', $definition['amountColumn'], $definition['noteColumn']];
            $rows = $definition['records']->map(fn (AssetRecord $record) => [
                $record->activity_date?->format('d/m/Y'),
                $record->vehicle_brand,
                $record->license_plate,
                $record->vehicle_type,
                $record->{$definition['amountField']},
                $record->{$definition['noteField']},
            ])->all();

            $totalRow = array_fill(0, count($columns), null);
            $totalRow[0] = 'TOTAL ('.$definition['records']->count().' data)';
            $totalRow[4] = $definition['records']->sum(
                fn (AssetRecord $record) => (float) $record->{$definition['amountField']}
            );

            $sections[] = [
                'name' => $definition['name'],
                'title' => $definition['title'],
                'columns' => $columns,
                'rows' => $rows,
                'numericColumns' => [4],
                'totalRow' => $totalRow,
            ];
        }

        return $sections;
    }

    private function pajakBudgetSummary(string $section, string $category, ?int $month, ?int $year, ?string $vehicleType = null): array
    {
        $summary = $this->assetTotals($section, $category, $month, $year, $vehicleType);
        $annual = (float) ($summary['values']['annual_tax'] ?? 0);
        $fiveYear = (float) ($summary['values']['five_year_tax_cost'] ?? 0);
        $taxTotal = $annual + $fiveYear;
        $income = $this->pajakBudgetAmount($vehicleType);

        return [
            'income' => $income,
            'annual' => $annual,
            'five_year' => $fiveYear,
            'tax_total' => $taxTotal,
            'remaining' => $income - $taxTotal,
            'vehicle_type' => $vehicleType,
        ];
    }

    private function pajakBudgetAmounts(): array
    {
        $defaults = self::PAJAK_BUDGETS;

        try {
            $stored = VehicleTaxBudget::query()
                ->whereIn('vehicle_type', self::VEHICLE_TYPES)
                ->pluck('amount', 'vehicle_type');
        } catch (\Throwable) {
            $stored = collect();
        }

        $amounts = [];
        foreach (self::VEHICLE_TYPES as $type) {
            $amounts[$type] = $stored->has($type)
                ? (float) $stored->get($type)
                : (float) ($defaults[$type] ?? 0);
        }

        return $amounts;
    }

    private function pajakBudgetAmount(?string $vehicleType): float
    {
        $defaults = self::PAJAK_BUDGETS;
        $stored = VehicleTaxBudget::query()
            ->whereIn('vehicle_type', self::VEHICLE_TYPES)
            ->pluck('amount', 'vehicle_type');

        $amountFor = function (string $type) use ($defaults, $stored): float {
            if ($stored->has($type)) {
                return (float) $stored->get($type);
            }

            return (float) ($defaults[$type] ?? 0);
        };

        if ($vehicleType !== null) {
            return $amountFor($vehicleType);
        }

        return (float) collect(self::VEHICLE_TYPES)->sum(fn (string $type) => $amountFor($type));
    }

    private function reportData(Request $request, string $section): array
    {
        $definition = $this->sectionDefinition($section);
        $category = $section === 'kendaraan'
            ? $request->query('tab', 'pemeliharaan')
            : 'pemeliharaan';

        abort_unless(array_key_exists($category, $definition['categories']), 404);
        [$month, $year] = $this->periodFilters($request, $section, $category);
        $vehicleType = $this->selectedVehicleType($request, $section, $category);

        $recordsQuery = AssetRecord::query()
            ->where('section', $section)
            ->where('category', $category);
        $this->applyPeriodFilters($recordsQuery, $month, $year);
        $this->applyVehicleTypeFilter($recordsQuery, $section, $category, $vehicleType);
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
            $sections = $this->pajakReportSections($records);
            $pajakBudget = $this->pajakBudgetSummary($section, $category, $month, $year, $vehicleType);
            $budgetSheet = [
                'name' => 'Ringkasan Dana',
                'columns' => ['Keterangan', 'Jumlah (Rp)'],
                'rows' => array_values(array_filter([
                    $vehicleType ? ['Jenis Kendaraan', $vehicleType] : null,
                    ['Total Anggaran', $pajakBudget['income']],
                    ['Total Pajak Tahunan (Digunakan)', $pajakBudget['annual']],
                    ['Total Pajak 5 Tahunan (Digunakan)', $pajakBudget['five_year']],
                    ['Total Anggaran yang Digunakan (Tahunan + 5 Tahunan)', $pajakBudget['tax_total']],
                    ['Sisa Anggaran', $pajakBudget['remaining']],
                ])),
                'numericColumns' => [1],
                'totalRow' => [],
            ];
            $title = 'Riwayat '.$definition['label'].' - '.$definition['categories'][$category];
            if ($vehicleType !== null) {
                $title .= ' - '.$vehicleType;
            }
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
                'vehicleType' => $vehicleType,
                'columns' => $sections[0]['columns'],
                'rows' => $sections[0]['rows'],
                'numericColumns' => $sections[0]['numericColumns'],
                'totalRow' => $sections[0]['totalRow'],
                'totals' => $this->assetTotals($section, $category, $month, $year, $vehicleType)['items'],
                'sections' => $sections,
                'sheets' => [...$sections, $budgetSheet],
                'pajakBudget' => $pajakBudget,
            ];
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

        $summary = $this->assetTotals($section, $category, $month, $year, $vehicleType);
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
            'vehicleType' => $vehicleType,
            'columns' => $columns,
            'rows' => $rows,
            'numericColumns' => $numericColumns,
            'totalRow' => $totalRow,
            'totals' => $summary['items'],
        ];
    }

    private function assetTotals(string $section, string $category, ?int $month = null, ?int $year = null, ?string $vehicleType = null): array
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
                'five_year_tax_cost' => ['label' => 'Total Pajak 5 Tahunan', 'format' => 'currency'],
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
        $this->applyVehicleTypeFilter($query, $section, $category, $vehicleType);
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
                    'annual_tax' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
                    'five_year_tax_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
                    'details' => ['nullable', 'string', 'max:2000'],
                    'five_year_tax_note' => ['nullable', 'string', 'max:2000'],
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
        if ($section === 'kendaraan' && $category === 'pajak'
            && ($validated['annual_tax'] ?? null) === null
            && ($validated['five_year_tax_cost'] ?? null) === null) {
            throw ValidationException::withMessages([
                'annual_tax' => 'Isi minimal salah satu: pajak tahunan atau pajak 5 tahunan.',
            ]);
        }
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
            'five_year_tax_note' => $validated['five_year_tax_note'] ?? null,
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
