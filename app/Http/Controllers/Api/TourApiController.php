<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TourResource;
use App\Models\Tour;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class TourApiController extends Controller
{
    #[OA\Get(
        path: '/tours',
        summary: 'Отримати список турів із пагінацією та фільтрацією',
        tags: ['Tours'],
        parameters: [
            new OA\Parameter(name: 'country', in: 'query', required: false, description: 'Фільтр за країною', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'max_price', in: 'query', required: false, description: 'Максимальна ціна', schema: new OA\Schema(type: 'number')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Успішне отримання списку турів'),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Tour::with('hotels');

        if ($request->filled('country')) {
            $query->where('destination_country', 'like', '%'.$request->string('country').'%');
        }

        if ($request->filled('max_price')) {
            $query->where('base_price', '<=', (float) $request->input('max_price'));
        }

        return TourResource::collection($query->latest('start_date')->paginate(10));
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
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Tour::class);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string'],
            'destination_country' => ['required', 'string', 'min:2', 'max:100'],
            'start_date' => ['required', 'date'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:60'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'hotel_ids' => ['nullable', 'array'],
            'hotel_ids.*' => ['integer', 'exists:hotels,id'],
        ]);

        $tour = Tour::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'destination_country' => $validated['destination_country'],
            'start_date' => $validated['start_date'],
            'duration_days' => (int) $validated['duration_days'],
            'base_price' => (float) $validated['base_price'],
        ]);

        $tour->hotels()->sync($validated['hotel_ids'] ?? []);

        return (new TourResource($tour->load('hotels')))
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
    public function update(Request $request, Tour $tour): TourResource
    {
        $this->authorize('update', $tour);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string'],
            'destination_country' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'start_date' => ['sometimes', 'required', 'date'],
            'duration_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:60'],
            'base_price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'hotel_ids' => ['nullable', 'array'],
            'hotel_ids.*' => ['integer', 'exists:hotels,id'],
        ]);

        $tour->update($validated);

        if (array_key_exists('hotel_ids', $validated)) {
            $tour->hotels()->sync($validated['hotel_ids'] ?? []);
        }

        return new TourResource($tour->load('hotels'));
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
            new OA\Response(response: 200, description: 'Тур успішно видалено'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено політикою доступу'),
            new OA\Response(response: 404, description: 'Тур не знайдено'),
        ]
    )]
    public function destroy(Tour $tour): JsonResponse
    {
        $this->authorize('delete', $tour);

        $tour->delete();

        return response()->json(['message' => 'Тур успішно видалено.']);
    }
}
