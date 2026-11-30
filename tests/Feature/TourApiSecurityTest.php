<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendBookingVoucherJob;
use App\Models\Booking;
use App\Models\Client;
use App\Models\Hotel;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TourApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role, string $email, string $phone): User
    {
        $user = User::create([
            'first_name' => 'Test',
            'last_name' => ucfirst($role),
            'phone' => $phone,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);

        if ($role === 'client') {
            Client::create(['user_id' => $user->id]);
        }

        return $user->fresh(['client']);
    }

    private function createSampleTour(): Tour
    {
        return Tour::create([
            'title' => 'Тестовий тур до Італії',
            'description' => 'Опис тестового туру',
            'destination_country' => 'Італія',
            'start_date' => '2026-08-10',
            'duration_days' => 7,
            'base_price' => 20000.00,
        ]);
    }

    private function createSampleHotel(): Hotel
    {
        return Hotel::create([
            'name' => 'Test Grand Hotel',
            'description' => 'Опис готелю',
            'stars' => 5,
            'city' => 'Рим',
            'address' => 'Via Roma, 1',
            'surcharge' => 2500.00,
        ]);
    }

    public function test_unauthenticated_user_cannot_create_tour_via_api(): void
    {
        $response = $this->postJson('/api/v1/tours', [
            'title' => 'Неавторизований тур',
            'destination_country' => 'Іспанія',
            'start_date' => '2026-09-01',
            'duration_days' => 5,
            'base_price' => 15000,
        ]);

        $response->assertStatus(401);
    }

    public function test_client_cannot_delete_tour_via_api(): void
    {
        $client = $this->createUserWithRole('client', 'client1@travel.test', '+380501111111');
        $tour = $this->createSampleTour();

        Sanctum::actingAs($client);

        $response = $this->deleteJson("/api/v1/tours/{$tour->id}");

        $response->assertStatus(403);
    }

    public function test_admin_can_create_tour_via_api(): void
    {
        $admin = $this->createUserWithRole('admin', 'admin@travel.test', '+380500000001');
        $hotel = $this->createSampleHotel();

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/tours', [
            'title' => 'Сонячна Греція',
            'description' => 'Відпочинок біля моря',
            'destination_country' => 'Греція',
            'start_date' => '2026-07-20',
            'duration_days' => 8,
            'base_price' => 23500,
            'hotel_ids' => [$hotel->id],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Сонячна Греція');
    }

    public function test_client_cannot_view_another_clients_booking_or_update_paid_booking(): void
    {
        $ownerUser = $this->createUserWithRole('client', 'owner@travel.test', '+380502222222');
        $intruderUser = $this->createUserWithRole('client', 'intruder@travel.test', '+380503333333');
        $tour = $this->createSampleTour();
        $hotel = $this->createSampleHotel();

        $booking = Booking::create([
            'client_id' => $ownerUser->client->id,
            'tour_id' => $tour->id,
            'hotel_id' => $hotel->id,
            'booking_date' => now(),
            'tourist_count' => 2,
            'total_price' => 45000.00,
            'payment_type' => 'card',
            'status' => 'paid',
        ]);

        // Чужий клієнт не може переглянути бронювання
        Sanctum::actingAs($intruderUser);
        $this->getJson("/api/v1/bookings/{$booking->id}")
            ->assertStatus(403);

        // Навіть власник не може змінити вже оплачене бронювання
        Sanctum::actingAs($ownerUser);
        $this->putJson("/api/v1/bookings/{$booking->id}", [
            'tourist_count' => 4,
        ])->assertStatus(403);
    }

    public function test_guest_is_redirected_to_login_when_accessing_tour_create_page(): void
    {
        $response = $this->get('/tours/create');

        $response->assertRedirect('/login');
    }

    public function test_client_cannot_edit_tour_or_another_users_booking_via_web(): void
    {
        $ownerUser = $this->createUserWithRole('client', 'webowner@travel.test', '+380504444444');
        $intruderUser = $this->createUserWithRole('client', 'webintruder@travel.test', '+380505555555');
        $tour = $this->createSampleTour();
        $hotel = $this->createSampleHotel();

        $booking = Booking::create([
            'client_id' => $ownerUser->client->id,
            'tour_id' => $tour->id,
            'hotel_id' => $hotel->id,
            'booking_date' => now(),
            'tourist_count' => 1,
            'total_price' => 22500.00,
            'payment_type' => 'cash',
            'status' => 'pending',
        ]);

        // Клієнт не має доступу до редагування туру
        $this->actingAs($intruderUser)
            ->get("/tours/{$tour->id}/edit")
            ->assertStatus(403);

        // Клієнт не має доступу до редагування чужого бронювання
        $this->actingAs($intruderUser)
            ->get("/bookings/{$booking->id}/edit")
            ->assertStatus(403);
    }

    public function test_voucher_generation_dispatches_send_voucher_job(): void
    {
        Queue::fake();

        $ownerUser = $this->createUserWithRole('client', 'queue@travel.test', '+380506666666');
        $tour = $this->createSampleTour();
        $hotel = $this->createSampleHotel();

        $booking = Booking::create([
            'client_id' => $ownerUser->client->id,
            'tour_id' => $tour->id,
            'hotel_id' => $hotel->id,
            'booking_date' => now(),
            'tourist_count' => 1,
            'total_price' => 22500.00,
            'payment_type' => 'card',
            'status' => 'paid',
        ]);

        $this->actingAs($ownerUser)
            ->postJson("/vouchers/{$booking->id}/generate")
            ->assertStatus(201);

        Queue::assertPushed(SendBookingVoucherJob::class, function (SendBookingVoucherJob $job) use ($booking): bool {
            return $job->booking->id === $booking->id;
        });
    }
}
