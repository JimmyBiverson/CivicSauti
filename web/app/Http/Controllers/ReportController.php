<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Services\CreateAnonymousReport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request, CreateAnonymousReport $createAnonymousReport): View|JsonResponse|Response
    {
        ['report' => $report, 'tracking_code' => $trackingCode] = $createAnonymousReport->create(
            $request->safe()->except('evidence'),
            $request->user(),
            $request->file('evidence', []),
        );

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => 'Your report was submitted. Keep the tracking code private; it is shown only once.',
                'data' => [
                    'reference' => $report->reference,
                    'tracking_code' => $trackingCode,
                    'status' => $report->status,
                    'evidence_count' => $report->evidence()->count(),
                ],
            ], 201);
        }

        return response()->view('reports.receipt', [
            'report' => $report,
            'trackingCode' => $trackingCode,
            'activeNav' => 'track',
        ], 201);
    }

    public function mine(Request $request): JsonResponse|View
    {
        $reports = $request->user()
            ->reports()
            ->with('statusHistory')
            ->withCount('evidence')
            ->latest()
            ->paginate(20);

        if ($request->is('api/*') || $request->expectsJson()) {
            return ReportResource::collection($reports)->response();
        }

        return view('reports.mine', [
            'activeNav' => 'reports',
            'reports' => $reports,
        ]);
    }

    public function trackingPage(): View
    {
        return view('reports.track', [
            'activeNav' => 'track',
            'reference' => '',
            'report' => null,
        ]);
    }

    public function track(Request $request): View|JsonResponse|Response
    {
        $validator = Validator::make($request->all(), [
            'reference' => ['required', 'string', 'min:8', 'max:32'],
            'tracking_code' => ['required', 'string', 'min:32', 'max:64'],
        ]);

        if ($validator->fails()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'The supplied tracking details are invalid.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return response()->view('reports.track', [
                'activeNav' => 'track',
                'reference' => (string) $request->input('reference', ''),
                'report' => null,
                'lookupError' => 'Enter the report reference and private access code.',
            ], 422);
        }

        $report = Report::query()->where('reference', $validator->validated()['reference'])->first();
        $trackingCode = $validator->validated()['tracking_code'];

        if ($report === null || ! Hash::check($trackingCode, $report->tracking_secret_hash)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'The reference or access code is not valid.',
                ], 422);
            }

            return response()->view('reports.track', [
                'activeNav' => 'track',
                'reference' => $validator->validated()['reference'],
                'report' => null,
                'lookupError' => 'The reference or access code is not valid.',
            ], 422);
        }

        $report->load('statusHistory');

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'data' => [
                    'reference' => $report->reference,
                    'title' => $report->title,
                    'category' => $report->category,
                    'description' => $report->description,
                    'status' => $report->status,
                    'submitted_at' => $report->created_at?->toISOString(),
                    'publication_requested' => $report->publication_requested,
                    'evidence_count' => $report->evidence()->count(),
                    'status_history' => $report->statusHistory->map(fn ($entry): array => [
                        'status' => $entry->status,
                        'changed_at' => $entry->created_at?->toISOString(),
                    ])->values(),
                ],
            ]);
        }

        return response()->view('reports.track', [
            'activeNav' => 'track',
            'reference' => $report->reference,
            'report' => $report,
        ]);
    }
}
