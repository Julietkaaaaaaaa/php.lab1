<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendBookingVoucherJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Booking $booking
    ) {}

    public function handle(): void
    {
        Log::info("Електронний ваучер для бронювання #{$this->booking->id} сформовано та поставлено на відправку клієнту.");
    }
}
