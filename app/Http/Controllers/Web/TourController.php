<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tour\StoreTourRequest;
use App\Http\Requests\Tour\UpdateTourRequest;
use App\Models\Hotel;
use App\Models\Tour;
use App\Services\TourService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TourController extends Controller
{
    public function __construct(
        private readonly TourService $tourService
    ) {}

    public function index(Request $request): View
    {
        $tours = $this->tourService
            ->getPaginatedList($request->only(['country', 'max_price']))
            ->withQueryString();

        return view('tours.index', compact('tours'));
    }

    public function create(): View
    {
        $this->authorize('create', Tour::class);
        $hotels = Hotel::orderBy('name')->get();

        return view('tours.create', compact('hotels'));
    }

    public function store(StoreTourRequest $request): RedirectResponse
    {
        $this->authorize('create', Tour::class);
        $this->tourService->createTour($request->validated());

        return redirect()
            ->route('tours.index')
            ->with('success', 'Тур успішно створено!');
    }

    public function show(Tour $tour): View
    {
        $tour->load('hotels');

        return view('tours.show', compact('tour'));
    }

    public function edit(Tour $tour): View
    {
        $this->authorize('update', $tour);
        $tour->load('hotels');
        $hotels = Hotel::orderBy('name')->get();

        return view('tours.edit', compact('tour', 'hotels'));
    }

    public function update(UpdateTourRequest $request, Tour $tour): RedirectResponse
    {
        $this->authorize('update', $tour);
        $this->tourService->updateTour($tour, $request->validated());

        return redirect()
            ->route('tours.index')
            ->with('success', 'Тур успішно оновлено!');
    }

    public function destroy(Tour $tour): RedirectResponse
    {
        $this->authorize('delete', $tour);
        $this->tourService->deleteTour($tour);

        return redirect()
            ->route('tours.index')
            ->with('success', 'Тур успішно видалено!');
    }

    public function home(Request $request): View
    {
        $featuredTours = $this->tourService
            ->getFeaturedTours($request->only(['search', 'country', 'max_price', 'date_from']))
            ->withQueryString();

        return view('home', compact('featuredTours'));
    }
}
