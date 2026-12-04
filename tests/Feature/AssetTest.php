<?php

namespace Tests\Feature;

use App\Models\AssetRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_menu_and_vehicle_tabs_are_available(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get('/aset/kendaraan')
            ->assertOk()
            ->assertSee('Aset')
            ->assertSee('Pemeliharaan AC')
            ->assertSee('Pemeliharaan Pompa Air')
            ->assertSee('Pemeliharaan')
            ->assertSee('BBM')
            ->assertSee('Pajak')
            ->assertSee('Nomor Plat')
            ->assertSee('Jenis Kendaraan');
    }

    public function test_operator_can_record_vehicle_fuel_and_tax(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->post('/aset/kendaraan', [
            'category' => 'bbm',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R2',
            'activity_date' => '2026-12-01',
            'liters' => '12.5',
            'price' => '250000',
        ])->assertRedirect('/aset/kendaraan?tab=bbm');

        $this->actingAs($operator)->post('/aset/kendaraan', [
            'category' => 'pajak',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R2',
            'activity_date' => '2026-12-02',
            'annual_tax' => '750000',
        ])->assertRedirect('/aset/kendaraan?tab=pajak');

        $fuel = AssetRecord::query()->where('category', 'bbm')->firstOrFail();
        $tax = AssetRecord::query()->where('category', 'pajak')->firstOrFail();

        $this->assertSame('R2', $fuel->vehicle_type);
        $this->assertSame('12.50', $fuel->liters);
        $this->assertSame('250000.00', $fuel->price);
        $this->assertSame('750000.00', $tax->annual_tax);

        $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=bbm')
            ->assertOk()
            ->assertSee('B 1234 XYZ')
            ->assertSee('12,50 liter');
    }

    public function test_vehicle_type_is_limited_to_supported_options(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->from('/aset/kendaraan?tab=bbm')->post('/aset/kendaraan', [
            'category' => 'bbm',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R4',
            'activity_date' => '2026-12-01',
            'liters' => '12',
            'price' => '250000',
        ])->assertRedirect('/aset/kendaraan?tab=bbm')
            ->assertSessionHasErrors('vehicle_type');

        $this->assertDatabaseCount('asset_records', 0);
    }

    public function test_operator_can_edit_and_delete_a_vehicle_record(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $record = AssetRecord::create([
            'user_id' => $operator->id,
            'section' => 'kendaraan',
            'category' => 'bbm',
            'activity_date' => '2026-12-01',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R2',
            'liters' => 12,
            'price' => 250000,
        ]);

        $this->actingAs($operator)->put("/aset/kendaraan/{$record->id}", [
            'category' => 'bbm',
            'license_plate' => 'B 5678 ABC',
            'vehicle_type' => 'R3',
            'activity_date' => '2026-12-02',
            'liters' => 15,
            'price' => 300000,
        ])->assertRedirect('/aset/kendaraan?tab=bbm');

        $this->assertSame('B 5678 ABC', $record->fresh()->license_plate);
        $this->assertSame('15.00', $record->fresh()->liters);

        $this->delete("/aset/kendaraan/{$record->id}")
            ->assertRedirect('/aset/kendaraan?tab=bbm');

        $this->assertDatabaseMissing('asset_records', ['id' => $record->id]);
    }

    public function test_operator_can_record_air_conditioner_and_pump_maintenance(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        foreach ([
            'pemeliharaan-ac' => 'AC Ruang Rapat',
            'pemeliharaan-pompa-air' => 'Pompa Air Gedung Utama',
        ] as $section => $itemName) {
            $this->actingAs($operator)->post("/aset/{$section}", [
                'item_name' => $itemName,
                'activity_date' => '2026-12-03',
                'details' => 'Pemeriksaan dan pemeliharaan berkala.',
                'price' => '350000',
            ])->assertRedirect();
        }

        $this->assertDatabaseHas('asset_records', [
            'section' => 'pemeliharaan-ac',
            'item_name' => 'AC Ruang Rapat',
        ]);
        $this->assertDatabaseHas('asset_records', [
            'section' => 'pemeliharaan-pompa-air',
            'item_name' => 'Pompa Air Gedung Utama',
        ]);
    }

    public function test_leadership_can_view_assets_but_cannot_change_them(): void
    {
        $leader = User::factory()->create(['role' => 'pimpinan']);

        $this->actingAs($leader)
            ->get('/aset/kendaraan')
            ->assertOk()
            ->assertDontSee('Tambah Data Kendaraan');

        $this->post('/aset/kendaraan', [])->assertForbidden();
    }
}
