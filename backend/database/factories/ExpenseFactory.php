<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Expenses have no category by default; use ->for($category) to set one
     * (the category must belong to the same user).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category_id' => null,
            'description' => ucfirst(fake()->words(fake()->numberBetween(1, 3), true)),
            'amount_cents' => fake()->numberBetween(100, 30_000),
            'spent_on' => fake()->dateTimeBetween('-2 months', 'now')->format('Y-m-d'),
        ];
    }

    /**
     * Set the day the expense happened.
     */
    public function spentOn(string $date): static
    {
        return $this->state(fn (array $attributes) => [
            'spent_on' => $date,
        ]);
    }
}
