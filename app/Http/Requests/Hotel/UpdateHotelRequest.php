<?php

declare(strict_types=1);

namespace App\Http\Requests\Hotel;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHotelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'description' => ['nullable', 'string'],
            'stars' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'city' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'address' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'surcharge' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
