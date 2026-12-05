<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PromoCode\StorePromoCodeRequest;
use App\Http\Requests\PromoCode\UpdatePromoCodeRequest;
use App\Http\Resources\PromoCodeResource;
use App\Models\PromoCode;
use App\Services\PromoCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class PromoCodeApiController extends Controller
{
    public function __construct(
        private readonly PromoCodeService $promoCodeService
    ) {}

    #[OA\Get(
        path: '/promo-codes',
        summary: 'Отримати список промокодів (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['PromoCodes'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', required: false, description: 'Номер сторінки', schema: new OA\Schema(type: 'integer', default: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Список промокодів'),
            new OA\Response(response: 403, description: 'Заборонено'),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', PromoCode::class);

        return PromoCodeResource::collection($this->promoCodeService->getPaginatedList());
    }

    #[OA\Post(
        path: '/promo-codes',
        summary: 'Створити промокод (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['PromoCodes'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['code', 'discount_percent', 'valid_until'],
                properties: [
                    new OA\Property(property: 'code', type: 'string', example: 'WINTER15'),
                    new OA\Property(property: 'discount_percent', type: 'number', format: 'float', example: 15),
                    new OA\Property(property: 'valid_until', type: 'string', format: 'date', example: '2026-12-31'),
                    new OA\Property(property: 'is_active', type: 'boolean', example: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Промокод створено'),
            new OA\Response(response: 403, description: 'Заборонено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(StorePromoCodeRequest $request): JsonResponse
    {
        $this->authorize('create', PromoCode::class);
        $promoCode = $this->promoCodeService->createPromoCode($request->validated(), true);

        return (new PromoCodeResource($promoCode))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Get(
        path: '/promo-codes/{promoCode}',
        summary: 'Переглянути промокод (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['PromoCodes'],
        parameters: [
            new OA\Parameter(name: 'promoCode', in: 'path', required: true, description: 'ID промокоду', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Дані промокоду'),
            new OA\Response(response: 403, description: 'Заборонено'),
        ]
    )]
    public function show(PromoCode $promoCode): PromoCodeResource
    {
        $this->authorize('view', $promoCode);

        return new PromoCodeResource($promoCode);
    }

    #[OA\Put(
        path: '/promo-codes/{promoCode}',
        summary: 'Оновити промокод (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['PromoCodes'],
        parameters: [
            new OA\Parameter(name: 'promoCode', in: 'path', required: true, description: 'ID промокоду', schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'discount_percent', type: 'number', format: 'float', example: 20),
                    new OA\Property(property: 'is_active', type: 'boolean', example: true),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Промокод оновлено'),
            new OA\Response(response: 403, description: 'Заборонено'),
        ]
    )]
    public function update(UpdatePromoCodeRequest $request, PromoCode $promoCode): PromoCodeResource
    {
        $this->authorize('update', $promoCode);
        $updatedPromo = $this->promoCodeService->updatePromoCode($promoCode, $request->validated());

        return new PromoCodeResource($updatedPromo);
    }

    #[OA\Delete(
        path: '/promo-codes/{promoCode}',
        summary: 'Видалити промокод (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['PromoCodes'],
        parameters: [
            new OA\Parameter(name: 'promoCode', in: 'path', required: true, description: 'ID промокоду', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Промокод видалено'),
            new OA\Response(response: 403, description: 'Заборонено'),
        ]
    )]
    public function destroy(PromoCode $promoCode): JsonResponse
    {
        $this->authorize('delete', $promoCode);
        $this->promoCodeService->deletePromoCode($promoCode);

        return response()->json(null, 204);
    }
}
