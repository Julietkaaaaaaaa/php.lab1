<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TourResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'destination_country' => $this->destination_country,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'duration_days' => (int) $this->duration_days,
            'base_price' => (float) $this->base_price,
            'hotels' => $this->whenLoaded('hotels', fn () => $this->hotels->map(fn ($hotel) => [
                'id' => $hotel->id,
                'name' => $hotel->name,
                'stars' => (int) $hotel->stars,
                'city' => $hotel->city,
                'surcharge' => (float) $hotel->surcharge,
            ])),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
