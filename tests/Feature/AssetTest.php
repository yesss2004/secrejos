<?php

namespace Tests\Feature;

use App\Models\AssetRecord;
use App\Models\User;
use App\Models\Vehicle;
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
            ->assertSee('Data Kendaraan')
            ->assertSee('Nomor Plat')
            ->assertSee('Jenis Kendaraan')
            ->assertSee('id="vehicle-brands-R2"', false)
            ->assertSee('id="vehicle-plates"', false)
            ->assertSee('id="vehicle-plate-options"', false)
            ->assertSee('Daftar merk dan plat menyesuaikan jenis kendaraan.');
    }

    public function test_vehicle_brand_filters_plate_suggestions_for_selected_type(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $vehicles = [
            ['AB 2757 UH', 'R2', 'KLX'],
            ['AB 2679 IF', 'R2', 'BEAT'],
            ['AB 2568 IF', 'R2', 'BEAT'],
            ['AB 2321 IF', 'R3', 'VIAR'],
            ['AB 8014 AI', 'R4', 'HILUX'],
            ['AB 8406 UA', 'R6', 'TRUK'],
        ];
        $editing = null;

        foreach ($vehicles as [$plate, $type, $brand]) {
            Vehicle::create([
                'user_id' => $operator->id,
                'license_plate' => $plate,
                'vehicle_type' => $type,
                'vehicle_brand' => $brand,
            ]);
        }
        $editing = AssetRecord::create([
            'user_id' => $operator->id,
            'section' => 'kendaraan',
            'category' => 'pemeliharaan',
            'activity_date' => '2026-12-07',
            'license_plate' => 'AB 2679 IF',
            'vehicle_type' => 'R2',
            'vehicle_brand' => 'BEAT',
        ]);

        $response = $this->actingAs($operator)
            ->get('/aset/kendaraan?edit='.$editing->id)
            ->assertOk()
            ->assertSee('<option value="AB 8014 AI"', false)
            ->assertSee('data-vehicle-brand="HILUX"', false)
            ->assertSee('data-vehicle-type="R4"', false)
            ->assertSee('vehicleBrandInput.value = option.dataset.vehicleBrand;', false)
            ->assertSee('vehicleTypeSelect.value = option.dataset.vehicleType;', false)
            ->assertSee('vehicleBrandInput.setAttribute(\'list\', brandOptions.id);', false)
            ->assertSee('vehicleBrandInput?.addEventListener(\'input\', () => updateVehicleSuggestions());', false)
            ->assertSee('vehicleBrandInput?.addEventListener(\'change\', clearMismatchedPlate);', false);

        preg_match('/<datalist id="vehicle-brands-R2">(.*?)<\/datalist>/s', $response->getContent(), $brandOptions);
        preg_match('/<datalist id="vehicle-plates">(.*?)<\/datalist>/s', $response->getContent(), $plateOptions);
        $this->assertCount(2, $brandOptions);
        $this->assertCount(2, $plateOptions);
        $this->assertStringContainsString('BEAT', $brandOptions[1]);
        $this->assertStringContainsString('KLX', $brandOptions[1]);
        $this->assertStringContainsString('AB 2679 IF', $plateOptions[1]);
        $this->assertStringContainsString('AB 2568 IF', $plateOptions[1]);
        $this->assertStringNotContainsString('AB 2757 UH', $plateOptions[1]);
        $this->assertStringNotContainsString('AB 2321 IF', $plateOptions[1]);
    }

    public function test_operator_can_manage_vehicle_master_data(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get('/aset/kendaraan/data')
            ->assertOk()
            ->assertSee('Tambah Data Kendaraan')
            ->assertSee('Daftar Kendaraan');

        $this->post('/aset/kendaraan/data', [
            'vehicle_brand' => 'BEAT',
            'vehicle_type' => 'R2',
            'license_plate' => 'AB 2679 IF',
        ])->assertRedirect('/aset/kendaraan/data');

        $vehicle = Vehicle::query()->where('license_plate', 'AB 2679 IF')->firstOrFail();
        $this->assertSame('BEAT', $vehicle->vehicle_brand);

        $this->put("/aset/kendaraan/data/{$vehicle->id}", [
            'vehicle_brand' => 'HONDA BEAT',
            'vehicle_type' => 'R2',
            'license_plate' => 'AB 2679 IF',
        ])->assertRedirect('/aset/kendaraan/data');

        $this->assertSame('HONDA BEAT', $vehicle->fresh()->vehicle_brand);

        $this->delete("/aset/kendaraan/data/{$vehicle->id}")
            ->assertRedirect('/aset/kendaraan/data');

        $this->assertDatabaseMissing('vehicles', ['id' => $vehicle->id]);
    }

    public function test_stale_maintenance_edit_link_redirects_to_vehicle_master(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=pemeliharaan&edit=25&page=3')
            ->assertRedirect('/aset/kendaraan/data')
            ->assertSessionHas('error');
    }

    public function test_operator_can_record_vehicle_fuel_and_tax(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=bbm')
            ->assertOk()
            ->assertSee('name="vehicle_brand"', false)
            ->assertSee('id="vehicle-brands-R2"', false);

        $this->actingAs($operator)->post('/aset/kendaraan', [
            'category' => 'bbm',
            'vehicle_brand' => 'HONDA BEAT',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R2',
            'activity_date' => '2026-12-01',
            'liters' => '12.5',
            'price' => '250.000',
        ])->assertRedirect('/aset/kendaraan?tab=bbm');

        $this->actingAs($operator)->post('/aset/kendaraan', [
            'category' => 'pajak',
            'vehicle_brand' => 'HONDA BEAT',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R2',
            'activity_date' => '2026-12-02',
            'annual_tax' => '750.000',
        ])->assertRedirect('/aset/kendaraan?tab=pajak');

        $fuel = AssetRecord::query()->where('category', 'bbm')->firstOrFail();
        $tax = AssetRecord::query()->where('category', 'pajak')->firstOrFail();

        $this->assertSame('HONDA BEAT', $fuel->vehicle_brand);
        $this->assertSame('HONDA BEAT', $tax->vehicle_brand);
        $this->assertSame('R2', $fuel->vehicle_type);
        $this->assertSame('12.50', $fuel->liters);
        $this->assertSame('250000.00', $fuel->price);
        $this->assertSame('750000.00', $tax->annual_tax);

        $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=bbm')
            ->assertOk()
            ->assertSee('HONDA BEAT')
            ->assertSee('B 1234 XYZ')
            ->assertSee('12,50 liter');

        $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=pajak')
            ->assertOk()
            ->assertSee('HONDA BEAT');
    }

    public function test_operator_can_record_vehicle_maintenance_tax_dates_and_costs(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=pemeliharaan')
            ->assertOk()
            ->assertSee('Merk')
            ->assertSee('5 Tahunan')
            ->assertSee('Tahunan');

        $this->post('/aset/kendaraan', [
            'category' => 'pemeliharaan',
            'vehicle_brand' => 'Toyota',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R6',
            'five_year_tax_due_date' => '2027-01-10',
            'five_year_tax_cost' => '1.500.000',
            'annual_tax_due_date' => '2027-02-15',
            'annual_tax_cost' => '750.000',
        ])->assertRedirect('/aset/kendaraan?tab=pemeliharaan');

        $record = AssetRecord::query()->where('category', 'pemeliharaan')->firstOrFail();
        $this->assertSame('Toyota', $record->vehicle_brand);
        $this->assertSame('2027-01-10', $record->five_year_tax_due_date->toDateString());
        $this->assertSame('1500000.00', $record->five_year_tax_cost);
        $this->assertSame('2027-02-15', $record->annual_tax_due_date->toDateString());
        $this->assertSame('750000.00', $record->annual_tax_cost);

        $this->get('/aset/kendaraan?tab=pemeliharaan')
            ->assertOk()
            ->assertSee('Toyota')
            ->assertSee('B 1234 XYZ')
            ->assertSee('R6')
            ->assertSee('Rp1.500.000')
            ->assertSee('Rp750.000');
    }

    public function test_vehicle_type_is_limited_to_supported_options(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->from('/aset/kendaraan?tab=bbm')->post('/aset/kendaraan', [
            'category' => 'bbm',
            'vehicle_brand' => 'MITSUBISHI',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R4',
            'activity_date' => '2026-12-01',
            'liters' => '12',
            'price' => '250000',
        ])->assertRedirect('/aset/kendaraan?tab=bbm')
            ->assertSessionDoesntHaveErrors('vehicle_type');

        $this->assertDatabaseHas('asset_records', [
            'category' => 'bbm',
            'vehicle_type' => 'R4',
        ]);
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
            'vehicle_brand' => 'YAMAHA',
            'license_plate' => 'B 5678 ABC',
            'vehicle_type' => 'R3',
            'activity_date' => '2026-12-02',
            'liters' => 15,
            'price' => 300000,
        ])->assertRedirect('/aset/kendaraan?tab=bbm');

        $this->assertSame('B 5678 ABC', $record->fresh()->license_plate);
        $this->assertSame('YAMAHA', $record->fresh()->vehicle_brand);
        $this->assertSame('15.00', $record->fresh()->liters);

        $this->delete("/aset/kendaraan/{$record->id}")
            ->assertRedirect('/aset/kendaraan?tab=bbm');

        $this->assertDatabaseMissing('asset_records', ['id' => $record->id]);
    }

    public function test_operator_can_record_air_conditioner_and_pump_maintenance(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        foreach ([
            'pemeliharaan-ac' => 'Ruang Sekretariat',
            'pemeliharaan-pompa-air' => 'Ruang TRC',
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
            'item_name' => 'Ruang Sekretariat',
        ]);
        $this->assertDatabaseHas('asset_records', [
            'section' => 'pemeliharaan-pompa-air',
            'item_name' => 'Ruang TRC',
        ]);
    }

    public function test_maintenance_location_must_be_selected_from_the_list(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get('/aset/pemeliharaan-ac')
            ->assertOk()
            ->assertSee('<select id="item_name"', false)
            ->assertSee('Ruang Sekretariat')
            ->assertSee('Ruang Rapat Sisi Timur');

        $this->post('/aset/pemeliharaan-ac', [
            'item_name' => 'Lokasi Tidak Terdaftar',
            'activity_date' => '2026-12-03',
            'details' => 'Pemeriksaan dan pemeliharaan berkala.',
        ])->assertSessionHasErrors('item_name');

        $this->assertDatabaseCount('asset_records', 0);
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
