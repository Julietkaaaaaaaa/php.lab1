<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\BookingService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BookingServiceTest extends TestCase
{
    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BookingService;
    }

    public function test_calculates_total_price_with_hotel_surcharge_and_discount(): void
    {
        // (10000 базова ціна + 2000 доплата за готель) * 2 туристи - 10% знижка = 21600.00
        $result = $this->service->calculateTotalPrice(10000.00, 2000.00, 2, 10.0);

        $this->assertSame(21600.00, $result);
    }

    public function test_calculates_total_price_without_discount(): void
    {
        $result = $this->service->calculateTotalPrice(8500.00, 1500.00, 3);

        $this->assertSame(30000.00, $result);
    }

    public function test_throws_exception_for_invalid_discount_percentage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateTotalPrice(5000.00, 1000.00, 1, 120.0);
    }

    public function test_throws_exception_for_invalid_tourist_count(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateTotalPrice(5000.00, 1000.00, 0, 10.0);
    }
}
