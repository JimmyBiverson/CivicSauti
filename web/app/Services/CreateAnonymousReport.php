<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CreateAnonymousReport
{
    /**
     * @param array{
     *     title: string,
     *     category: string,
     *     description: string,
     *     region?: ?string,
     *     incident_date?: ?string,
     *     publication_requested?: bool|string
     * } $attributes
     * @param  array<int, UploadedFile>  $evidence
     * @return array{report: Report, tracking_code: string}
     */
    public function create(array $attributes, ?User $reporter = null, array $evidence = []): array
    {
        $trackingCode = Str::random(48);
        $reference = sprintf('CS-%s-%s', now()->format('Y'), Str::upper(Str::random(8)));
        $storedPaths = [];

        try {
            $report = DB::transaction(function () use ($attributes, $reporter, $reference, $trackingCode, $evidence, &$storedPaths): Report {
                $report = Report::query()->create([
                    'user_id' => $reporter?->id,
                    'reference' => $reference,
                    'title' => $attributes['title'],
                    'category' => $attributes['category'],
                    'description' => $attributes['description'],
                    'country_code' => 'UG',
                    'region' => $attributes['region'] ?? null,
                    'incident_date' => $attributes['incident_date'] ?? null,
                    'status' => 'submitted',
                    'publication_requested' => filter_var($attributes['publication_requested'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'tracking_secret_hash' => Hash::make($trackingCode),
                ]);

                $report->statusHistory()->create([
                    'status' => $report->status,
                ]);

                foreach ($evidence as $file) {
                    $path = $file->store("reports/{$report->id}", 'local');

                    if (! is_string($path) || $path === '') {
                        throw new RuntimeException('Evidence could not be stored in private storage.');
                    }

                    $storedPaths[] = $path;
                    $sha256 = hash_file('sha256', $file->getRealPath());

                    if (! is_string($sha256)) {
                        throw new RuntimeException('Evidence integrity could not be verified.');
                    }

                    $report->evidence()->create([
                        'storage_path' => $path,
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                        'size_bytes' => $file->getSize() ?? 0,
                        'sha256' => $sha256,
                        'status' => 'quarantined',
                    ]);
                }

                return $report;
            });
        } catch (Throwable $exception) {
            $failedPaths = [];

            foreach ($storedPaths as $path) {
                if (! Storage::disk('local')->delete($path)) {
                    $failedPaths[] = $path;
                }
            }

            if ($failedPaths !== []) {
                Log::error('Failed to clean up private evidence after report creation failed.', [
                    'file_count' => count($failedPaths),
                ]);
            }

            throw $exception;
        }

        return ['report' => $report, 'tracking_code' => $trackingCode];
    }
}
