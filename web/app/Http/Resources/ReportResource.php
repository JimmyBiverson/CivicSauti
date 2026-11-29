<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'title' => $this->title,
            'category' => $this->category,
            'description' => $this->description,
            'country_code' => $this->country_code,
            'region' => $this->region,
            'incident_date' => $this->incident_date?->toDateString(),
            'status' => $this->status,
            'publication_requested' => $this->publication_requested,
            'evidence_count' => $this->evidence_count,
            'submitted_at' => $this->created_at?->toISOString(),
            'status_history' => $this->whenLoaded(
                'statusHistory',
                fn () => $this->statusHistory->map(fn ($entry): array => [
                    'status' => $entry->status,
                    'changed_at' => $entry->created_at?->toISOString(),
                ])->values(),
            ),
        ];
    }
}
