<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HotelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'stars' => (int) $this->stars,
            'city' => $this->city,
            'address' => $this->address,
            'surcharge' => (float) $this->surcharge,
            'tours' => $this->whenLoaded('tours', fn () => $this->tours->map(fn ($tour) => [
                'id' => $tour->id,
                'title' => $tour->title,
                'destination_country' => $tour->destination_country,
            ])),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
