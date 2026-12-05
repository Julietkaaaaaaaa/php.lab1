<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tour\StoreTourRequest;
use App\Http\Requests\Tour\UpdateTourRequest;
use App\Http\Resources\TourResource;
use App\Models\Tour;
use App\Services\TourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class TourApiController extends Controller
{
    public function __construct(
        private readonly TourService $tourService
    ) {}

    #[OA\Get(
        path: '/tours',
        summary: 'Отримати список турів із пагінацією та фільтрацією',
        tags: ['Tours'],
        parameters: [
            new OA\Parameter(name: 'country', in: 'query', required: false, description: 'Фільтр за країною', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'max_price', in: 'query', required: false, description: 'Максимальна ціна', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Номер сторінки', schema: new OA\Schema(type: 'integer', default: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Успішне отримання списку турів'),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $tours = $this->tourService
            ->getPaginatedList($request->only(['country', 'max_price']))
            ->withQueryString();

        return TourResource::collection($tours);
    }

    #[OA\Post(
        path: '/tours',
        summary: 'Створити новий тур (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['Tours'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title', 'destination_country', 'start_date', 'duration_days', 'base_price'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Сонячна Іспанія'),
                    new OA\Property(property: 'description', type: 'string', example: 'Відпочинок на узбережжі Коста-Брава'),
                    new OA\Property(property: 'destination_country', type: 'string', example: 'Іспанія'),
                    new OA\Property(property: 'start_date', type: 'string', format: 'date', example: '2026-07-15'),
                    new OA\Property(property: 'duration_days', type: 'integer', example: 7),
                    new OA\Property(property: 'base_price', type: 'number', format: 'float', example: 24500.00),
                    new OA\Property(property: 'hotel_ids', type: 'array', items: new OA\Items(type: 'integer'), example: [1]),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Тур успішно створено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ (відсутній токен)'),
            new OA\Response(response: 403, description: 'Заборонено політикою доступу (потрібна роль admin)'),
            new OA\Response(response: 422, description: 'Помилка валідації вхідних даних'),
        ]
    )]
    public function store(StoreTourRequest $request): JsonResponse
    {
        $this->authorize('create', Tour::class);
        $tour = $this->tourService->createTour($request->validated());

        return (new TourResource($tour))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Get(
        path: '/tours/{tour}',
        summary: 'Отримати детальну інформацію про тур',
        tags: ['Tours'],
        parameters: [
            new OA\Parameter(name: 'tour', in: 'path', required: true, description: 'ID туру', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Дані туру'),
            new OA\Response(response: 404, description: 'Тур не знайдено'),
        ]
    )]
    public function show(Tour $tour): TourResource
    {
        return new TourResource($tour->load('hotels'));
    }

    #[OA\Put(
        path: '/tours/{tour}',
        summary: 'Оновити існуючий тур (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['Tours'],
        parameters: [
            new OA\Parameter(name: 'tour', in: 'path', required: true, description: 'ID туру', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Оновлена назва туру'),
                    new OA\Property(property: 'base_price', type: 'number', format: 'float', example: 26000.00),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Тур успішно оновлено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено політикою доступу'),
            new OA\Response(response: 404, description: 'Тур не знайдено'),
        ]
    )]
    public function update(UpdateTourRequest $request, Tour $tour): TourResource
    {
        $this->authorize('update', $tour);
        $updatedTour = $this->tourService->updateTour($tour, $request->validated());

        return new TourResource($updatedTour);
    }

    #[OA\Delete(
        path: '/tours/{tour}',
        summary: 'Видалити тур (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['Tours'],
        parameters: [
            new OA\Parameter(name: 'tour', in: 'path', required: true, description: 'ID туру', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Тур успішно видалено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено політикою доступу'),
            new OA\Response(response: 404, description: 'Тур не знайдено'),
        ]
    )]
    public function destroy(Tour $tour): JsonResponse
    {
        $this->authorize('delete', $tour);
        $this->tourService->deleteTour($tour);

        return response()->json(null, 204);
    }
}
