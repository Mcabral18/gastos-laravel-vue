<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with demo data for local development.
     *
     * Login: test@example.com / password  (never run this seeder in production)
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $user->createDefaultCategories();
        $categoryIds = $user->categories()->pluck('id');

        Expense::factory(40)
            ->for($user)
            ->state(new Sequence(fn () => ['category_id' => $categoryIds->random()]))
            ->create();
    }
}
