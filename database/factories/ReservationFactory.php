<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reservation_code' => 'RES-' . Str::upper(Str::random(8)),
            'user_id' => User::factory(),
            'event_date' => now()->addDays(rand(30, 180)),
            'event_time' => '10:00:00',
            'venue_name' => $this->faker->company() . ' Hall',
            'venue_address' => $this->faker->address(),
            'concept_notes' => $this->faker->optional()->paragraph(),
            'total_amount' => rand(5000000, 50000000),
            'status' => 'menunggu',
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'selesai',
            'event_date' => now()->subDays(rand(10, 60)),
        ]);
    }
}