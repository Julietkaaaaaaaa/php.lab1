<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'tour_id' => ['required', 'integer', 'exists:tours,id'],
            'hotel_id' => ['required', 'integer', 'exists:hotels,id'],
            'promo_code' => ['nullable', 'string', 'max:30'],
            'tourist_count' => ['required', 'integer', 'min:1', 'max:20'],
            'payment_type' => ['required', 'string', 'in:card,cash'],
        ];
    }
}
