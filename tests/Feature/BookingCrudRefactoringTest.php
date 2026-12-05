<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendBookingCreatedNotificationJob;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Hotel;
use App\Models\PromoCode;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingCrudRefactoringTest extends TestCase
{
    use RefreshDatabase;

    private function createClientUser(string $email, string $phone): User
    {
        $user = User::create([
            'first_name' => 'Test',
            'last_name' => 'Client',
            'phone' => $phone,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'client',
        ]);

        Client::create(['user_id' => $user->id]);

        return $user->fresh(['client']);
    }

    public function test_client_can_create_booking_with_promo_code_and_dispatch_job(): void
    {
        Queue::fake();

        $clientUser = $this->createClientUser('client1@travel.test', '+380501111111');

        $tour = Tour::create([
            'title' => 'Сонячна Іспанія',
            'destination_country' => 'Іспанія',
            'start_date' => '2026-07-15',
            'duration_days' => 7,
            'base_price' => 10000.00,
        ]);

        $hotel = Hotel::create([
            'name' => 'Costa Brava Resort',
            'stars' => 5,
            'city' => 'Барселона',
            'address' => 'Sea Avenue, 1',
            'surcharge' => 2000.00,
        ]);

        $promo = PromoCode::create([
            'code' => 'SUMMER10',
            'discount_percent' => 10,
            'valid_until' => now()->addMonth(),
            'is_active' => true,
        ]);

        Sanctum::actingAs($clientUser);

        $response = $this->postJson('/api/v1/bookings', [
            'tour_id' => $tour->id,
            'hotel_id' => $hotel->id,
            'promo_code' => 'summer10',
            'tourist_count' => 2,
            'payment_type' => 'card',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('bookings', [
            'client_id' => $clientUser->client->id,
            'tour_id' => $tour->id,
            'hotel_id' => $hotel->id,
            'promo_code_id' => $promo->id,
            'tourist_count' => 2,
            'total_price' => 21600.00,
        ]);

        Queue::assertPushed(SendBookingCreatedNotificationJob::class);
    }

    public function test_web_and_api_controllers_produce_identical_database_state(): void
    {
        Queue::fake();

        $clientUser = $this->createClientUser('client2@travel.test', '+380502222222');

        $tour = Tour::create([
            'title' => 'Відпочинок в Італії',
            'destination_country' => 'Італія',
            'start_date' => '2026-08-10',
            'duration_days' => 7,
            'base_price' => 5000.00,
        ]);

        $hotel = Hotel::create([
            'name' => 'Roma Grand Hotel',
            'stars' => 4,
            'city' => 'Рим',
            'address' => 'Via Roma, 10',
            'surcharge' => 1000.00,
        ]);

        // 1. Створення через Web-маршрут (сесійна автентифікація)
        $webResponse = $this->actingAs($clientUser)->post('/bookings', [
            'tour_id' => $tour->id,
            'hotel_id' => $hotel->id,
            'tourist_count' => 2,
            'payment_type' => 'cash',
        ]);
        $webResponse->assertRedirect(route('bookings.index'));

        // 2. Створення через API-маршрут (токен Sanctum)
        Sanctum::actingAs($clientUser);
        $apiResponse = $this->postJson('/api/v1/bookings', [
            'tour_id' => $tour->id,
            'hotel_id' => $hotel->id,
            'tourist_count' => 2,
            'payment_type' => 'cash',
        ]);
        $apiResponse->assertStatus(201);

        $this->assertDatabaseCount('bookings', 2);

        $bookings = Booking::all();
        $this->assertSame((float) $bookings[0]->total_price, (float) $bookings[1]->total_price);
        $this->assertSame(12000.00, (float) $bookings[0]->total_price);

        Queue::assertPushed(SendBookingCreatedNotificationJob::class, 2);
    }
}
