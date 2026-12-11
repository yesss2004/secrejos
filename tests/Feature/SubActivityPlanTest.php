<?php

namespace Tests\Feature;

use App\Models\SubActivityPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubActivityPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_and_print_a_sub_activity_plan_with_calculated_budget_totals(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($staff)
            ->get('/perencanaan/create')
            ->assertOk()
            ->assertSee('Identitas Subkegiatan')
            ->assertSee('1.05.01.2.06.0009')
            ->assertSee('Pemeliharaan Pompa Air')
            ->assertSee('5.1.02.01.001.00052');

        $this->post('/perencanaan', $this->validPlanData())->assertRedirect();

        $plan = SubActivityPlan::with(['indicators', 'budgetLines'])->firstOrFail();
        $report = $plan->report;
        $this->assertNotNull($report);
        $this->assertSame($staff->id, $plan->user_id);
        $this->assertSame('PROGRAM PENUNJANG URUSAN PEMERINTAHAN DAERAH KABUPATEN/KOTA', $plan->program_name);
        $this->assertSame('ADMINISTRASI UMUM PERANGKAT DAERAH', $plan->activity_name);
        $this->assertSame('Penyelenggaraan Rapat Koordinasi dan Konsultasi SKPD', $plan->sub_activity_name);
        $this->assertSame(1955000.0, $plan->total_before);
        $this->assertSame(1955000.0, $plan->total_after);
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'sub_activity_plan_id' => $plan->id,
            'status' => 'pending',
        ]);

        $this->get('/reports')
            ->assertOk()
            ->assertSee($report->title)
            ->assertSee('Rekap Anggaran Subkegiatan')
            ->assertSee('1.955.000,00');

        $this->get("/reports/{$report->id}")
            ->assertOk()
            ->assertSee('Dokumen Perencanaan Terkait');
        $this->get("/reports/{$report->id}/edit")->assertForbidden();
        $this->delete("/reports/{$report->id}")->assertForbidden();

        $this->get("/perencanaan/{$plan->id}/print")
            ->assertOk()
            ->assertSee('Rincian Anggaran Belanja Subkegiatan')
            ->assertSee('Yogyakarta')
            ->assertSee('Disusun oleh,')
            ->assertDontSee($plan->organization_unit.',')
            ->assertSee('1.955.000,00');
        $this->get("/perencanaan/{$plan->id}/excel")
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->put("/perencanaan/{$plan->id}", $this->validPlanData('24000'))->assertRedirect();
        $this->assertDatabaseCount('reports', 1);
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'status' => 'pending',
        ]);

        $plan->refresh()->load('budgetLines');
        $report->refresh();
        $this->assertSame(2040000.0, $plan->total_after);
        $this->assertStringContainsString('Rp2.040.000,00', $report->description);
    }

    public function test_users_cannot_edit_another_users_plan(): void
    {
        $owner = User::factory()->create(['role' => 'staff']);
        $otherStaff = User::factory()->create(['role' => 'staff']);
        $plan = SubActivityPlan::create([
            'year' => 2026,
            'organization_unit' => 'Unit',
            'program_name' => 'Program',
            'activity_name' => 'Kegiatan',
            'sub_activity_code' => '1.01.01',
            'sub_activity_name' => 'Subkegiatan',
            'user_id' => $owner->id,
        ]);

        $this->actingAs($otherStaff)->get("/perencanaan/{$plan->id}/edit")->assertForbidden();
    }

    public function test_plan_accepts_localized_currency_amounts_with_thousands_and_decimals(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $data = $this->validPlanData('1.250.000,50');
        $data['budget_lines'][0]['tax_before'] = '250.000,75';
        $data['budget_lines'][0]['unit_price_after'] = '2.500.000';
        $data['budget_lines'][0]['tax_after'] = '1.250';

        $this->actingAs($staff)
            ->get('/perencanaan/create')
            ->assertOk()
            ->assertSee('data-money-input', false)
            ->assertSee('Contoh: 1.000.000');

        $this->post('/perencanaan', $data)->assertRedirect();

        $plan = SubActivityPlan::with('budgetLines')->firstOrFail();
        $this->assertSame(106500043.25, $plan->total_before);
        $this->assertSame(212501250.0, $plan->total_after);
        $this->assertStringContainsString('Rp106.500.043,25', $plan->report->description);
    }

    public function test_selected_sub_activity_must_belong_to_selected_activity(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $data = $this->validPlanData();
        $data['plan']['activity_code'] = '1.05.01.2.09';

        $this->actingAs($staff)
            ->from('/perencanaan/create')
            ->post('/perencanaan', $data)
            ->assertRedirect('/perencanaan/create')
            ->assertSessionHasErrors('plan.sub_activity_code');

        $this->assertDatabaseCount('sub_activity_plans', 0);
    }

    public function test_selected_budget_description_must_belong_to_selected_account(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $data = $this->validPlanData();
        $data['budget_lines'][0]['description'] = 'Pemeliharaan Pompa Air';

        $this->actingAs($staff)
            ->from('/perencanaan/create')
            ->post('/perencanaan', $data)
            ->assertRedirect('/perencanaan/create')
            ->assertSessionHasErrors('budget_lines.0.description');

        $this->assertDatabaseCount('sub_activity_plans', 0);
    }

    private function validPlanData(string $unitPrice = '23000'): array
    {
        return [
            'plan' => [
                'year' => '2026',
                'organization_unit' => '1.05.0.00.0.00.03.0000 - Badan Penanggulangan Bencana Daerah',
                'sub_organization_unit' => '1.05.0.00.0.00.03.0000 - Badan Penanggulangan Bencana Daerah',
                'program_code' => '1.05.01',
                'activity_code' => '1.05.01.2.06',
                'sub_activity_code' => '1.05.01.2.06.0009',
                'funding_source' => 'Pendapatan Asli Daerah',
                'location' => 'Semua Kota/Kabupaten',
                'implementation_time' => 'Januari s.d. Desember',
            ],
            'indicators' => [[
                'category' => 'Keluaran',
                'indicator_before' => 'Jumlah dokumen',
                'benchmark_before' => 'Dokumen monitoring',
                'target_before' => '2 Dokumen',
                'indicator_after' => 'Jumlah dokumen',
                'benchmark_after' => 'Dokumen monitoring',
                'target_after' => '2 Dokumen',
            ]],
            'budget_lines' => [[
                'account_code' => '5.1.02.01.001.00052',
                'description' => 'Jamuan Makan Rapat Koordinasi Organisasi',
                'coefficient_before' => '85',
                'unit_before' => 'Orang/Hari',
                'unit_price_before' => $unitPrice,
                'tax_before' => '0',
                'coefficient_after' => '85',
                'unit_after' => 'Orang/Hari',
                'unit_price_after' => $unitPrice,
                'tax_after' => '0',
            ]],
        ];
    }
}
