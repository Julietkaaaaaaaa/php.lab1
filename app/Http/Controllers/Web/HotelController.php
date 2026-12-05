<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hotel\StoreHotelRequest;
use App\Http\Requests\Hotel\UpdateHotelRequest;
use App\Models\Hotel;
use App\Models\Tour;
use App\Services\HotelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HotelController extends Controller
{
    public function __construct(
        private readonly HotelService $hotelService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Hotel::class);

        $tour = $request->filled('tour_id')
            ? Tour::findOrFail((int) $request->query('tour_id'))
            : null;

        $hotels = $this->hotelService->getPaginatedList($tour)->withQueryString();

        return view('hotels.index', compact('hotels'));
    }

    public function create(): View
    {
        $this->authorize('create', Hotel::class);

        return view('hotels.create');
    }

    public function store(StoreHotelRequest $request): RedirectResponse
    {
        $this->authorize('create', Hotel::class);
        $this->hotelService->createHotel($request->validated());

        return redirect()
            ->route('hotels.index')
            ->with('success', 'Готель успішно додано!');
    }

    public function show(Hotel $hotel): View
    {
        $this->authorize('view', $hotel);
        $hotel->load('tours');

        return view('hotels.show', compact('hotel'));
    }

    public function edit(Hotel $hotel): View
    {
        $this->authorize('update', $hotel);

        return view('hotels.edit', compact('hotel'));
    }

    public function update(UpdateHotelRequest $request, Hotel $hotel): RedirectResponse
    {
        $this->authorize('update', $hotel);
        $this->hotelService->updateHotel($hotel, $request->validated());

        return redirect()
            ->route('hotels.index')
            ->with('success', 'Готель успішно оновлено!');
    }

    public function destroy(Hotel $hotel): RedirectResponse
    {
        $this->authorize('delete', $hotel);
        $this->hotelService->deleteHotel($hotel);

        return redirect()
            ->route('hotels.index')
            ->with('success', 'Готель успішно видалено!');
    }
}
