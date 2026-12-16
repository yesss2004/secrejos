<?php

namespace Tests\Feature;

use App\Models\AssetRecord;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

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
            ->assertSee('Excel')
            ->assertSee('Unduh PDF')
            ->assertSee('Total Biaya Servis')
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

    public function test_bbm_form_suggests_registered_and_previous_vehicle_details(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        Vehicle::create([
            'user_id' => $operator->id,
            'license_plate' => 'AB 1234 CD',
            'vehicle_type' => 'R2',
            'vehicle_brand' => 'HONDA',
        ]);
        AssetRecord::create([
            'user_id' => $operator->id,
            'section' => 'kendaraan',
            'category' => 'bbm',
            'activity_date' => '2026-11-10',
            'license_plate' => 'AB 5678 EF',
            'vehicle_type' => 'R4',
            'vehicle_brand' => 'TOYOTA',
            'liters' => 10,
            'unit_price' => 15000,
            'price' => 150000,
        ]);

        $response = $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=bbm')
            ->assertOk()
            ->assertSee('id="bbm-vehicle-brands-R2"', false)
            ->assertSee('id="bbm-vehicle-brands-R4"', false)
            ->assertSee('id="bbm-vehicle-plates-0"', false)
            ->assertSee('value="AB 1234 CD"', false)
            ->assertSee('value="AB 5678 EF"', false)
            ->assertSee('value="HONDA"', false)
            ->assertSee('value="TOYOTA"', false);

        preg_match('/<datalist id="bbm-vehicle-brands-R2">(.*?)<\/datalist>/s', $response->getContent(), $r2Brands);
        preg_match('/<datalist id="bbm-vehicle-brands-R4">(.*?)<\/datalist>/s', $response->getContent(), $r4Brands);
        $this->assertStringContainsString('HONDA', $r2Brands[1]);
        $this->assertStringNotContainsString('TOYOTA', $r2Brands[1]);
        $this->assertStringContainsString('TOYOTA', $r4Brands[1]);
        $this->assertStringNotContainsString('HONDA', $r4Brands[1]);
    }

    public function test_bbm_batch_form_keeps_history_inside_main_and_omits_single_transaction_fields(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $response = $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=bbm')
            ->assertOk()
            ->assertSee('name="transactions[0][liters]"', false)
            ->assertSee('name="transactions[0][unit_price]"', false)
            ->assertDontSee('name="liters"', false)
            ->assertDontSee('name="unit_price"', false)
            ->assertSee('Riwayat Kendaraan · BBM', false);

        $mainEnd = strpos($response->getContent(), '</main>');
        $historyPosition = strpos($response->getContent(), 'Riwayat Kendaraan · BBM');

        $this->assertNotFalse($mainEnd);
        $this->assertNotFalse($historyPosition);
        $this->assertLessThan($mainEnd, $historyPosition);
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

    public function test_asset_export_and_print_include_all_records_for_the_selected_category(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        foreach (range(1, 11) as $index) {
            AssetRecord::create([
                'user_id' => $operator->id,
                'section' => 'kendaraan',
                'category' => 'bbm',
                'activity_date' => '2026-12-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'license_plate' => 'B 10'.$index.' XYZ',
                'vehicle_type' => 'R2',
                'vehicle_brand' => 'BEAT',
                'liters' => 12.5,
                'price' => 250000,
                'details' => 'Catatan '.$index,
            ]);
        }

        $export = $this->actingAs($operator)
            ->get('/aset/kendaraan/export?tab=bbm')
            ->assertOk()
            ->assertDownload();

        $sheet = $this->spreadsheetSheetXml($export);
        $this->assertStringContainsString('B 1011 XYZ', $sheet);
        preg_match('/<c r="E13"><v>([^<]+)<\/v>/', $sheet, $totalLiters);
        preg_match('/<c r="G13"><v>([^<]+)<\/v>/', $sheet, $totalCost);
        $this->assertEqualsWithDelta(137.5, (float) $totalLiters[1], 0.001);
        $this->assertEqualsWithDelta(2750000, (float) $totalCost[1], 0.001);

        $this->get('/aset/kendaraan/print?tab=bbm')
            ->assertOk()
            ->assertSee('B 1011 XYZ')
            ->assertSee('Catatan 11')
            ->assertSee('TOTAL (11 data)')
            ->assertSee('137,50')
            ->assertSee('Rp2.750.000');

        $pdf = $this->get('/aset/kendaraan/pdf?tab=bbm')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload();

        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_bbm_monthly_filter_limits_records_and_calculated_totals(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        foreach ([
            ['activity_date' => '2026-02-10', 'license_plate' => 'B 1111 ABC', 'liters' => 10, 'unit_price' => 17000, 'price' => 170000],
            ['activity_date' => '2026-03-10', 'license_plate' => 'B 2222 ABC', 'liters' => 8, 'unit_price' => 18000, 'price' => 144000],
        ] as $record) {
            AssetRecord::create($record + [
                'user_id' => $operator->id,
                'section' => 'kendaraan',
                'category' => 'bbm',
                'vehicle_type' => 'R2',
                'vehicle_brand' => 'HONDA',
            ]);
        }

        $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=bbm&month=2&year=2026')
            ->assertOk()
            ->assertSee('B 1111 ABC')
            ->assertSee('1 data tercatat')
            ->assertSee('170.000')
            ->assertSee('Total Biaya BBM')
            ->assertSee('Februari');

        $this->get('/aset/kendaraan/print?tab=bbm&month=2&year=2026')
            ->assertOk()
            ->assertSee('B 1111 ABC')
            ->assertDontSee('B 2222 ABC')
            ->assertSee('Februari 2026');
    }

    public function test_operator_can_add_multiple_bbm_transactions_for_one_month(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)->post('/aset/kendaraan', [
            'category' => 'bbm',
            'month' => 4,
            'year' => 2026,
            'transactions' => [
                [
                    'day' => 3,
                    'vehicle_type' => 'R2',
                    'vehicle_brand' => 'HONDA',
                    'license_plate' => 'B 1111 ABC',
                    'liters' => '10',
                    'unit_price' => '15.000',
                ],
                [
                    'day' => 24,
                    'vehicle_type' => 'R4',
                    'vehicle_brand' => 'TOYOTA',
                    'license_plate' => 'B 2222 ABC',
                    'liters' => '20.5',
                    'unit_price' => '16.000',
                ],
            ],
        ])->assertRedirect('/aset/kendaraan?tab=bbm&month=4&year=2026')
            ->assertSessionHas('success', '2 transaksi BBM berhasil disimpan.');

        $records = AssetRecord::query()->where('category', 'bbm')->orderBy('activity_date')->get();
        $this->assertCount(2, $records);
        $this->assertSame('2026-04-03', $records[0]->activity_date->toDateString());
        $this->assertSame('2026-04-24', $records[1]->activity_date->toDateString());
        $this->assertSame('150000.00', $records[0]->price);
        $this->assertSame('16000.00', $records[1]->unit_price);
        $this->assertSame('328000.00', $records[1]->price);

        $this->get('/aset/kendaraan?tab=bbm&month=4&year=2026')
            ->assertOk()
            ->assertSee('30,50 liter')
            ->assertSee('Rp478.000')
            ->assertSee('B 1111 ABC')
            ->assertSee('B 2222 ABC');
    }

    public function test_bbm_batch_rejects_dates_outside_the_selected_month(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->from('/aset/kendaraan?tab=bbm')
            ->post('/aset/kendaraan', [
                'category' => 'bbm',
                'month' => 2,
                'year' => 2026,
                'transactions' => [
                    [
                        'day' => 30,
                        'vehicle_type' => 'R2',
                        'vehicle_brand' => 'HONDA',
                        'license_plate' => 'B 1111 ABC',
                        'liters' => '10',
                        'unit_price' => '15.000',
                    ],
                ],
            ])
            ->assertRedirect('/aset/kendaraan?tab=bbm')
            ->assertSessionHasErrors('transactions.0.day');

        $this->assertDatabaseCount('asset_records', 0);
    }

    public function test_vehicle_master_has_excel_export_and_print_views(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $selectedVehicle = Vehicle::create([
            'user_id' => $operator->id,
            'license_plate' => 'AB 1234 CD',
            'vehicle_type' => 'R4',
            'vehicle_brand' => 'Toyota',
        ]);
        Vehicle::create([
            'user_id' => $operator->id,
            'license_plate' => 'AB 5678 EF',
            'vehicle_type' => 'R2',
            'vehicle_brand' => 'Honda',
        ]);

        $this->actingAs($operator)
            ->get('/aset/kendaraan/data')
            ->assertOk()
            ->assertSee('Excel')
            ->assertSee('Cetak');

        $export = $this->get('/aset/kendaraan/data/export')
            ->assertOk()
            ->assertDownload();
        $this->assertStringContainsString('AB 1234 CD', $this->spreadsheetSheetXml($export));

        $this->get('/aset/kendaraan/data/print')
            ->assertOk()
            ->assertSee('AB 1234 CD')
            ->assertSee('AB 5678 EF')
            ->assertSee('Pilih Kendaraan untuk Dicetak')
            ->assertSee('Pilih semua');

        $this->from('/aset/kendaraan/data/print')
            ->post('/aset/kendaraan/data/print', [])
            ->assertRedirect('/aset/kendaraan/data/print')
            ->assertSessionHasErrors('vehicles');

        $this->post('/aset/kendaraan/data/print', [
            'vehicles' => [$selectedVehicle->id],
        ])
            ->assertOk()
            ->assertSee('AB 1234 CD')
            ->assertDontSee('AB 5678 EF')
            ->assertSee('Jumlah Kendaraan: 1');

        $this->get('/aset/kendaraan/data/print/all')
            ->assertOk()
            ->assertSee('AB 1234 CD')
            ->assertSee('AB 5678 EF')
            ->assertSee('Jumlah Kendaraan: 2');
    }

    public function test_all_asset_sections_and_vehicle_categories_can_be_exported_and_printed(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $records = [
            [
                'section' => 'kendaraan',
                'category' => 'pemeliharaan',
                'activity_date' => '2026-12-01',
                'license_plate' => 'B 1234 XYZ',
                'vehicle_type' => 'R4',
                'vehicle_brand' => 'Toyota',
                'five_year_tax_due_date' => '2027-01-10',
                'five_year_tax_cost' => 1500000,
                'annual_tax_due_date' => '2027-02-15',
                'annual_tax_cost' => 750000,
            ],
            [
                'section' => 'kendaraan',
                'category' => 'pajak',
                'activity_date' => '2026-12-02',
                'license_plate' => 'B 5678 XYZ',
                'vehicle_type' => 'R2',
                'vehicle_brand' => 'Honda',
                'annual_tax' => 500000,
            ],
            [
                'section' => 'pemeliharaan-ac',
                'category' => 'pemeliharaan',
                'activity_date' => '2026-12-03',
                'item_name' => 'Ruang Sekretariat',
                'details' => 'Servis AC',
                'price' => 350000,
            ],
            [
                'section' => 'pemeliharaan-pompa-air',
                'category' => 'pemeliharaan',
                'activity_date' => '2026-12-04',
                'item_name' => 'Pos 1',
                'details' => 'Servis pompa',
                'price' => 400000,
            ],
        ];

        foreach ($records as $record) {
            AssetRecord::create($record + ['user_id' => $operator->id]);
        }

        foreach ([
            ['/aset/kendaraan/export?tab=pemeliharaan', '/aset/kendaraan/print?tab=pemeliharaan', 'B 1234 XYZ'],
            ['/aset/kendaraan/export?tab=pajak', '/aset/kendaraan/print?tab=pajak', 'B 5678 XYZ'],
            ['/aset/pemeliharaan-ac/export', '/aset/pemeliharaan-ac/print', 'Ruang Sekretariat'],
            ['/aset/pemeliharaan-pompa-air/export', '/aset/pemeliharaan-pompa-air/print', 'Pos 1'],
        ] as [$exportUrl, $printUrl, $expected]) {
            $export = $this->actingAs($operator)
                ->get($exportUrl)
                ->assertOk()
                ->assertDownload();
            $this->assertStringContainsString($expected, $this->spreadsheetSheetXml($export));

            $this->get($printUrl)
                ->assertOk()
                ->assertSee($expected)
                ->assertSee('TOTAL (1 data)');
        }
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
            ->assertSee('name="transactions[0][vehicle_brand]"', false)
            ->assertSee('id="bbm-day-0"', false)
            ->assertSee('Tambah Transaksi');

        $this->actingAs($operator)->post('/aset/kendaraan', [
            'category' => 'bbm',
            'vehicle_brand' => 'HONDA BEAT',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R2',
            'activity_date' => '2026-12-01',
            'liters' => '12.5',
            'unit_price' => '20.000',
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
        $this->assertSame('20000.00', $fuel->unit_price);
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
            ->assertSee('Servis')
            ->assertSee('Catatan');

        $this->post('/aset/kendaraan', [
            'category' => 'pemeliharaan',
            'vehicle_brand' => 'Toyota',
            'license_plate' => 'B 1234 XYZ',
            'vehicle_type' => 'R6',
            'five_year_tax_due_date' => '2027-01-10',
            'five_year_tax_cost' => '1.500.000',
            'annual_tax_due_date' => '2027-02-15',
            'annual_tax_cost' => '750.000',
            'details' => 'Ganti oli dan cek rem',
        ])->assertRedirect('/aset/kendaraan?tab=pemeliharaan');

        $record = AssetRecord::query()->where('category', 'pemeliharaan')->firstOrFail();
        $this->assertSame('Toyota', $record->vehicle_brand);
        $this->assertSame('2027-01-10', $record->five_year_tax_due_date->toDateString());
        $this->assertSame('1500000.00', $record->five_year_tax_cost);
        $this->assertSame('2027-02-15', $record->annual_tax_due_date->toDateString());
        $this->assertSame('750000.00', $record->annual_tax_cost);
        $this->assertSame('Ganti oli dan cek rem', $record->details);

        $this->get('/aset/kendaraan?tab=pemeliharaan')
            ->assertOk()
            ->assertSee('Toyota')
            ->assertSee('B 1234 XYZ')
            ->assertSee('R6')
            ->assertSee('Rp1.500.000')
            ->assertSee('Rp750.000')
            ->assertSee('Ganti oli dan cek rem');
    }

    public function test_operator_can_record_five_year_vehicle_tax_with_note(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=pajak')
            ->assertOk()
            ->assertSee('Pajak 5 Tahunan')
            ->assertSee('name="five_year_tax_cost"', false)
            ->assertSee('name="five_year_tax_note"', false);

        $this->actingAs($operator)->post('/aset/kendaraan', [
            'category' => 'pajak',
            'vehicle_brand' => 'Toyota',
            'license_plate' => 'B 9999 TAX',
            'vehicle_type' => 'R4',
            'activity_date' => '2026-12-10',
            'annual_tax' => '500.000',
            'details' => 'Catatan pajak tahunan.',
            'five_year_tax_cost' => '2.500.000',
            'five_year_tax_note' => 'Perpanjangan STNK 5 tahunan.',
        ])->assertRedirect('/aset/kendaraan?tab=pajak');

        $tax = AssetRecord::query()->where('category', 'pajak')->firstOrFail();
        $this->assertSame('500000.00', $tax->annual_tax);
        $this->assertSame('2500000.00', $tax->five_year_tax_cost);
        $this->assertSame('Catatan pajak tahunan.', $tax->details);
        $this->assertSame('Perpanjangan STNK 5 tahunan.', $tax->five_year_tax_note);

        $this->get('/aset/kendaraan?tab=pajak')
            ->assertOk()
            ->assertSee('B 9999 TAX')
            ->assertSee('Rp500.000')
            ->assertSee('Rp2.500.000')
            ->assertSee('Catatan Pajak 1 Tahun')
            ->assertSee('Catatan Pajak 5 Tahunan')
            ->assertSee('Catatan pajak tahunan.')
            ->assertSee('Perpanjangan STNK 5 tahunan.');

        $this->get('/aset/kendaraan/export?tab=pajak')
            ->assertOk()
            ->assertDownload();

        $this->get('/aset/kendaraan/print?tab=pajak')
            ->assertOk()
            ->assertSee('Pajak 5 Tahunan (Rp)')
            ->assertSee('Catatan Pajak 5 Tahunan')
            ->assertSee('B 9999 TAX');
    }

    public function test_pajak_history_is_split_into_annual_and_five_year_sections(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        foreach ([
            [
                'license_plate' => 'B 1001 ANN',
                'vehicle_brand' => 'Toyota',
                'vehicle_type' => 'R4',
                'activity_date' => '2026-12-01',
                'annual_tax' => 100000,
                'details' => 'Pajak 1 tahun A',
            ],
            [
                'license_plate' => 'B 1002 FIV',
                'vehicle_brand' => 'Honda',
                'vehicle_type' => 'R2',
                'activity_date' => '2026-12-02',
                'five_year_tax_cost' => 200000,
                'five_year_tax_note' => 'Pajak 5 tahun B',
            ],
            [
                'license_plate' => 'B 1003 FIV',
                'vehicle_brand' => 'Suzuki',
                'vehicle_type' => 'R2',
                'activity_date' => '2026-12-03',
                'annual_tax' => 0,
                'five_year_tax_cost' => 300000,
                'five_year_tax_note' => 'Pajak 5 tahun C',
            ],
            [
                'license_plate' => 'B 1004 ANN',
                'vehicle_brand' => 'Daihatsu',
                'vehicle_type' => 'R4',
                'activity_date' => '2026-12-04',
                'annual_tax' => 600000,
                'five_year_tax_cost' => 0,
                'details' => 'Pajak 1 tahun D',
            ],
        ] as $record) {
            AssetRecord::create($record + [
                'section' => 'kendaraan',
                'category' => 'pajak',
                'user_id' => $operator->id,
            ]);
        }

        $this->actingAs($operator)
            ->get('/aset/kendaraan?tab=pajak')
            ->assertOk()
            ->assertSee('Pajak Tahunan (1 Tahun)')
            ->assertSee('Pajak 5 Tahunan')
            ->assertSee('Rp700.000')
            ->assertSee('Rp500.000')
            ->assertSee('Pajak 1 tahun A')
            ->assertSee('Pajak 1 tahun D')
            ->assertSee('Pajak 5 tahun B')
            ->assertSee('Pajak 5 tahun C')
            ->assertSee('class="whitespace-nowrap text-slate-900">Rp700.000', false)
            ->assertSee('Ringkasan Dana Pajak')
            ->assertSee('Dana Pemasukan Awal')
            ->assertSee('Rp100.000.000')
            ->assertSee('Total Pajak Pengurang')
            ->assertSee('Rp1.200.000')
            ->assertSee('Sisa Dana')
            ->assertSee('Rp98.800.000')
            ->assertDontSee('Rp0');

        $this->actingAs($operator)
            ->get('/aset/kendaraan/print?tab=pajak')
            ->assertOk()
            ->assertSee('Pajak Tahunan (1 Tahun)')
            ->assertSee('Pajak 5 Tahunan (Rp)')
            ->assertSee('class="rp"', false)
            ->assertSee('TOTAL (2 data)')
            ->assertSee('Ringkasan Dana Pajak')
            ->assertSee('Rp100.000.000')
            ->assertSee('Rp1.200.000')
            ->assertSee('Rp98.800.000');

        $export = $this->actingAs($operator)
            ->get('/aset/kendaraan/export?tab=pajak')
            ->assertOk()
            ->assertDownload();

        $archive = new ZipArchive;
        $path = $export->baseResponse->getFile()->getPathname();
        $this->assertTrue($archive->open($path) === true);

        $workbook = $archive->getFromName('xl/workbook.xml');
        $annualSheet = $archive->getFromName('xl/worksheets/sheet1.xml');
        $fiveYearSheet = $archive->getFromName('xl/worksheets/sheet2.xml');
        $budgetSheet = $archive->getFromName('xl/worksheets/sheet3.xml');
        $archive->close();
        $export->streamedContent();

        $this->assertIsString($workbook);
        $this->assertStringContainsString('name="Pajak Tahunan"', $workbook);
        $this->assertStringContainsString('name="Pajak 5 Tahunan"', $workbook);
        $this->assertStringContainsString('name="Ringkasan Dana"', $workbook);
        $this->assertStringContainsString('Pajak Tahunan (Rp)', $annualSheet);
        $this->assertStringNotContainsString('Pajak 5 Tahunan (Rp)', $annualSheet);
        $this->assertStringContainsString('Pajak 5 Tahunan (Rp)', $fiveYearSheet);
        $this->assertStringNotContainsString('Pajak Tahunan (Rp)', $fiveYearSheet);
        $this->assertStringContainsString('Dana Pemasukan Awal', $budgetSheet);
        $this->assertStringContainsString('Sisa Dana', $budgetSheet);
        $this->assertStringContainsString('>1200000<', $budgetSheet);
        $this->assertStringContainsString('>98800000<', $budgetSheet);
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
            'unit_price' => '20.000',
        ])->assertRedirect('/aset/kendaraan?tab=bbm')
            ->assertSessionDoesntHaveErrors('vehicle_type');

        $this->assertDatabaseHas('asset_records', [
            'category' => 'bbm',
            'vehicle_type' => 'R4',
            'unit_price' => '20000.00',
            'price' => '240000.00',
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
            'unit_price' => '20.000',
        ])->assertRedirect('/aset/kendaraan?tab=bbm');

        $this->assertSame('B 5678 ABC', $record->fresh()->license_plate);
        $this->assertSame('YAMAHA', $record->fresh()->vehicle_brand);
        $this->assertSame('15.00', $record->fresh()->liters);
        $this->assertSame('20000.00', $record->fresh()->unit_price);
        $this->assertSame('300000.00', $record->fresh()->price);

        $this->delete("/aset/kendaraan/{$record->id}")
            ->assertRedirect('/aset/kendaraan?tab=bbm');

        $this->assertDatabaseMissing('asset_records', ['id' => $record->id]);
    }

    public function test_deleting_a_missing_asset_record_returns_to_history_with_notice(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->from('/aset/kendaraan?tab=bbm')
            ->delete('/aset/kendaraan/9')
            ->assertRedirect('/aset/kendaraan?tab=bbm')
            ->assertSessionHas('error', 'Data aset ini sudah tidak ditemukan atau telah dihapus.');
    }

    public function test_operator_can_record_air_conditioner_and_pump_maintenance(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);

        foreach ([
            'pemeliharaan-ac' => 'Ruang Sekretariat',
            'pemeliharaan-pompa-air' => 'Pos 1',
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
            'item_name' => 'Pos 1',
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

        $this->actingAs($operator)
            ->get('/aset/pemeliharaan-pompa-air')
            ->assertOk()
            ->assertSee('Gambiran')
            ->assertSee('Tegal Turi')
            ->assertSee('Pos 1');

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

    private function spreadsheetSheetXml(TestResponse $response): string
    {
        $archive = new ZipArchive;
        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertTrue($archive->open($path) === true);

        $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
        $archive->close();
        $response->streamedContent();

        $this->assertIsString($sheet);

        return $sheet;
    }
}
