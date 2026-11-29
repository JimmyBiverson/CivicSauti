<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateReportStatus
{
    public function update(Report $report, User $actor, string $status, ?string $note): Report
    {
        return DB::transaction(function () use ($report, $actor, $status, $note): Report {
            $lockedReport = Report::query()->lockForUpdate()->findOrFail($report->id);
            $transitions = Report::STATUS_TRANSITIONS[$lockedReport->status] ?? [];

            if (! in_array($status, $transitions, true)) {
                throw ValidationException::withMessages([
                    'status' => "A report cannot move from {$lockedReport->status} to {$status}.",
                ]);
            }

            $lockedReport->update(['status' => $status]);
            $lockedReport->statusHistory()->create([
                'actor_user_id' => $actor->id,
                'status' => $status,
                'note' => $note,
            ]);

            return $lockedReport;
        });
    }
}
