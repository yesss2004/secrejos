<?php

namespace App\Http\Controllers;

use App\Models\AssetRecord;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

    private const VEHICLE_TYPES = ['R2', 'R3', 'R6'];

    public function index(Request $request, string $section): View
    {
        $definition = $this->sectionDefinition($section);
        $category = $section === 'kendaraan'
            ? $request->query('tab', 'pemeliharaan')
            : 'pemeliharaan';

        abort_unless(array_key_exists($category, $definition['categories']), 404);

        $recordsQuery = AssetRecord::query()
            ->where('section', $section)
            ->where('category', $category);

        $editing = null;
        if ($request->filled('edit')) {
            $editing = (clone $recordsQuery)->findOrFail($request->integer('edit'));
        }

        $records = (clone $recordsQuery)
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('assets.index', [
            'section' => $section,
            'sectionLabel' => $definition['label'],
            'categories' => $definition['categories'],
            'category' => $category,
            'categoryLabel' => $definition['categories'][$category],
            'records' => $records,
            'editing' => $editing,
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
        [$category, $validated] = $this->validateRecord($request, $section);
        abort_unless($assetRecord->section === $section && $assetRecord->category === $category, 404);

        $assetRecord->update($this->recordValues($section, $category, $validated));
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

    private function validateRecord(Request $request, string $section): array
    {
        $definition = $this->sectionDefinition($section);
        $category = $section === 'kendaraan'
            ? $request->input('category')
            : 'pemeliharaan';

        abort_unless(array_key_exists($category, $definition['categories']), 404);

        $rules = [
            'activity_date' => ['required', 'date'],
        ];

        if ($section === 'kendaraan') {
            $rules += [
                'license_plate' => ['required', 'string', 'max:20'],
                'vehicle_type' => ['required', 'in:'.implode(',', self::VEHICLE_TYPES)],
            ];

            if ($category === 'pemeliharaan') {
                $rules += [
                    'details' => ['required', 'string', 'max:2000'],
                    'price' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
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
            $rules += [
                'item_name' => ['required', 'string', 'max:160'],
                'details' => ['required', 'string', 'max:2000'],
                'price' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            ];
        }

        return [$category, $request->validate($rules)];
    }

    private function recordValues(string $section, string $category, array $validated): array
    {
        return [
            'section' => $section,
            'category' => $category,
            'activity_date' => $validated['activity_date'],
            'license_plate' => $validated['license_plate'] ?? null,
            'vehicle_type' => $validated['vehicle_type'] ?? null,
            'item_name' => $validated['item_name'] ?? null,
            'details' => $validated['details'] ?? null,
            'liters' => $validated['liters'] ?? null,
            'price' => $validated['price'] ?? null,
            'annual_tax' => $validated['annual_tax'] ?? null,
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
