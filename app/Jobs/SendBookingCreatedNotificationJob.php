<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendBookingCreatedNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Booking $booking
    ) {}

    public function handle(): void
    {
        Log::info('Сформовано сповіщення про нове бронювання туру.', [
            'booking_id' => $this->booking->id,
            'client_id' => $this->booking->client_id,
            'tour_id' => $this->booking->tour_id,
            'total_price' => $this->booking->total_price,
        ]);
    }
}
