<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Support\ActivityLogger;
use App\Support\ExcelWorkbook;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VehicleController extends Controller
{
    private const VEHICLE_TYPES = ['R2', 'R3', 'R4', 'R6'];

    public function index(Request $request): View
    {
        $editing = $request->filled('edit')
            ? Vehicle::query()->findOrFail($request->integer('edit'))
            : null;

        return view('assets.vehicles', [
            'editing' => $editing,
            'vehicles' => Vehicle::query()
                ->orderBy('vehicle_type')
                ->orderBy('license_plate')
                ->paginate(15)
                ->withQueryString(),
            'canManage' => $request->user()->canManageData(),
            'categories' => [
                'pemeliharaan' => 'Pemeliharaan',
                'bbm' => 'BBM',
                'pajak' => 'Pajak',
            ],
        ]);
    }

    public function export(): BinaryFileResponse
    {
        $vehicles = Vehicle::query()
            ->orderBy('vehicle_type')
            ->orderBy('license_plate')
            ->get();
        $totalRow = ['Jumlah Kendaraan: '.$vehicles->count(), null, null, null];

        ActivityLogger::log('exported', 'Mengekspor daftar data kendaraan ke Excel', null, 'download');

        return ExcelWorkbook::download(
            ['No', 'Jenis', 'Merk', 'Nomor Plat'],
            $vehicles->values()->map(fn (Vehicle $vehicle, int $index) => [
                $index + 1,
                $vehicle->vehicle_type,
                $vehicle->vehicle_brand,
                $vehicle->license_plate,
            ])->all(),
            [0],
            $totalRow,
            'data-kendaraan-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function print(): View
    {
        $vehicles = Vehicle::query()
            ->orderBy('vehicle_type')
            ->orderBy('license_plate')
            ->get();

        return view('assets.vehicles-print-select', compact('vehicles'));
    }

    public function printSelected(Request $request): View
    {
        $validated = $request->validate([
            'vehicles' => ['required', 'array', 'min:1'],
            'vehicles.*' => ['required', 'integer', 'distinct', 'exists:vehicles,id'],
        ]);

        $vehicles = Vehicle::query()
            ->whereIn('id', $validated['vehicles'])
            ->orderBy('vehicle_type')
            ->orderBy('license_plate')
            ->get();

        return $this->vehiclePrintView($vehicles);
    }

    public function printAll(): View
    {
        return $this->vehiclePrintView(
            Vehicle::query()
                ->orderBy('vehicle_type')
                ->orderBy('license_plate')
                ->get()
        );
    }

    private function vehiclePrintView(Collection $vehicles): View
    {
        return view('assets.print', [
            'title' => 'Daftar Kendaraan',
            'columns' => ['No', 'Jenis', 'Merk', 'Nomor Plat'],
            'rows' => $vehicles->values()->map(fn (Vehicle $vehicle, int $index) => [
                $index + 1,
                $vehicle->vehicle_type,
                $vehicle->vehicle_brand,
                $vehicle->license_plate,
            ])->all(),
            'totalRow' => ['Jumlah Kendaraan: '.$vehicles->count(), null, null, null],
            'backUrl' => route('vehicles.index'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'license_plate' => ['required', 'string', 'max:20', 'unique:vehicles,license_plate'],
            'vehicle_type' => ['required', Rule::in(self::VEHICLE_TYPES)],
            'vehicle_brand' => ['required', 'string', 'max:100'],
        ]);

        $vehicle = Vehicle::create($validated + ['user_id' => $request->user()->id]);
        ActivityLogger::log(
            'created',
            'Menambahkan data kendaraan "'.$vehicle->license_plate.'" ('.$vehicle->vehicle_type.')',
            $vehicle
        );

        return redirect()->route('vehicles.index')
            ->with('success', 'Data kendaraan berhasil ditambahkan.');
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validate([
            'license_plate' => [
                'required',
                'string',
                'max:20',
                Rule::unique('vehicles', 'license_plate')->ignore($vehicle->id),
            ],
            'vehicle_type' => ['required', Rule::in(self::VEHICLE_TYPES)],
            'vehicle_brand' => ['required', 'string', 'max:100'],
        ]);

        $vehicle->update($validated);
        ActivityLogger::log(
            'updated',
            'Memperbarui data kendaraan "'.$vehicle->license_plate.'" ('.$vehicle->vehicle_type.')',
            $vehicle
        );

        return redirect()->route('vehicles.index')
            ->with('success', 'Data kendaraan berhasil diperbarui.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        $description = 'Menghapus data kendaraan "'.$vehicle->license_plate.'" ('.$vehicle->vehicle_type.')';
        $vehicle->delete();
        ActivityLogger::log('deleted', $description);

        return redirect()->route('vehicles.index')
            ->with('success', 'Data kendaraan berhasil dihapus.');
    }

}
