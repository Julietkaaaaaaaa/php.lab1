<?php

declare(strict_types=1);

namespace App\Http\Requests\Tour;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('hotels') && ! $this->has('hotel_ids')) {
            $this->merge([
                'hotel_ids' => $this->input('hotels'),
            ]);
        } elseif ($this->isMethod('PUT') && ! $this->isJson() && ! $this->has('hotel_ids')) {
            $this->merge([
                'hotel_ids' => [],
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string'],
            'destination_country' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'start_date' => ['sometimes', 'required', 'date', 'after_or_equal:today'],
            'duration_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:60'],
            'base_price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'hotel_ids' => ['nullable', 'array'],
            'hotel_ids.*' => ['integer', 'exists:hotels,id'],
        ];
    }
}
