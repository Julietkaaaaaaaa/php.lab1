<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PromoCode\StorePromoCodeRequest;
use App\Http\Requests\PromoCode\UpdatePromoCodeRequest;
use App\Models\PromoCode;
use App\Services\PromoCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PromoCodeController extends Controller
{
    public function __construct(
        private readonly PromoCodeService $promoCodeService
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', PromoCode::class);
        $promoCodes = $this->promoCodeService->getPaginatedList();

        return view('promo-codes.index', compact('promoCodes'));
    }

    public function create(): View
    {
        $this->authorize('create', PromoCode::class);

        return view('promo-codes.create');
    }

    public function store(StorePromoCodeRequest $request): RedirectResponse
    {
        $this->authorize('create', PromoCode::class);
        $this->promoCodeService->createPromoCode($request->validated(), false);

        return redirect()
            ->route('promo-codes.index')
            ->with('success', 'Промокод успішно створено!');
    }

    public function edit(PromoCode $promoCode): View
    {
        $this->authorize('update', $promoCode);

        return view('promo-codes.edit', ['promo' => $promoCode]);
    }

    public function update(UpdatePromoCodeRequest $request, PromoCode $promoCode): RedirectResponse
    {
        $this->authorize('update', $promoCode);
        $this->promoCodeService->updatePromoCode(
            $promoCode,
            $request->validated(),
            $request->boolean('is_active')
        );

        return redirect()
            ->route('promo-codes.index')
            ->with('success', 'Промокод успішно оновлено!');
    }

    public function destroy(PromoCode $promoCode): RedirectResponse
    {
        $this->authorize('delete', $promoCode);
        $this->promoCodeService->deletePromoCode($promoCode);

        return redirect()
            ->route('promo-codes.index')
            ->with('success', 'Промокод успішно видалено!');
    }
}
