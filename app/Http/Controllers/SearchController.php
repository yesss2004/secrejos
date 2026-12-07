<?php

namespace App\Http\Controllers;

use App\Models\AssetRecord;
use App\Models\Issue;
use App\Models\Letter;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $query = trim((string) $request->get('q', ''));

        $reports = collect();
        $letters = collect();
        $assets = collect();
        $issues = collect();
        $canAccessLetters = $request->user()->hasAnyRole(['admin', 'operator']);
        $canAccessIssues = $request->user()->hasAnyRole(['admin', 'operator', 'verifikator']);
        $showDashboardResult = false;

        if (strlen($query) >= 2) {
            $normalizedQuery = mb_strtolower($query);
            $showDashboardResult = collect(['dashboard', 'dasboard', 'beranda', 'monitoring', 'ringkasan'])
                ->contains(fn (string $keyword) => str_starts_with($keyword, $normalizedQuery)
                    || str_contains($normalizedQuery, $keyword));

            $reports = Report::with(['user', 'attachments'])
                ->where(function ($builder) use ($query) {
                    $builder->where('title', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%");
                })
                ->latest()
                ->take(10)
                ->get();

            if ($canAccessLetters) {
                $letters = Letter::with('user')
                    ->where(function ($builder) use ($query) {
                        $builder->where('title', 'like', "%{$query}%")
                            ->orWhere('reference_number', 'like', "%{$query}%")
                            ->orWhere('correspondent', 'like', "%{$query}%")
                            ->orWhere('description', 'like', "%{$query}%");
                    })
                    ->latest('letter_date')
                    ->take(10)
                    ->get();
            }

            $assetsQuery = AssetRecord::query();
            if (strcasecmp($query, 'aset') !== 0 && strcasecmp($query, 'asset') !== 0) {
                $assetsQuery->where(function ($builder) use ($query) {
                    foreach ([
                        'section',
                        'category',
                        'vehicle_brand',
                        'license_plate',
                        'vehicle_type',
                        'item_name',
                        'details',
                    ] as $index => $column) {
                        $method = $index === 0 ? 'where' : 'orWhere';
                        $builder->{$method}($column, 'like', "%{$query}%");
                    }
                });
            }

            $assets = $assetsQuery
                ->latest('activity_date')
                ->take(10)
                ->get();

            if ($canAccessIssues) {
                $issueQuery = $request->user()->canReview()
                    ? Issue::query()
                    : $request->user()->issues();

                if (strcasecmp($query, 'kendala') !== 0 && strcasecmp($query, 'issue') !== 0) {
                    $issueQuery->where(function ($builder) use ($query) {
                        foreach (['title', 'cause', 'follow_up', 'priority', 'status'] as $index => $column) {
                            $method = $index === 0 ? 'where' : 'orWhere';
                            $builder->{$method}($column, 'like', "%{$query}%");
                        }
                    });
                }

                $issues = $issueQuery
                    ->with('user')
                    ->latest('updated_at')
                    ->take(10)
                    ->get();
            }
        }

        return view('search.index', compact(
            'query',
            'reports',
            'letters',
            'assets',
            'issues',
            'canAccessLetters',
            'canAccessIssues',
            'showDashboardResult',
        ));
    }
}
