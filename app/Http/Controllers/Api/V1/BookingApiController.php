<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Requests\Booking\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class BookingApiController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService
    ) {}

    #[OA\Get(
        path: '/bookings',
        summary: 'Отримати список бронювань (клієнт бачить лише свої, менеджер/адмін — усі)',
        security: [['bearerAuth' => []]],
        tags: ['Bookings'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Номер сторінки', schema: new OA\Schema(type: 'integer', default: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Список бронювань'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Booking::class);

        return BookingResource::collection($this->bookingService->getPaginatedList($request->user()));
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
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $this->authorize('create', Booking::class);
        $booking = $this->bookingService->createBooking($request->validated(), $request->user());

        return (new BookingResource($booking))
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
    public function update(UpdateBookingRequest $request, Booking $booking): BookingResource
    {
        $this->authorize('update', $booking);
        $updatedBooking = $this->bookingService->updateBooking($booking, $request->validated());

        return new BookingResource($updatedBooking);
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
            new OA\Response(response: 204, description: 'Бронювання видалено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено видаляти чуже бронювання'),
            new OA\Response(response: 404, description: 'Бронювання не знайдено'),
        ]
    )]
    public function destroy(Booking $booking): JsonResponse
    {
        $this->authorize('delete', $booking);
        $this->bookingService->deleteBooking($booking);

        return response()->json(null, 204);
    }
}
