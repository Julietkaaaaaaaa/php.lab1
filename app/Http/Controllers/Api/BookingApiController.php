<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\PromoCode;
use App\Models\Tour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class BookingApiController extends Controller
{
    #[OA\Get(
        path: '/bookings',
        summary: 'Отримати список бронювань (клієнт бачить лише свої, менеджер/адмін — усі)',
        security: [['bearerAuth' => []]],
        tags: ['Bookings'],
        responses: [
            new OA\Response(response: 200, description: 'Список бронювань'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Booking::class);

        $query = Booking::with(['client.user', 'tour', 'hotel', 'promoCode', 'manager.user'])
            ->latest('booking_date');

        $user = $request->user();
        if ($user->role === 'client') {
            $query->where('client_id', $user->client?->id ?? 0);
        }

        return BookingResource::collection($query->paginate(10));
    }

    #[OA\Post(
        path: '/bookings',
        summary: 'Створити бронювання туру (лише client)',
        security: [['bearerAuth' => []]],
        tags: ['Bookings'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['tour_id', 'hotel_id', 'tourist_count', 'payment_type'],
                properties: [
                    new OA\Property(property: 'tour_id', type: 'integer', example: 1),
                    new OA\Property(property: 'hotel_id', type: 'integer', example: 1),
                    new OA\Property(property: 'promo_code', type: 'string', nullable: true, example: 'SUMMER10'),
                    new OA\Property(property: 'tourist_count', type: 'integer', example: 2),
                    new OA\Property(property: 'payment_type', type: 'string', enum: ['card', 'cash'], example: 'card'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Бронювання створено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено (створювати бронювання може лише client)'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Booking::class);

        $validated = $request->validate([
            'tour_id' => ['required', 'integer', 'exists:tours,id'],
            'hotel_id' => ['required', 'integer', 'exists:hotels,id'],
            'promo_code' => ['nullable', 'string', 'max:30'],
            'tourist_count' => ['required', 'integer', 'min:1', 'max:20'],
            'payment_type' => ['required', 'string', 'in:card,cash'],
        ]);

        $clientId = $request->user()->client()->firstOrCreate([])->id;
        $tour = Tour::findOrFail((int) $validated['tour_id']);
        $hotel = Hotel::findOrFail((int) $validated['hotel_id']);

        [$discountPercent, $promoId] = $this->resolvePromoCode($validated['promo_code'] ?? null);

        $totalPrice = $this->computeTotalPrice(
            (float) $tour->base_price,
            (float) $hotel->surcharge,
            (int) $validated['tourist_count'],
            $discountPercent
        );

        $booking = Booking::create([
            'client_id' => $clientId,
            'tour_id' => $tour->id,
            'hotel_id' => $hotel->id,
            'promo_code_id' => $promoId,
            'manager_id' => null,
            'booking_date' => now(),
            'tourist_count' => (int) $validated['tourist_count'],
            'total_price' => $totalPrice,
            'payment_type' => $validated['payment_type'],
            'status' => 'pending',
        ]);

        return (new BookingResource($booking->load(['client.user', 'tour', 'hotel', 'promoCode'])))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Get(
        path: '/bookings/{booking}',
        summary: 'Переглянути деталі бронювання',
        security: [['bearerAuth' => []]],
        tags: ['Bookings'],
        parameters: [
            new OA\Parameter(name: 'booking', in: 'path', required: true, description: 'ID бронювання', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Деталі бронювання'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено переглядати чуже бронювання'),
            new OA\Response(response: 404, description: 'Бронювання не знайдено'),
        ]
    )]
    public function show(Booking $booking): BookingResource
    {
        $this->authorize('view', $booking);

        return new BookingResource($booking->load(['client.user', 'tour', 'hotel', 'promoCode', 'manager.user']));
    }

    #[OA\Put(
        path: '/bookings/{booking}',
        summary: 'Оновити бронювання (заборонено після статусу paid)',
        security: [['bearerAuth' => []]],
        tags: ['Bookings'],
        parameters: [
            new OA\Parameter(name: 'booking', in: 'path', required: true, description: 'ID бронювання', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'tourist_count', type: 'integer', example: 3),
                    new OA\Property(property: 'payment_type', type: 'string', enum: ['card', 'cash'], example: 'cash'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Бронювання оновлено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено змінювати чуже або оплачене бронювання'),
            new OA\Response(response: 404, description: 'Бронювання не знайдено'),
        ]
    )]
    public function update(Request $request, Booking $booking): BookingResource
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'tour_id' => ['sometimes', 'required', 'integer', 'exists:tours,id'],
            'hotel_id' => ['sometimes', 'required', 'integer', 'exists:hotels,id'],
            'promo_code' => ['nullable', 'string', 'max:30'],
            'tourist_count' => ['sometimes', 'required', 'integer', 'min:1', 'max:20'],
            'payment_type' => ['sometimes', 'required', 'string', 'in:card,cash'],
        ]);

        $tour = Tour::findOrFail((int) ($validated['tour_id'] ?? $booking->tour_id));
        $hotel = Hotel::findOrFail((int) ($validated['hotel_id'] ?? $booking->hotel_id));
        $touristCount = (int) ($validated['tourist_count'] ?? $booking->tourist_count);

        [$discountPercent, $promoId] = array_key_exists('promo_code', $validated)
            ? $this->resolvePromoCode($validated['promo_code'])
            : [(float) ($booking->promoCode?->discount_percent ?? 0.0), $booking->promo_code_id];

        $totalPrice = $this->computeTotalPrice(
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
            'payment_type' => $validated['payment_type'] ?? $booking->payment_type,
        ]);

        return new BookingResource($booking->load(['client.user', 'tour', 'hotel', 'promoCode', 'manager.user']));
    }

    #[OA\Delete(
        path: '/bookings/{booking}',
        summary: 'Видалити бронювання (власник або admin)',
        security: [['bearerAuth' => []]],
        tags: ['Bookings'],
        parameters: [
            new OA\Parameter(name: 'booking', in: 'path', required: true, description: 'ID бронювання', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Бронювання видалено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено видаляти чуже бронювання'),
            new OA\Response(response: 404, description: 'Бронювання не знайдено'),
        ]
    )]
    public function destroy(Booking $booking): JsonResponse
    {
        $this->authorize('delete', $booking);

        $booking->delete();

        return response()->json(['message' => 'Бронювання успішно видалено.']);
    }

    /**
     * @return array{0: float, 1: int|null}
     */
    private function resolvePromoCode(?string $code): array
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

    private function computeTotalPrice(
        float $basePrice,
        float $surcharge,
        int $tourists,
        float $discountPercent = 0.0
    ): float {
        $subtotal = ($basePrice + $surcharge) * $tourists;

        return round($subtotal * (1 - $discountPercent / 100), 2);
    }
}
