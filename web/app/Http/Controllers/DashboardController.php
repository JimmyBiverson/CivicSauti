<?php

namespace App\Http\Controllers;

use App\Models\Discussion;
use App\Models\Report;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $categoryCounts = Report::query()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $categories = collect(Report::CATEGORIES)
            ->map(fn (string $category): array => [
                'name' => $category,
                'count' => (int) $categoryCounts->get($category, 0),
            ]);
        $maxCategoryCount = max(1, (int) $categoryCounts->max());
        $categories = $categories->map(fn (array $category): array => [
            ...$category,
            'percentage' => (int) round($category['count'] / $maxCategoryCount * 100),
        ]);
        $totalReports = Report::query()->count();
        $submittedReports = Report::query()->where('status', 'submitted')->count();
        $inProgressReports = Report::query()->whereIn('status', [
            'under_review',
            'information_requested',
            'verified',
            'referred',
            'in_progress',
        ])->count();
        $resolvedReports = Report::query()->where('status', 'resolved')->count();
        $recentDiscussions = Discussion::query()
            ->where('status', 'published')
            ->where('country_code', 'UG')
            ->latest('reviewed_at')
            ->latest('id')
            ->take(3)
            ->get(['id', 'title', 'body', 'created_at', 'reviewed_at']);

        return view('dashboard.index', [
            'totalReports' => $totalReports,
            'submittedReports' => $submittedReports,
            'inProgressReports' => $inProgressReports,
            'resolvedReports' => $resolvedReports,
            'statusPercentages' => $totalReports > 0
                ? [
                    'submitted' => round($submittedReports / $totalReports * 100, 1),
                    'inProgress' => round($inProgressReports / $totalReports * 100, 1),
                ]
                : ['submitted' => 0, 'inProgress' => 0],
            'categories' => $categories,
            'recentDiscussions' => $recentDiscussions,
            'activeNav' => 'dashboard',
            'user' => request()->user(),
        ]);
    }
}
