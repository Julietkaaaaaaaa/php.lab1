<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tour_id' => ['sometimes', 'required', 'integer', 'exists:tours,id'],
            'hotel_id' => ['sometimes', 'required', 'integer', 'exists:hotels,id'],
            'promo_code' => ['nullable', 'string', 'max:30'],
            'tourist_count' => ['sometimes', 'required', 'integer', 'min:1', 'max:20'],
            'payment_type' => ['sometimes', 'required', 'string', 'in:card,cash'],
        ];
    }
}
