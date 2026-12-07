<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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
