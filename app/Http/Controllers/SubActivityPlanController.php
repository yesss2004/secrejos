<?php

namespace App\Http\Controllers;

use App\Models\SubActivityPlan;
use App\Support\ActivityLogger;
use App\Support\MoneyInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubActivityPlanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'year']);
        $plans = SubActivityPlan::with(['user', 'budgetLines'])
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $years = SubActivityPlan::query()->select('year')->distinct()->orderByDesc('year')->pluck('year');
        $currentYearCount = SubActivityPlan::where('year', now()->year)->count();

        return view('plans.index', compact('plans', 'years', 'filters', 'currentYearCount'));
    }

    public function create(): View
    {
        return view('plans.create', [
            'plan' => null,
            'catalog' => config('planning_catalog'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePlan($request);

        $plan = DB::transaction(function () use ($validated, $request) {
            $plan = SubActivityPlan::create([
                ...$validated['plan'],
                'user_id' => $request->user()->id,
            ]);
            $this->syncDetails($plan, $validated);
            $this->syncReport($plan, $validated);

            return $plan;
        });
        $report = $plan->report()->firstOrFail();

        ActivityLogger::log('created', 'Membuat perencanaan subkegiatan dan laporan "'.$plan->sub_activity_name.'"', $plan);

        return redirect()
            ->route('reports.show', $report)
            ->with('success', 'Perencanaan berhasil disimpan dan masuk ke Laporan & Rekapitulasi.');
    }

    public function show(SubActivityPlan $plan): View
    {
        $plan->load(['user', 'indicators', 'budgetLines']);

        return view('plans.show', compact('plan'));
    }

    public function edit(SubActivityPlan $plan): View
    {
        $this->authorizePlanEdit($plan);
        $plan->load(['indicators', 'budgetLines']);

        return view('plans.edit', [
            'plan' => $plan,
            'catalog' => config('planning_catalog'),
        ]);
    }

    public function update(Request $request, SubActivityPlan $plan): RedirectResponse
    {
        $this->authorizePlanEdit($plan);
        $validated = $this->validatePlan($request, $plan);

        DB::transaction(function () use ($plan, $validated) {
            $plan->update($validated['plan']);
            $plan->indicators()->delete();
            $plan->budgetLines()->delete();
            $this->syncDetails($plan, $validated);
            $this->syncReport($plan, $validated);
        });
        $report = $plan->report()->firstOrFail();

        ActivityLogger::log('updated', 'Memperbarui perencanaan subkegiatan dan laporan "'.$plan->sub_activity_name.'"', $plan);

        return redirect()
            ->route('reports.show', $report)
            ->with('success', 'Perencanaan dan laporan rekap berhasil diperbarui.');
    }

    public function destroy(SubActivityPlan $plan): RedirectResponse
    {
        $this->authorizePlanEdit($plan);
        $name = $plan->sub_activity_name;
        $plan->delete();

        ActivityLogger::log('deleted', 'Menghapus perencanaan subkegiatan "'.$name.'"', null);

        return redirect()->route('plans.index')->with('success', 'Perencanaan berhasil dihapus.');
    }

    public function print(SubActivityPlan $plan): View
    {
        $plan->load(['user', 'indicators', 'budgetLines']);

        return view('plans.print', compact('plan'));
    }

    public function excel(SubActivityPlan $plan): StreamedResponse
    {
        $plan->load(['user', 'indicators', 'budgetLines']);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('DPA Rincian Belanja');
        $sheet->mergeCells('A1:S1');
        $sheet->setCellValue('A1', 'PERUBAHAN DOKUMEN PELAKSANAAN ANGGARAN SATUAN KERJA PERANGKAT DAERAH');
        $sheet->mergeCells('A2:S2');
        $sheet->setCellValue('A2', 'KOTA YOGYAKARTA - TAHUN ANGGARAN '.$plan->year);

        $meta = [
            ['Urusan Pemerintahan', '1 - URUSAN PEMERINTAHAN WAJIB YANG BERKAITAN DENGAN PELAYANAN DASAR'],
            ['Bidang Urusan', '1.05 - URUSAN PEMERINTAHAN BIDANG KETENTERAMAN DAN KETERTIBAN UMUM SERTA PERLINDUNGAN MASYARAKAT'],
            ['Program', $plan->program_code.' - '.$plan->program_name],
            ['Kegiatan', $plan->activity_code.' - '.$plan->activity_name],
            ['Organisasi', $plan->organization_unit],
            ['Subkegiatan', $plan->sub_activity_code.' - '.$plan->sub_activity_name],
            ['Sumber Pendanaan', $plan->funding_source ?: '-'],
            ['Lokasi', $plan->location ?: '-'],
            ['Waktu Pelaksanaan', $plan->implementation_time ?: '-'],
            ['Keluaran Subkegiatan', $plan->output ?: '-'],
        ];
        $row = 4;
        foreach ($meta as [$label, $value]) {
            $sheet->setCellValue('A'.$row, $label);
            $sheet->mergeCells('B'.$row.':S'.$row);
            $sheet->setCellValue('B'.$row, $value);
            $row++;
        }

        $row++;
        $sheet->mergeCells('A'.$row.':S'.$row);
        $sheet->setCellValue('A'.$row, 'INDIKATOR DAN TOLAK UKUR KINERJA KEGIATAN');
        $indicatorHeader = $row + 1;
        $sheet->mergeCells('A'.$indicatorHeader.':A'.($indicatorHeader + 1));
        $sheet->setCellValue('A'.$indicatorHeader, 'Indikator');
        $sheet->mergeCells('B'.$indicatorHeader.':J'.$indicatorHeader);
        $sheet->setCellValue('B'.$indicatorHeader, 'Sebelum');
        $sheet->mergeCells('K'.$indicatorHeader.':S'.$indicatorHeader);
        $sheet->setCellValue('K'.$indicatorHeader, 'Setelah');
        $sheet->setCellValue('B'.($indicatorHeader + 1), 'Tolak Ukur Kerja');
        $sheet->setCellValue('J'.($indicatorHeader + 1), 'Target Kinerja');
        $sheet->setCellValue('K'.($indicatorHeader + 1), 'Tolak Ukur Kerja');
        $sheet->setCellValue('S'.($indicatorHeader + 1), 'Target Kinerja');

        $row = $indicatorHeader + 2;
        foreach ($plan->indicators as $indicator) {
            $sheet->setCellValue('A'.$row, $indicator->category);
            $sheet->mergeCells('B'.$row.':I'.$row);
            $sheet->setCellValue('B'.$row, $indicator->benchmark_before);
            $sheet->setCellValue('J'.$row, $indicator->target_before);
            $sheet->mergeCells('K'.$row.':R'.$row);
            $sheet->setCellValue('K'.$row, $indicator->benchmark_after);
            $sheet->setCellValue('S'.$row, $indicator->target_after);
            $row++;
        }

        $row++;
        $sheet->mergeCells('A'.$row.':S'.$row);
        $sheet->setCellValue('A'.$row, 'RINCIAN BELANJA');
        $budgetHeader = $row + 1;
        $headers = ['A' => 'Kode Rekening', 'C' => 'Uraian', 'E' => 'Sebelum', 'K' => 'Setelah', 'R' => 'Bertambah / Berkurang'];
        $sheet->mergeCells('A'.$budgetHeader.':B'.$budgetHeader);
        $sheet->mergeCells('C'.$budgetHeader.':D'.$budgetHeader);
        $sheet->mergeCells('E'.$budgetHeader.':J'.$budgetHeader);
        $sheet->mergeCells('K'.$budgetHeader.':Q'.$budgetHeader);
        $sheet->mergeCells('R'.$budgetHeader.':S'.$budgetHeader);
        $sheet->setCellValue('A'.$budgetHeader, $headers['A']);
        $sheet->setCellValue('C'.$budgetHeader, $headers['C']);
        $sheet->setCellValue('E'.$budgetHeader, $headers['E']);
        $sheet->setCellValue('K'.$budgetHeader, $headers['K']);
        $sheet->setCellValue('R'.$budgetHeader, $headers['R']);

        $detailHeader = $budgetHeader + 1;
        $detailLabels = ['E'=>'Koef.','F'=>'Satuan','G'=>'Harga','H'=>'PPN','I'=>'Jumlah','K'=>'Koef.','L'=>'Satuan','M'=>'Harga','N'=>'PPN','O'=>'Jumlah'];
        foreach ($detailLabels as $column => $label) {
            $sheet->setCellValue($column.$detailHeader, $label);
        }

        $row = $detailHeader + 1;
        foreach ($plan->budgetLines as $line) {
            $sheet->mergeCells('A'.$row.':B'.$row);
            $sheet->setCellValue('A'.$row, $line->account_code);
            $sheet->mergeCells('C'.$row.':D'.$row);
            $sheet->setCellValue('C'.$row, $line->description);
            $sheet->setCellValue('E'.$row, $line->coefficient_before);
            $sheet->setCellValue('F'.$row, $line->unit_before);
            $sheet->setCellValue('G'.$row, $line->unit_price_before);
            $sheet->setCellValue('H'.$row, $line->tax_before);
            $sheet->setCellValue('I'.$row, $line->before_total);
            $sheet->setCellValue('K'.$row, $line->coefficient_after);
            $sheet->setCellValue('L'.$row, $line->unit_after);
            $sheet->setCellValue('M'.$row, $line->unit_price_after);
            $sheet->setCellValue('N'.$row, $line->tax_after);
            $sheet->setCellValue('O'.$row, $line->after_total);
            $sheet->mergeCells('R'.$row.':S'.$row);
            $sheet->setCellValue('R'.$row, $line->difference);
            $row++;
        }

        $sheet->mergeCells('A'.$row.':H'.$row);
        $sheet->setCellValue('A'.$row, 'JUMLAH ANGGARAN SEBELUM');
        $sheet->setCellValue('I'.$row, $plan->total_before);
        $sheet->mergeCells('K'.$row.':N'.$row);
        $sheet->setCellValue('K'.$row, 'JUMLAH ANGGARAN SESUDAH');
        $sheet->setCellValue('O'.$row, $plan->total_after);
        $sheet->mergeCells('R'.$row.':S'.$row);
        $sheet->setCellValue('R'.$row, $plan->total_after - $plan->total_before);

        $sheet->mergeCells('A1:S1');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1:S2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A'.$indicatorHeader.':S'.$row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A'.$budgetHeader.':S'.$row)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);

        foreach (range('A', 'S') as $column) {
            $sheet->getColumnDimension($column)->setWidth(9);
        }
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4);
        $sheet->getPageMargins()->setTop(0.25)->setRight(0.25)->setBottom(0.25)->setLeft(0.25);

        $filename = 'DPA-'.$plan->sub_activity_code.'-'.$plan->year.'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function validatePlan(Request $request, ?SubActivityPlan $plan = null): array
    {
        $catalog = config('planning_catalog');
        $budgetLines = $request->input('budget_lines');
        if (is_array($budgetLines)) {
            foreach ($budgetLines as $index => $line) {
                if (! is_array($line)) {
                    continue;
                }

                foreach (['unit_price_before', 'tax_before', 'unit_price_after', 'tax_after'] as $field) {
                    if (array_key_exists($field, $line)) {
                        $budgetLines[$index][$field] = MoneyInput::normalize($line[$field]);
                    }
                }
            }

            $request->merge(['budget_lines' => $budgetLines]);
        }

        $validated = $request->validate([
            'plan.year' => ['required', 'integer', 'digits:4', 'min:2000', 'max:'.(now()->year + 5)],
            'plan.organization_unit' => ['required', 'string', 'max:160', Rule::in($this->organizationOptions($catalog, $plan, 'organization_unit'))],
            'plan.sub_organization_unit' => ['nullable', 'string', 'max:160', Rule::in($this->organizationOptions($catalog, $plan, 'sub_organization_unit'))],
            'plan.program_code' => ['required', 'string', 'max:40', Rule::in(array_filter([$catalog['program']['code'], $plan?->program_code]))],
            'plan.activity_code' => ['required', 'string', 'max:40', Rule::in(array_filter([...array_keys($catalog['activities']), $plan?->activity_code]))],
            'plan.sub_activity_code' => ['required', 'string', 'max:40', Rule::in(array_filter([...$this->subActivityCodes($catalog), $plan?->sub_activity_code]))],
            'plan.spm' => ['nullable', 'string', 'max:160'],
            'plan.service_type' => ['nullable', 'string', 'max:160'],
            'plan.funding_source' => ['nullable', 'string', 'max:160'],
            'plan.location' => ['nullable', 'string', 'max:200'],
            'plan.implementation_time' => ['nullable', 'string', 'max:100'],
            'plan.target_group' => ['nullable', 'string', 'max:200'],
            'plan.output' => ['nullable', 'string', 'max:200'],
            'indicators' => ['required', 'array', 'min:1', 'max:30'],
            'indicators.*.category' => ['required', 'string', 'max:80'],
            'indicators.*.indicator_before' => ['required', 'string', 'max:200'],
            'indicators.*.benchmark_before' => ['required', 'string', 'max:1000'],
            'indicators.*.target_before' => ['required', 'string', 'max:160'],
            'indicators.*.indicator_after' => ['required', 'string', 'max:200'],
            'indicators.*.benchmark_after' => ['required', 'string', 'max:1000'],
            'indicators.*.target_after' => ['required', 'string', 'max:160'],
            'budget_lines' => ['required', 'array', 'min:1', 'max:100'],
            'budget_lines.*.account_code' => ['nullable', 'string', 'max:60'],
            'budget_lines.*.description' => ['required', 'string', 'max:2000'],
            'budget_lines.*.coefficient_before' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'budget_lines.*.unit_before' => ['nullable', 'string', 'max:80'],
            'budget_lines.*.unit_price_before' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'budget_lines.*.tax_before' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'budget_lines.*.coefficient_after' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'budget_lines.*.unit_after' => ['nullable', 'string', 'max:80'],
            'budget_lines.*.unit_price_after' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'budget_lines.*.tax_after' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ], [], [
            'plan.year' => 'tahun anggaran',
            'plan.organization_unit' => 'unit organisasi',
            'plan.program_name' => 'nama program',
            'plan.activity_name' => 'nama kegiatan',
            'plan.sub_activity_code' => 'kode subkegiatan',
            'plan.sub_activity_name' => 'nama subkegiatan',
            'indicators.*.category' => 'kelompok indikator',
            'indicators.*.benchmark_before' => 'tolok ukur sebelum',
            'indicators.*.benchmark_after' => 'tolok ukur sesudah',
            'budget_lines.*.description' => 'uraian anggaran',
        ]);

        $existingBudgetPairs = $plan
            ? $plan->budgetLines()->get()->map(fn ($line) => ($line->account_code ?? '')."\0".$line->description)->all()
            : [];
        foreach ($validated['budget_lines'] as $index => $line) {
            $accountCode = $line['account_code'] ?? '';
            $isCatalogPair = in_array($line['description'], $catalog['accounts'][$accountCode]['items'] ?? [], true);
            $isExistingPair = in_array($accountCode."\0".$line['description'], $existingBudgetPairs, true);

            if (! $isCatalogPair && ! $isExistingPair) {
                throw ValidationException::withMessages([
                    "budget_lines.$index.description" => 'Pilih uraian yang sesuai dengan kode rekening.',
                ]);
            }
        }

        $activity = $catalog['activities'][$validated['plan']['activity_code']] ?? null;
        $subActivityCode = $validated['plan']['sub_activity_code'];
        $subActivityActivityCode = null;
        $subActivityName = null;
        foreach ($catalog['activities'] as $activityCode => $activityOption) {
            if (array_key_exists($subActivityCode, $activityOption['sub_activities'])) {
                $subActivityActivityCode = $activityCode;
                $subActivityName = $activityOption['sub_activities'][$subActivityCode];
                break;
            }
        }

        $isExistingPair = $plan
            && $validated['plan']['activity_code'] === $plan->activity_code
            && $subActivityCode === $plan->sub_activity_code;
        if (($subActivityActivityCode !== null && $subActivityActivityCode !== $validated['plan']['activity_code'])
            || ($subActivityActivityCode === null && ! $isExistingPair)) {
            throw ValidationException::withMessages([
                'plan.sub_activity_code' => 'Subkegiatan harus sesuai dengan kegiatan yang dipilih.',
            ]);
        }

        $validated['plan']['program_name'] = $validated['plan']['program_code'] === $catalog['program']['code']
            ? $catalog['program']['name']
            : $plan->program_name;
        $validated['plan']['activity_name'] = $activity['name'] ?? $plan->activity_name;
        $validated['plan']['sub_activity_name'] = $subActivityName ?? $plan->sub_activity_name;

        return $validated;
    }

    private function organizationOptions(array $catalog, ?SubActivityPlan $plan, string $field): array
    {
        $options = collect($catalog['organizations'])
            ->map(fn (string $name, string $code) => $code.' - '.$name)
            ->values()
            ->all();

        if ($plan?->{$field} && ! in_array($plan->{$field}, $options, true)) {
            $options[] = $plan->{$field};
        }

        return $options;
    }

    private function subActivityCodes(array $catalog): array
    {
        return collect($catalog['activities'])
            ->flatMap(fn (array $activity) => array_keys($activity['sub_activities']))
            ->all();
    }

    private function syncDetails(SubActivityPlan $plan, array $validated): void
    {
        foreach ($validated['indicators'] as $index => $indicator) {
            $plan->indicators()->create([...$indicator, 'sort_order' => $index]);
        }

        foreach ($validated['budget_lines'] as $index => $line) {
            $plan->budgetLines()->create([...$line, 'sort_order' => $index]);
        }
    }

    private function syncReport(SubActivityPlan $plan, array $validated): void
    {
        $budgetLines = collect($validated['budget_lines']);
        $totalBefore = $budgetLines->sum(fn (array $line) => ($line['coefficient_before'] * $line['unit_price_before']) + $line['tax_before']);
        $totalAfter = $budgetLines->sum(fn (array $line) => ($line['coefficient_after'] * $line['unit_price_after']) + $line['tax_after']);
        $title = Str::limit($plan->sub_activity_code.' - '.$plan->sub_activity_name, 160, '');
        $description = implode("\n", [
            'Laporan ini dibuat otomatis dari dokumen perencanaan subkegiatan.',
            'Kode subkegiatan: '.$plan->sub_activity_code,
            'Nama subkegiatan: '.$plan->sub_activity_name,
            'Unit organisasi: '.$plan->organization_unit,
            'Program: '.$plan->program_name,
            'Kegiatan: '.$plan->activity_name,
            'Sumber pendanaan: '.($plan->funding_source ?: 'Belum diisi'),
            'Total anggaran sebelum: Rp'.number_format($totalBefore, 2, ',', '.'),
            'Total anggaran sesudah: Rp'.number_format($totalAfter, 2, ',', '.'),
            'Selisih anggaran: Rp'.number_format($totalAfter - $totalBefore, 2, ',', '.'),
            'Rincian indikator dan anggaran tersedia pada dokumen perencanaan terkait.',
        ]);

        $report = $plan->report;
        if (! $report) {
            $plan->report()->create([
                'title' => $title,
                'type' => 'tahunan',
                'year' => $plan->year,
                'description' => $description,
                'status' => 'pending',
                'user_id' => $plan->user_id,
            ]);

            return;
        }

        $report->update([
            'title' => $title,
            'type' => 'tahunan',
            'year' => $plan->year,
            'month' => null,
            'description' => $description,
            'status' => 'pending',
            'reviewer_id' => null,
            'review_note' => null,
            'reviewed_at' => null,
        ]);
    }

    private function authorizePlanEdit(SubActivityPlan $plan): void
    {
        abort_unless($plan->canBeEditedBy(request()->user()), 403);
    }
}
