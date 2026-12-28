<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AssetRecord;
use App\Models\Issue;
use App\Models\Letter;
use App\Models\Report;
use App\Models\ReportAttachment;
use App\Models\SubActivityPlan;
use App\Models\TargetSchedule;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $userTargets = TargetSchedule::query();
        $targetStats = (clone $userTargets)
            ->selectRaw(
                'COUNT(*) AS total, '
                .'COALESCE(AVG(progress), 0) AS average_progress, '
                .'SUM(CASE WHEN status <> ? AND due_date BETWEEN ? AND ? THEN 1 ELSE 0 END) AS upcoming, '
                .'SUM(CASE WHEN status <> ? AND due_date < ? THEN 1 ELSE 0 END) AS overdue, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed',
                ['selesai', today()->toDateString(), today()->addDays(7)->toDateString(), 'selesai', today()->toDateString(), 'selesai']
            )
            ->first();

        $totalTargets = (int) ($targetStats->total ?? 0);
        $averageProgress = (int) round((float) ($targetStats->average_progress ?? 0));
        $upcomingTargets = (int) ($targetStats->upcoming ?? 0);
        $overdueTargets = (int) ($targetStats->overdue ?? 0);
        $completedTargets = (int) ($targetStats->completed ?? 0);
        $reportCount = Report::count();
        $pendingReportCount = Report::where('status', 'pending')->count();
        $attachmentCount = ReportAttachment::count();
        $targets = (clone $userTargets)
            ->orderByRaw("CASE WHEN status = 'selesai' THEN 1 ELSE 0 END")
            ->orderBy('due_date')
            ->take(12)
            ->get();
        $recentIssues = $user->canReview()
            ? Issue::query()->latest()->take(5)->get()
            : $user->issues()->latest()->take(5)->get();

        $openIssues = Issue::query()->where('status', '!=', 'selesai')->count();
        $highPriorityIssues = Issue::query()
            ->where('status', '!=', 'selesai')
            ->where('priority', 'tinggi')
            ->count();

        $lettersThisMonth = Letter::query()
            ->whereBetween('letter_date', [today()->startOfMonth(), today()->endOfMonth()])
            ->count();
        $incomingLetters = Letter::query()->where('type', 'masuk')->count();
        $newLettersCount = Letter::query()
            ->where('user_id', $user->id)
            ->where('status', 'baru')
            ->count();

        $vehicleCount = Vehicle::query()->count();
        $assetRecordCount = AssetRecord::query()->count();
        $planCount = SubActivityPlan::query()->count();
        $activeUserCount = User::query()->where('is_active', true)->count();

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

        $isSampled = $totalTargets === 0;

        if ($isSampled) {
            $categoryProgress = collect([
                ['label' => 'Perencanaan', 'progress' => 84],
                ['label' => 'Umum', 'progress' => 76],
                ['label' => 'Keuangan', 'progress' => 68],
                ['label' => 'SDM', 'progress' => 72],
            ]);
        }

        $targetRows = $targets->take(5)->map(fn (TargetSchedule $target) => [
            'title' => $target->title,
            'realization' => $target->realization ?: 'Belum ada realisasi.',
            'progress' => $target->progress,
            'due_date' => $target->due_date
                ? $target->due_date->locale('id')->translatedFormat('d M Y')
                : '-',
            'priority' => $target->priority ?: 'rendah',
            'status' => $target->status ?: 'berjalan',
        ])->values();

        if ($targetRows->isEmpty()) {
            $targetRows = $this->sampleTargets();
        }

        $issueRows = $recentIssues->map(fn (Issue $issue) => [
            'title' => $issue->title,
            'follow_up' => $issue->follow_up ?: 'Belum ada tindak lanjut.',
            'priority' => $issue->priority ?: 'rendah',
            'status' => $issue->status ?: 'terbuka',
            'author' => $issue->user?->name,
        ])->values();

        if ($issueRows->isEmpty()) {
            $issueRows = $this->sampleIssues();
        }

        $letterRows = Letter::query()
            ->latest('letter_date')
            ->latest('id')
            ->take(4)
            ->get()
            ->map(fn (Letter $letter) => [
                'reference' => $letter->reference_number,
                'title' => $letter->title,
                'type' => $letter->type === 'keluar' ? 'Keluar' : 'Masuk',
                'status' => $letter->status_label,
                'status_tone' => $letter->status_tone,
                'date' => $letter->letter_date?->locale('id')->translatedFormat('d M') ?? '-',
            ])->values();

        if ($letterRows->isEmpty()) {
            $letterRows = $this->sampleLetters();
        }

        $assetRows = Vehicle::query()
            ->latest()
            ->take(4)
            ->get()
            ->map(fn (Vehicle $vehicle) => [
                'name' => trim(($vehicle->vehicle_brand ?: 'Kendaraan').' '.$vehicle->vehicle_type),
                'detail' => $vehicle->license_plate,
                'meta' => $vehicle->vehicle_type ?: 'Aset',
            ])->values();

        if ($assetRows->isEmpty()) {
            $assetRows = collect([
                ['name' => 'Toyota Rush', 'detail' => 'AB 1024 XY', 'meta' => 'R4'],
                ['name' => 'Honda Vario', 'detail' => 'AB 4321 CD', 'meta' => 'R2'],
                ['name' => 'AC Split 2 PK', 'detail' => 'Ruang Sekretariat', 'meta' => 'Elektronik'],
                ['name' => 'Pompa Air', 'detail' => 'Pos 1', 'meta' => 'Fasilitas'],
            ]);
        }

        $activityRows = Activity::query()
            ->with('user')
            ->latest()
            ->take(4)
            ->get()
            ->map(fn (Activity $activity) => [
                'description' => $activity->description,
                'action' => $activity->action,
                'author' => $activity->user?->name,
                'time' => $activity->created_at->diffForHumans(),
            ])->values();

        if ($activityRows->isEmpty()) {
            $activityRows = $this->sampleActivities();
        }

        $activityCounts = Activity::query()
            ->where('created_at', '>=', today()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $weeklyTrend = collect(range(6, 0))->map(function (int $daysAgo) use ($activityCounts) {
            $date = today()->subDays($daysAgo);

            return [
                'label' => $date->locale('id')->isoFormat('ddd'),
                'full_label' => $date->locale('id')->translatedFormat('d M'),
                'value' => (int) ($activityCounts[$date->toDateString()] ?? 0),
            ];
        });

        if ($weeklyTrend->sum('value') === 0) {
            $sampleValues = [14, 22, 18, 27, 21, 32, 26];
            $weeklyTrend = $weeklyTrend->values()->map(fn (array $point, int $index) => [
                ...$point,
                'value' => $sampleValues[$index],
            ]);
        }

        $trendTotal = (int) $weeklyTrend->sum('value');
        $trendPeak = max(1, (int) $weeklyTrend->max('value'));

        $agendaRows = collect([
            ['date' => today()->addDay(), 'title' => 'Rapat koordinasi sekretariat', 'time' => '08.30', 'tone' => 'emerald'],
            ['date' => today()->addDays(2), 'title' => 'Verifikasi laporan kinerja', 'time' => '10.00', 'tone' => 'sky'],
            ['date' => today()->addDays(4), 'title' => 'Pemutakhiran arsip persuratan', 'time' => '13.30', 'tone' => 'amber'],
        ])->map(fn (array $agenda) => [
            ...$agenda,
            'day' => $agenda['date']->locale('id')->translatedFormat('d'),
            'month' => $agenda['date']->locale('id')->translatedFormat('M'),
        ]);

        $period = now()->locale('id')->translatedFormat('F Y');
        $todayLabel = now()->locale('id')->translatedFormat('l, d F Y');
        $greeting = match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 19 => 'Selamat sore',
            default => 'Selamat malam',
        };
        $firstName = Str::of($user->name)->squish()->explode(' ')->first();

        $summary = [
            'targets' => $totalTargets > 0 ? $totalTargets : 18,
            'progress' => $totalTargets > 0 ? $averageProgress : 74,
            'issues' => $openIssues > 0 ? $openIssues : 4,
            'letters' => $lettersThisMonth > 0 ? $lettersThisMonth : 12,
        ];

        return view('dashboard', compact(
            'user',
            'totalTargets',
            'averageProgress',
            'upcomingTargets',
            'overdueTargets',
            'completedTargets',
            'reportCount',
            'pendingReportCount',
            'attachmentCount',
            'openIssues',
            'highPriorityIssues',
            'lettersThisMonth',
            'incomingLetters',
            'newLettersCount',
            'vehicleCount',
            'assetRecordCount',
            'planCount',
            'activeUserCount',
            'targetRows',
            'issueRows',
            'letterRows',
            'assetRows',
            'activityRows',
            'weeklyTrend',
            'trendTotal',
            'trendPeak',
            'agendaRows',
            'categoryProgress',
            'period',
            'todayLabel',
            'greeting',
            'firstName',
            'summary',
            'isSampled',
        ));
    }

    private function sampleTargets(): \Illuminate\Support\Collection
    {
        return collect([
            [
                'title' => 'Penyusunan laporan kinerja triwulan IV',
                'realization' => 'Draf laporan telah disusun dan menunggu verifikasi pimpinan.',
                'progress' => 82,
                'due_date' => today()->addDays(2)->locale('id')->translatedFormat('d M Y'),
                'priority' => 'tinggi',
                'status' => 'berjalan',
            ],
            [
                'title' => 'Pemutakhiran arsip persuratan dinas',
                'realization' => '210 dari 240 berkas telah dipindai dan diunggah.',
                'progress' => 88,
                'due_date' => today()->addDays(4)->locale('id')->translatedFormat('d M Y'),
                'priority' => 'sedang',
                'status' => 'berjalan',
            ],
            [
                'title' => 'Rekonsiliasi anggaran perjalanan dinas',
                'realization' => 'Verifikasi bukti pengeluaran tahap kedua sedang berlangsung.',
                'progress' => 64,
                'due_date' => today()->addDays(6)->locale('id')->translatedFormat('d M Y'),
                'priority' => 'sedang',
                'status' => 'berjalan',
            ],
            [
                'title' => 'Pemeriksaan berkala kendaraan operasional',
                'realization' => 'Delapan kendaraan telah selesai diperiksa.',
                'progress' => 71,
                'due_date' => today()->addDays(8)->locale('id')->translatedFormat('d M Y'),
                'priority' => 'rendah',
                'status' => 'berjalan',
            ],
        ]);
    }

    private function sampleIssues(): \Illuminate\Support\Collection
    {
        return collect([
            ['title' => 'Berkas SPJ belum lengkap', 'follow_up' => 'Koordinasikan dengan subbagian keuangan untuk melengkapi bukti.', 'priority' => 'tinggi', 'status' => 'terbuka', 'author' => 'Intan Prameswari'],
            ['title' => 'Akses ruang arsip terbatas', 'follow_up' => 'Pengajuan penambahan kunci sedang diproses.', 'priority' => 'sedang', 'status' => 'ditangani', 'author' => 'Raka Saputra'],
            ['title' => 'Jadwal rapat bersamaan', 'follow_up' => 'Agenda rapat telah disesuaikan dengan pimpinan.', 'priority' => 'rendah', 'status' => 'ditangani', 'author' => 'Nadia Kusuma'],
        ]);
    }

    private function sampleLetters(): \Illuminate\Support\Collection
    {
        return collect([
            ['reference' => 'SM/214/XII/2026', 'title' => 'Undangan rapat evaluasi kinerja', 'type' => 'Masuk', 'status' => 'Baru', 'status_tone' => 'sky', 'date' => '12 Des'],
            ['reference' => 'SK/118/XII/2026', 'title' => 'Surat tugas monitoring kegiatan', 'type' => 'Keluar', 'status' => 'Diproses', 'status_tone' => 'amber', 'date' => '11 Des'],
            ['reference' => 'ND/097/XII/2026', 'title' => 'Nota dinas permohonan anggaran', 'type' => 'Keluar', 'status' => 'Selesai', 'status_tone' => 'emerald', 'date' => '09 Des'],
            ['reference' => 'SM/209/XII/2026', 'title' => 'Pemberitahuan pemeliharaan arsip', 'type' => 'Masuk', 'status' => 'Diarsipkan', 'status_tone' => 'slate', 'date' => '08 Des'],
        ]);
    }

    private function sampleActivities(): \Illuminate\Support\Collection
    {
        return collect([
            ['description' => 'Memperbarui status laporan kinerja triwulan IV.', 'action' => 'update', 'author' => 'Intan Prameswari', 'time' => '12 menit lalu'],
            ['description' => 'Menambahkan arsip surat masuk nomor SM/214/XII/2026.', 'action' => 'create', 'author' => 'Raka Saputra', 'time' => '48 menit lalu'],
            ['description' => 'Memverifikasi kendala berkas SPJ subbagian keuangan.', 'action' => 'verify', 'author' => 'Nadia Kusuma', 'time' => '2 jam lalu'],
            ['description' => 'Mengunggah bukti pemeliharaan kendaraan operasional.', 'action' => 'upload', 'author' => 'Bagas Pratama', 'time' => '3 jam lalu'],
        ]);
    }
}
