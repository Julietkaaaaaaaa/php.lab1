<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_date' => $this->booking_date?->toISOString(),
            'tourist_count' => (int) $this->tourist_count,
            'total_price' => (float) $this->total_price,
            'payment_type' => $this->payment_type,
            'status' => $this->status,
            'client' => $this->whenLoaded('client', fn () => [
                'id' => $this->client->id,
                'full_name' => trim(($this->client->user?->first_name ?? '').' '.($this->client->user?->last_name ?? '')),
                'email' => $this->client->user?->email,
            ]),
            'tour' => $this->whenLoaded('tour', fn () => [
                'id' => $this->tour->id,
                'title' => $this->tour->title,
                'destination_country' => $this->tour->destination_country,
                'base_price' => (float) $this->tour->base_price,
            ]),
            'hotel' => $this->whenLoaded('hotel', fn () => [
                'id' => $this->hotel->id,
                'name' => $this->hotel->name,
                'stars' => (int) $this->hotel->stars,
                'surcharge' => (float) $this->hotel->surcharge,
            ]),
            'promo_code' => $this->whenLoaded('promoCode', fn () => $this->promoCode ? [
                'id' => $this->promoCode->id,
                'code' => $this->promoCode->code,
                'discount_percent' => (float) $this->promoCode->discount_percent,
            ] : null),
            'manager' => $this->whenLoaded('manager', fn () => $this->manager ? [
                'id' => $this->manager->id,
                'full_name' => trim(($this->manager->user?->first_name ?? '').' '.($this->manager->user?->last_name ?? '')),
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
