<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function createCompletedReservation(User $user): Reservation
    {
        return Reservation::factory()->create([
            'user_id' => $user->id,
            'status' => 'selesai',
            'event_date' => now()->subDays(10),
        ]);
    }

    // Customer Tests

    public function test_customer_can_view_review_form_for_completed_reservation()
    {
        $user = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($user);

        $this->actingAs($user)
            ->get(route('reservations.reviews.create', $reservation))
            ->assertOk()
            ->assertViewIs('customer.reviews.create')
            ->assertViewHas('reservation', $reservation);
    }

    public function test_customer_cannot_view_review_form_for_incomplete_reservation()
    {
        $user = User::factory()->create(['role' => 'customer']);
        $reservation = Reservation::factory()->create([
            'user_id' => $user->id,
            'status' => 'diterima',
        ]);

        $this->actingAs($user)
            ->get(route('reservations.reviews.create', $reservation))
            ->assertRedirect(route('customer.reservations.show', $reservation))
            ->assertSessionHas('error');
    }

    public function test_customer_cannot_view_review_form_for_other_users_reservation()
    {
        $user1 = User::factory()->create(['role' => 'customer']);
        $user2 = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($user2);

        $this->actingAs($user1)
            ->get(route('reservations.reviews.create', $reservation))
            ->assertForbidden();
    }

    public function test_customer_cannot_create_duplicate_review()
    {
        $user = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($user);
        Review::factory()->create([
            'user_id' => $user->id,
            'reservation_id' => $reservation->id,
        ]);

        $this->actingAs($user)
            ->get(route('reservations.reviews.create', $reservation))
            ->assertRedirect(route('customer.reservations.show', $reservation))
            ->assertSessionHas('error');
    }

    public function test_customer_can_submit_review()
    {
        $user = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($user);

        $response = $this->actingAs($user)
            ->post(route('reservations.reviews.store', $reservation), [
                'rating' => 5,
                'comment' => 'Sangat puas dengan pelayanannya!',
            ]);

        $response->assertRedirect(route('customer.reservations.show', $reservation))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'reservation_id' => $reservation->id,
            'rating' => 5,
            'comment' => 'Sangat puas dengan pelayanannya!',
            'is_approved' => false,
        ]);
    }

    public function test_customer_can_submit_review_with_images()
    {
        $user = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($user);

        $image = \Illuminate\Http\UploadedFile::fake()->image('review.jpg');

        $this->actingAs($user)
            ->post(route('reservations.reviews.store', $reservation), [
                'rating' => 4,
                'comment' => 'Bagus sekali!',
                'images' => [$image],
            ])
            ->assertRedirect(route('customer.reservations.show', $reservation))
            ->assertSessionHas('success');

        $review = Review::where('reservation_id', $reservation->id)->first();
        $this->assertNotNull($review);
        $this->assertNotNull($review->images);
        $this->assertCount(1, $review->images);
    }

    public function test_customer_review_validation_requires_rating()
    {
        $user = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($user);

        $response = $this->actingAs($user)
            ->post(route('reservations.reviews.store', $reservation), [
                'comment' => 'Tanpa rating',
            ]);

        $response->assertSessionHasErrors('rating');
    }

    public function test_customer_review_validation_rating_range()
    {
        $user = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($user);

        $response = $this->actingAs($user)
            ->post(route('reservations.reviews.store', $reservation), [
                'rating' => 6,
                'comment' => 'Rating terlalu tinggi',
            ]);

        $response->assertSessionHasErrors('rating');
    }

    public function test_customer_can_view_approved_reviews()
    {
        $user = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($user);

        Review::factory()->create([
            'user_id' => $user->id,
            'reservation_id' => $reservation->id,
            'rating' => 5,
            'comment' => 'Test review',
            'is_approved' => true,
        ]);

        $response = $this->actingAs($user)
            ->get(route('reservations.reviews.show', $reservation));

        $response->assertOk()
            ->assertViewIs('customer.reviews.show')
            ->assertViewHas('reviews');
    }

    // Admin Tests

    public function test_admin_can_view_pending_reviews()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($customer);

        Review::factory()->create([
            'user_id' => $customer->id,
            'reservation_id' => $reservation->id,
            'is_approved' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reviews.index'));

        $response->assertOk()
            ->assertViewIs('admin.reviews.index')
            ->assertViewHas('reviews');
    }

    public function test_admin_can_approve_review()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($customer);

        $review = Review::factory()->create([
            'user_id' => $customer->id,
            'reservation_id' => $reservation->id,
            'is_approved' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.reviews.approve', $review))
            ->assertRedirect()
            ->assertSessionHas('success');

        $review->refresh();
        $this->assertTrue($review->is_approved);
        $this->assertEquals($admin->id, $review->approved_by);
        $this->assertNotNull($review->approved_at);
    }

    public function test_admin_can_reject_review()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $reservation = $this->createCompletedReservation($customer);

        $review = Review::factory()->create([
            'user_id' => $customer->id,
            'reservation_id' => $reservation->id,
            'is_approved' => false,
            'images' => ['reviews/test.jpg'],
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.reviews.reject', $review))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_admin_can_search_reviews()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Rani Andri', 'email' => 'rani@test.com']);
        $reservation = $this->createCompletedReservation($customer);

        Review::factory()->create([
            'user_id' => $customer->id,
            'reservation_id' => $reservation->id,
            'is_approved' => false,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reviews.index', ['search' => 'Rani']));

        $response->assertOk()
            ->assertViewHas('reviews', function ($reviews) {
                return $reviews->count() === 1;
            });
    }
}