<?php

declare(strict_types=1);

namespace App\Http\Requests\PromoCode;

use Illuminate\Foundation\Http\FormRequest;

class StorePromoCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', 'unique:promo_codes,code'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'valid_until' => ['required', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
