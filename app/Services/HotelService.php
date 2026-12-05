<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Hotel;
use App\Models\Tour;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class HotelService
{
    public function getPaginatedList(?Tour $tour = null, int $perPage = 10): LengthAwarePaginator
    {
        if ($tour !== null) {
            return $tour->hotels()->orderBy('stars', 'desc')->paginate($perPage);
        }

        return Hotel::withCount('tours')->orderBy('stars', 'desc')->paginate($perPage);
    }

    public function createHotel(array $data): Hotel
    {
        return DB::transaction(function () use ($data): Hotel {
            return Hotel::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'stars' => (int) $data['stars'],
                'city' => $data['city'],
                'address' => $data['address'],
                'surcharge' => (float) ($data['surcharge'] ?? 0),
            ]);
        });
    }

    public function updateHotel(Hotel $hotel, array $data): Hotel
    {
        return DB::transaction(function () use ($hotel, $data): Hotel {
            $hotel->update([
                ...$data,
                'surcharge' => array_key_exists('surcharge', $data)
                    ? (float) ($data['surcharge'] ?? 0)
                    : $hotel->surcharge,
            ]);

            return $hotel;
        });
    }

    public function deleteHotel(Hotel $hotel): void
    {
        DB::transaction(function () use ($hotel): void {
            $hotel->tours()->detach();
            $hotel->delete();
        });
    }
}
