<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->orderBy('id')->firstOrFail();
        $vehicles = [
            ['R2', 'AB 2757 UH', 'KLX'],
            ['R2', 'AB 2739 UH', 'KLX'],
            ['R2', 'AB 5008 IF', 'KLX'],
            ['R2', 'AB 5007 IF', 'KLX'],
            ['R2', 'AB 2992 IA', 'SMASH'],
            ['R2', 'AB 2679 IF', 'BEAT'],
            ['R2', 'AB 2221 IH', 'RX KING'],
            ['R2', 'AB 2568 IF', 'BEAT'],
            ['R2', 'AB 2046 IF', 'SMASH'],
            ['R3', 'AB 2321 IF', 'VIAR'],
            ['R4', 'AB 8069 AI', 'TRITON'],
            ['R4', 'AB 8014 AI', 'HILUX'],
            ['R4', 'AB 1184 UH', 'APV'],
            ['R4', 'AB 29 A', 'INNOVA'],
            ['R4', 'AB 1242 UH', 'AVANZA'],
            ['R4', 'AB 1332 UH', 'APV'],
            ['R4', 'AB 9047 UA', 'MOBJEN'],
            ['R4', 'AB 9014 UA', 'MOBJEN'],
            ['R4', 'AB 9060 UA', 'MOBJEN'],
            ['R4', 'AB 9053 UA', 'MOBJEN'],
            ['R4', 'AB 9001 AI', 'MOBJEN DARLOG'],
            ['R4', 'AB 8522 AI', 'L300'],
            ['R4', 'AB 8352 UA', 'DR OPS RODA 4 L300'],
            ['R4', 'AB 8415 UA', 'FORD RANGER'],
            ['R6', 'AB 8406 UA', 'TRUK'],
        ];

        // Satu query upsert (bukan 2 query per kendaraan) agar start container cepat
        // pada database remote. Hasilnya sama dengan updateOrCreate sebelumnya.
        Vehicle::upsert(
            array_map(fn (array $vehicle) => [
                'license_plate' => $vehicle[1],
                'user_id' => $admin->id,
                'vehicle_type' => $vehicle[0],
                'vehicle_brand' => $vehicle[2],
            ], $vehicles),
            ['license_plate'],
            ['user_id', 'vehicle_type', 'vehicle_brand']
        );
    }
}
