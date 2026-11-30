<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PromoCodeResource;
use App\Models\PromoCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

class PromoCodeApiController extends Controller
{
    #[OA\Get(
        path: '/promo-codes',
        summary: 'Отримати список промокодів (лише admin)',
        security: [['bearerAuth' => []]],
        tags: ['PromoCodes'],
        responses: [
            new OA\Response(response: 200, description: 'Список промокодів'),
            new OA\Response(response: 403, description: 'Заборонено'),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', PromoCode::class);

        return PromoCodeResource::collection(PromoCode::latest('id')->paginate(10));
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
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', PromoCode::class);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:promo_codes,code'],
            'discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'valid_until' => ['required', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $promoCode = PromoCode::create([
            'code' => strtoupper(trim($validated['code'])),
            'discount_percent' => (float) $validated['discount_percent'],
            'valid_until' => $validated['valid_until'],
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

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
    public function update(Request $request, PromoCode $promoCode): PromoCodeResource
    {
        $this->authorize('update', $promoCode);

        $validated = $request->validate([
            'code' => ['sometimes', 'required', 'string', 'max:30', Rule::unique('promo_codes', 'code')->ignore($promoCode->id)],
            'discount_percent' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'valid_until' => ['sometimes', 'required', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }

        $promoCode->update($validated);

        return new PromoCodeResource($promoCode);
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
            new OA\Response(response: 200, description: 'Промокод видалено'),
            new OA\Response(response: 403, description: 'Заборонено'),
        ]
    )]
    public function destroy(PromoCode $promoCode): JsonResponse
    {
        $this->authorize('delete', $promoCode);

        $promoCode->delete();

        return response()->json(['message' => 'Промокод успішно видалено.']);
    }
}
