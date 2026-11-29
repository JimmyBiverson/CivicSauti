<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDiscussionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:8', 'max:120'],
            'body' => ['required', 'string', 'min:30', 'max:3000'],
            'country_code' => ['required', 'string', 'regex:/^[A-Z]{2}$/'],
        ];
    }
}
