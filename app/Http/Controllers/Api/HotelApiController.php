<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\HotelResource;
use App\Models\Hotel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class HotelApiController extends Controller
{
    #[OA\Get(
        path: '/hotels',
        summary: 'Отримати список готелів (admin та manager)',
        security: [['bearerAuth' => []]],
        tags: ['Hotels'],
        responses: [
            new OA\Response(response: 200, description: 'Список готелів'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено для ролі client'),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Hotel::class);

        return HotelResource::collection(Hotel::orderBy('stars', 'desc')->paginate(10));
    }

    #[OA\Post(
        path: '/hotels',
        summary: 'Додати новий готель (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['Hotels'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'stars', 'city', 'address'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Grand Resort Spa'),
                    new OA\Property(property: 'description', type: 'string', example: 'Перша берегова лінія'),
                    new OA\Property(property: 'stars', type: 'integer', example: 5),
                    new OA\Property(property: 'city', type: 'string', example: 'Барселона'),
                    new OA\Property(property: 'address', type: 'string', example: 'Passeig Marítim, 14'),
                    new OA\Property(property: 'surcharge', type: 'number', format: 'float', example: 3500.00),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Готель додано'),
            new OA\Response(response: 401, description: 'Неавторизований доступ'),
            new OA\Response(response: 403, description: 'Заборонено політикою доступу'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Hotel::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'description' => ['nullable', 'string'],
            'stars' => ['required', 'integer', 'min:1', 'max:5'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'address' => ['required', 'string', 'min:3', 'max:255'],
            'surcharge' => ['nullable', 'numeric', 'min:0'],
        ]);

        $hotel = Hotel::create([
            ...$validated,
            'surcharge' => $validated['surcharge'] ?? 0,
        ]);

        return (new HotelResource($hotel))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Get(
        path: '/hotels/{hotel}',
        summary: 'Переглянути деталі готелю (admin та manager)',
        security: [['bearerAuth' => []]],
        tags: ['Hotels'],
        parameters: [
            new OA\Parameter(name: 'hotel', in: 'path', required: true, description: 'ID готелю', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Деталі готелю'),
            new OA\Response(response: 403, description: 'Заборонено'),
            new OA\Response(response: 404, description: 'Готель не знайдено'),
        ]
    )]
    public function show(Hotel $hotel): HotelResource
    {
        $this->authorize('view', $hotel);

        return new HotelResource($hotel->load('tours'));
    }

    #[OA\Put(
        path: '/hotels/{hotel}',
        summary: 'Оновити готель (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['Hotels'],
        parameters: [
            new OA\Parameter(name: 'hotel', in: 'path', required: true, description: 'ID готелю', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Grand Resort & Spa 5*'),
                    new OA\Property(property: 'surcharge', type: 'number', format: 'float', example: 4000.00),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Готель оновлено'),
            new OA\Response(response: 403, description: 'Заборонено'),
            new OA\Response(response: 404, description: 'Готель не знайдено'),
        ]
    )]
    public function update(Request $request, Hotel $hotel): HotelResource
    {
        $this->authorize('update', $hotel);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            'description' => ['nullable', 'string'],
            'stars' => ['sometimes', 'required', 'integer', 'min:1', 'max:5'],
            'city' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'address' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'surcharge' => ['nullable', 'numeric', 'min:0'],
        ]);

        $hotel->update($validated);

        return new HotelResource($hotel);
    }

    #[OA\Delete(
        path: '/hotels/{hotel}',
        summary: 'Видалити готель (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['Hotels'],
        parameters: [
            new OA\Parameter(name: 'hotel', in: 'path', required: true, description: 'ID готелю', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Готель видалено'),
            new OA\Response(response: 403, description: 'Заборонено'),
            new OA\Response(response: 404, description: 'Готель не знайдено'),
        ]
    )]
    public function destroy(Hotel $hotel): JsonResponse
    {
        $this->authorize('delete', $hotel);

        $hotel->delete();

        return response()->json(['message' => 'Готель успішно видалено.']);
    }
}
