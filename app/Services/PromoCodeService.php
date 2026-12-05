<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PromoCode;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PromoCodeService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return PromoCode::latest('id')->paginate($perPage);
    }

    public function createPromoCode(array $data, bool $defaultActive = false): PromoCode
    {
        return DB::transaction(function () use ($data, $defaultActive): PromoCode {
            return PromoCode::create([
                'code' => strtoupper(trim($data['code'])),
                'discount_percent' => (float) $data['discount_percent'],
                'valid_until' => $data['valid_until'],
                'is_active' => (bool) ($data['is_active'] ?? $defaultActive),
            ]);
        });
    }

    public function updatePromoCode(PromoCode $promoCode, array $data, ?bool $forceActive = null): PromoCode
    {
        return DB::transaction(function () use ($promoCode, $data, $forceActive): PromoCode {
            if (isset($data['code'])) {
                $data['code'] = strtoupper(trim($data['code']));
            }

            if (isset($data['discount_percent'])) {
                $data['discount_percent'] = (float) $data['discount_percent'];
            }

            if ($forceActive !== null) {
                $data['is_active'] = $forceActive;
            } elseif (array_key_exists('is_active', $data)) {
                $data['is_active'] = (bool) $data['is_active'];
            }

            $promoCode->update($data);

            return $promoCode;
        });
    }

    public function deletePromoCode(PromoCode $promoCode): void
    {
        DB::transaction(function () use ($promoCode): void {
            $promoCode->delete();
        });
    }
}
