<?php

declare(strict_types=1);

namespace App\Http\Requests\PromoCode;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePromoCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $promoCode = $this->route('promo_code') ?? $this->route('promoCode');
        $ignoreId = is_object($promoCode) ? $promoCode->id : $promoCode;

        return [
            'code' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('promo_codes', 'code')->ignore($ignoreId)],
            'discount_percent' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'valid_until' => ['sometimes', 'required', 'date'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
    }
}
