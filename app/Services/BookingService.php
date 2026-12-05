<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendBookingCreatedNotificationJob;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\PromoCode;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BookingService
{
    public function getPaginatedList(User $user, int $perPage = 10): LengthAwarePaginator
    {
        $query = Booking::with([
            'client.user',
            'tour',
            'hotel',
            'promoCode',
            'manager.user',
            'payments',
            'voucher',
        ])->latest('booking_date');

        if ($user->role === 'client') {
            $query->where('client_id', $user->client?->id ?? 0);
        }

        return $query->paginate($perPage);
    }

    public function createBooking(array $data, User $user): Booking
    {
        $booking = DB::transaction(function () use ($data, $user): Booking {
            $clientId = isset($data['client_id'])
                ? (int) $data['client_id']
                : (int) $user->client()->firstOrCreate([])->id;

            $tour = Tour::findOrFail((int) $data['tour_id']);
            $hotel = Hotel::findOrFail((int) $data['hotel_id']);

            [$discountPercent, $promoId] = $this->resolvePromoCode($data['promo_code'] ?? null);

            $totalPrice = $this->calculateTotalPrice(
                (float) $tour->base_price,
                (float) $hotel->surcharge,
                (int) $data['tourist_count'],
                $discountPercent
            );

            $booking = Booking::create([
                'client_id' => $clientId,
                'tour_id' => $tour->id,
                'hotel_id' => $hotel->id,
                'promo_code_id' => $promoId,
                'manager_id' => null,
                'booking_date' => now(),
                'tourist_count' => (int) $data['tourist_count'],
                'total_price' => $totalPrice,
                'payment_type' => $data['payment_type'],
                'status' => 'pending',
            ]);

            return $booking->load(['client.user', 'tour', 'hotel', 'promoCode', 'manager.user']);
        });

        // Диспетчеризація фонового завдання після фіксації транзакції в БД
        SendBookingCreatedNotificationJob::dispatch($booking);

        return $booking;
    }

    public function updateBooking(Booking $booking, array $data): Booking
    {
        return DB::transaction(function () use ($booking, $data): Booking {
            $tour = Tour::findOrFail((int) ($data['tour_id'] ?? $booking->tour_id));
            $hotel = Hotel::findOrFail((int) ($data['hotel_id'] ?? $booking->hotel_id));
            $touristCount = (int) ($data['tourist_count'] ?? $booking->tourist_count);

            [$discountPercent, $promoId] = array_key_exists('promo_code', $data)
                ? $this->resolvePromoCode($data['promo_code'])
                : [(float) ($booking->promoCode?->discount_percent ?? 0.0), $booking->promo_code_id];

            $totalPrice = $this->calculateTotalPrice(
                (float) $tour->base_price,
                (float) $hotel->surcharge,
                $touristCount,
                $discountPercent
            );

            $booking->update([
                'tour_id' => $tour->id,
                'hotel_id' => $hotel->id,
                'promo_code_id' => $promoId,
                'tourist_count' => $touristCount,
                'total_price' => $totalPrice,
                'payment_type' => $data['payment_type'] ?? $booking->payment_type,
            ]);

            return $booking->load(['client.user', 'tour', 'hotel', 'promoCode', 'manager.user']);
        });
    }

    public function deleteBooking(Booking $booking): void
    {
        DB::transaction(function () use ($booking): void {
            $booking->delete();
        });
    }

    public function cancelBooking(Booking $booking): Booking
    {
        $booking->update(['status' => 'cancelled']);

        return $booking;
    }

    public function confirmByManager(Booking $booking, int $managerId): Booking
    {
        $booking->update([
            'manager_id' => $managerId,
            'status' => 'confirmed',
        ]);

        return $booking;
    }

    /**
     * Чистий бізнес-метод розрахунку вартості бронювання (для ізольованого Unit-тестування).
     */
    public function calculateTotalPrice(
        float $basePrice,
        float $surcharge,
        int $tourists,
        float $discountPercent = 0.0
    ): float {
        if ($tourists < 1) {
            throw new InvalidArgumentException('Кількість туристів має бути не менше 1.');
        }

        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new InvalidArgumentException('Відсоток знижки має бути в межах від 0 до 100.');
        }

        $subtotal = ($basePrice + $surcharge) * $tourists;

        return round($subtotal * (1 - $discountPercent / 100), 2);
    }

    /**
     * @return array{0: float, 1: int|null}
     */
    public function resolvePromoCode(?string $code): array
    {
        if (empty($code)) {
            return [0.0, null];
        }

        $promo = PromoCode::where('code', strtoupper(trim($code)))
            ->where('is_active', true)
            ->whereDate('valid_until', '>=', now())
            ->first();

        if ($promo === null) {
            return [0.0, null];
        }

        return [(float) $promo->discount_percent, (int) $promo->id];
    }
}
