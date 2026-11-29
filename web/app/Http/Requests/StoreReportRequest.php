<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'category' => ['required', 'string', Rule::in(Report::CATEGORIES)],
            'description' => ['required', 'string', 'min:30', 'max:10000'],
            'region' => ['nullable', 'string', 'max:120'],
            'incident_date' => ['nullable', 'date', 'before_or_equal:today'],
            'publication_requested' => ['sometimes', 'boolean'],
            'evidence' => ['sometimes', 'array', 'max:5'],
            'evidence.*' => [
                'file',
                'mimes:jpg,jpeg,png,pdf,mp4,webm,mp3,m4a,wav',
                'max:20480',
            ],
        ];
    }
}
