<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tour;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TourService
{
    public function getPaginatedList(array $filters = [], int $perPage = 5): LengthAwarePaginator
    {
        $query = Tour::with('hotels');

        if (! empty($filters['search'])) {
            $query->where('title', 'like', '%'.trim((string) $filters['search']).'%');
        }

        if (! empty($filters['country'])) {
            $query->where('destination_country', 'like', '%'.trim((string) $filters['country']).'%');
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $query->where('base_price', '<=', (float) $filters['max_price']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('start_date', '>=', (string) $filters['date_from']);
        }

        return $query->latest('start_date')->paginate($perPage);
    }

    public function getFeaturedTours(array $filters = [], int $perPage = 6): LengthAwarePaginator
    {
        return $this->getPaginatedList($filters, $perPage);
    }

    public function createTour(array $data): Tour
    {
        return DB::transaction(function () use ($data): Tour {
            $tour = Tour::create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'destination_country' => $data['destination_country'],
                'start_date' => $data['start_date'],
                'duration_days' => (int) $data['duration_days'],
                'base_price' => (float) $data['base_price'],
            ]);

            $tour->hotels()->sync($data['hotel_ids'] ?? []);

            return $tour->load('hotels');
        });
    }

    public function updateTour(Tour $tour, array $data): Tour
    {
        return DB::transaction(function () use ($tour, $data): Tour {
            $tour->update([
                'title' => $data['title'] ?? $tour->title,
                'description' => array_key_exists('description', $data) ? $data['description'] : $tour->description,
                'destination_country' => $data['destination_country'] ?? $tour->destination_country,
                'start_date' => $data['start_date'] ?? $tour->start_date,
                'duration_days' => isset($data['duration_days']) ? (int) $data['duration_days'] : $tour->duration_days,
                'base_price' => isset($data['base_price']) ? (float) $data['base_price'] : $tour->base_price,
            ]);

            if (array_key_exists('hotel_ids', $data)) {
                $tour->hotels()->sync($data['hotel_ids'] ?? []);
            }

            return $tour->load('hotels');
        });
    }

    public function deleteTour(Tour $tour): void
    {
        DB::transaction(function () use ($tour): void {
            $tour->hotels()->detach();
            $tour->delete();
        });
    }
}
