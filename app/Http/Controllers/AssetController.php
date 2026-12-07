<?php

namespace App\Http\Controllers;

use App\Models\AssetRecord;
use App\Models\Vehicle;
use App\Support\ActivityLogger;
use App\Support\MoneyInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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

    public function index(Request $request, string $section): View|RedirectResponse
    {
        $definition = $this->sectionDefinition($section);
        $category = $section === 'kendaraan'
            ? $request->query('tab', 'pemeliharaan')
            : 'pemeliharaan';

        abort_unless(array_key_exists($category, $definition['categories']), 404);

        $recordsQuery = AssetRecord::query()
            ->where('section', $section)
            ->where('category', $category);
        if ($request->filled('record')) {
            $recordsQuery->whereKey($request->integer('record'));
        }

        $editing = null;
        if ($request->filled('edit')) {
            $editing = (clone $recordsQuery)->find($request->integer('edit'));
            if (!$editing) {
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

        return view('assets.index', [
            'section' => $section,
            'sectionLabel' => $definition['label'],
            'categories' => $definition['categories'],
            'category' => $category,
            'categoryLabel' => $definition['categories'][$category],
            'records' => $records,
            'editing' => $editing,
            'locations' => self::LOCATIONS,
            'vehicleOptions' => $vehicleOptions,
            'canManage' => $request->user()->canManageData(),
        ]);
    }

    public function store(Request $request, string $section): RedirectResponse
    {
        $this->sectionDefinition($section);
        [$category, $validated] = $this->validateRecord($request, $section);

        $record = AssetRecord::create($this->recordValues($section, $category, $validated) + [
            'user_id' => $request->user()->id,
        ]);

        ActivityLogger::log('created', 'Menambahkan data aset '.$this->recordLabel($record), $record);

        return $this->redirectToSection($section, $category)
            ->with('success', 'Data aset berhasil ditambahkan.');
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

    public function destroy(string $section, AssetRecord $assetRecord): RedirectResponse
    {
        $this->sectionDefinition($section);
        abort_unless($assetRecord->section === $section, 404);

        $category = $assetRecord->category;
        $label = $this->recordLabel($assetRecord);
        $assetRecord->delete();

        ActivityLogger::log('deleted', 'Menghapus data aset '.$label);

        return $this->redirectToSection($section, $category)
            ->with('success', 'Data aset berhasil dihapus.');
    }

    private function sectionDefinition(string $section): array
    {
        abort_unless(isset(self::SECTIONS[$section]), 404);

        return self::SECTIONS[$section];
    }

    private function validateRecord(Request $request, string $section, ?AssetRecord $editing = null): array
    {
        $definition = $this->sectionDefinition($section);
        $category = $section === 'kendaraan'
            ? $request->input('category')
            : 'pemeliharaan';

        abort_unless(array_key_exists($category, $definition['categories']), 404);

        foreach (['price', 'annual_tax', 'five_year_tax_cost', 'annual_tax_cost'] as $field) {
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
                ];
            } elseif ($category === 'bbm') {
                $rules += [
                    'liters' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
                    'price' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
                    'details' => ['nullable', 'string', 'max:2000'],
                ];
            } else {
                $rules += [
                    'annual_tax' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
                    'details' => ['nullable', 'string', 'max:2000'],
                ];
            }
        } else {
            $locations = self::LOCATIONS;
            if ($editing?->item_name && ! in_array($editing->item_name, $locations, true)) {
                $locations[] = $editing->item_name;
            }

            $rules += [
                'item_name' => ['required', 'string', 'max:160', Rule::in($locations)],
                'details' => ['required', 'string', 'max:2000'],
                'price' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            ];
        }

        return [$category, $request->validate($rules)];
    }

    private function recordValues(string $section, string $category, array $validated, ?AssetRecord $editing = null): array
    {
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
            'price' => $validated['price'] ?? null,
            'annual_tax' => $validated['annual_tax'] ?? null,
            'five_year_tax_due_date' => $validated['five_year_tax_due_date'] ?? null,
            'five_year_tax_cost' => $validated['five_year_tax_cost'] ?? null,
            'annual_tax_due_date' => $validated['annual_tax_due_date'] ?? null,
            'annual_tax_cost' => $validated['annual_tax_cost'] ?? null,
        ];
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
