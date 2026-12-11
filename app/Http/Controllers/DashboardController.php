<?php

namespace App\Http\Controllers;

use App\Models\ReportAttachment;
use App\Models\Report;
use App\Models\Issue;
use App\Models\TargetSchedule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $userTargets = TargetSchedule::query();
        $totalTargets = (clone $userTargets)->count();
        $averageProgress = (int) round((float) (clone $userTargets)->avg('progress'));
        $upcomingTargets = (clone $userTargets)
            ->where('status', '!=', 'selesai')
            ->whereBetween('due_date', [today(), today()->addDays(7)])
            ->count();
        $reportCount = Report::count();
        $attachmentCount = ReportAttachment::count();
        $targets = (clone $userTargets)
            ->orderByRaw("CASE WHEN status = 'selesai' THEN 1 ELSE 0 END")
            ->orderBy('due_date')
            ->take(12)
            ->get();
        $recentIssues = $user->canReview()
            ? Issue::query()->latest()->take(5)->get()
            : $user->issues()->latest()->take(5)->get();
        $categoryProgress = collect([
            'Perencanaan' => ['perencana', 'anggaran', 'subkegiatan', 'dpa'],
            'Umum' => ['umum', 'administrasi', 'rapat', 'sekretariat'],
            'Keuangan' => ['keuangan', 'pajak', 'anggaran', 'biaya', 'bayar'],
            'SDM' => ['sdm', 'pegawai', 'kinerja', 'tenaga'],
        ])->map(function (array $keywords, string $label) use ($targets) {
            $matching = $targets->filter(function ($target) use ($keywords) {
                $text = strtolower(($target->title ?? '').' '.($target->description ?? '').' '.($target->realization ?? ''));

                foreach ($keywords as $keyword) {
                    if (str_contains($text, $keyword)) {
                        return true;
                    }
                }

                return false;
            });

            return [
                'label' => $label,
                'progress' => $matching->isNotEmpty()
                    ? (int) round((float) $matching->avg('progress'))
                    : 0,
            ];
        })->values();
        $period = now()->locale('id')->translatedFormat('F Y');

        return view('dashboard', compact(
            'user',
            'totalTargets',
            'averageProgress',
            'upcomingTargets',
            'reportCount',
            'attachmentCount',
            'targets',
            'recentIssues',
            'categoryProgress',
            'period',
        ));
    }
}
