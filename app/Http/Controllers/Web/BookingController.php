<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Requests\Booking\UpdateBookingRequest;
use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Tour;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Booking::class);
        $bookings = $this->bookingService->getPaginatedList($request->user())->withQueryString();

        return view('bookings.index', compact('bookings'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $this->authorize('create', Booking::class);

        $tourId = $request->query('tour_id');
        if ($tourId === null || $tourId === '') {
            return redirect()
                ->route('home')
                ->with('info', 'Оберіть тур зі списку для оформлення бронювання.');
        }

        $tour = Tour::with('hotels')->findOrFail((int) $tourId);

        return view('bookings.create', compact('tour'));
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $this->authorize('create', Booking::class);
        $this->bookingService->createBooking($request->validated(), $request->user());

        return redirect()
            ->route('bookings.index')
            ->with('success', 'Бронювання успішно створено!');
    }

    public function show(Booking $booking): View
    {
        $this->authorize('view', $booking);
        $booking->load(['client.user', 'tour', 'hotel', 'promoCode', 'manager.user', 'payments', 'voucher']);

        return view('bookings.show', compact('booking'));
    }

    public function edit(Booking $booking): View
    {
        $this->authorize('update', $booking);
        $booking->load('tour.hotels');

        return view('bookings.edit', [
            'booking' => $booking,
            'tour' => $booking->tour,
        ]);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): RedirectResponse
    {
        $this->authorize('update', $booking);
        $this->bookingService->updateBooking($booking, $request->validated());

        return redirect()
            ->route('bookings.index')
            ->with('success', 'Бронювання успішно оновлено!');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $this->authorize('delete', $booking);
        $this->bookingService->deleteBooking($booking);

        return redirect()
            ->route('bookings.index')
            ->with('success', 'Бронювання успішно видалено!');
    }

    public function cancel(Booking $booking): JsonResponse
    {
        $this->bookingService->cancelBooking($booking);

        return response()->json([
            'status' => 'success',
            'cancelled' => true,
            'data' => $booking,
        ], 200);
    }

    public function calculateTotal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'base_price' => ['required', 'numeric', 'min:0'],
            'hotel_id' => ['nullable', 'integer', 'exists:hotels,id'],
            'tourist_count' => ['nullable', 'integer', 'min:1', 'max:20'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $surcharge = ! empty($validated['hotel_id'])
            ? (float) Hotel::findOrFail((int) $validated['hotel_id'])->surcharge
            : 0.0;

        $total = $this->bookingService->calculateTotalPrice(
            (float) $validated['base_price'],
            $surcharge,
            (int) ($validated['tourist_count'] ?? 1),
            (float) ($validated['discount'] ?? 0)
        );

        return response()->json([
            'status' => 'success',
            'total_price' => $total,
        ], 200);
    }

    public function applyPromoCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        [$discountPercent, $promoId] = $this->bookingService->resolvePromoCode($validated['code']);

        if ($promoId === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Промокод недійсний або прострочений.',
                'discount_percent' => 0,
                'final_amount' => (float) $validated['amount'],
            ], 422);
        }

        $finalAmount = round((float) $validated['amount'] * (1 - $discountPercent / 100), 2);

        return response()->json([
            'status' => 'success',
            'discount_percent' => $discountPercent,
            'final_amount' => $finalAmount,
        ], 200);
    }

    public function confirmByManager(Booking $booking, int $managerId): JsonResponse
    {
        $this->bookingService->confirmByManager($booking, $managerId);

        return response()->json([
            'status' => 'success',
            'confirmed' => true,
            'data' => $booking,
        ], 200);
    }
}
