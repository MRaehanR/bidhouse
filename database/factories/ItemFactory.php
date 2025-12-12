<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\Admin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Item>
 */
class ItemFactory extends Factory
{
    protected $model = Item::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startTime = now()->addHours(2);
        $endTime = $startTime->copy()->addDays(3);

        return [
            'name' => fake()->words(3, true),
            'description' => fake()->paragraph(),
            'starting_price' => fake()->numberBetween(10000, 1000000),
            'current_price' => null,
            'min_bid_increment' => 1000,
            'image_url' => null,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => fake()->randomElement(['draft', 'active', 'closed']),
            'winner_id' => null,
            'created_by' => Admin::factory(),
        ];
    }

    /**
     * Indicate that the item is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
            'start_time' => now()->subHour(),
            'end_time' => now()->addDays(3),
        ]);
    }

    /**
     * Indicate that the item is closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'closed',
        ]);
    }
}
