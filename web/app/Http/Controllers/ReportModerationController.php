<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateReportStatusRequest;
use App\Models\Report;
use App\Services\UpdateReportStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ReportModerationController extends Controller
{
    public function index(): View
    {
        return view('moderation.reports', [
            'reports' => Report::query()
                ->with(['user:id,name', 'statusHistory.actor:id,name'])
                ->withCount('evidence')
                ->latest()
                ->paginate(20),
            'statuses' => array_keys(Report::STATUS_TRANSITIONS),
            'transitions' => Report::STATUS_TRANSITIONS,
        ]);
    }

    public function update(
        UpdateReportStatusRequest $request,
        Report $report,
        UpdateReportStatus $updateReportStatus,
    ): RedirectResponse {
        $validated = $request->validated();
        $updateReportStatus->update(
            $report,
            $request->user(),
            $validated['status'],
            $validated['note'] ?? null,
        );

        return back()->with('status', "Report {$report->reference} was updated.");
    }
}
