<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_new_accounts_start_with_the_default_categories(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Ana Silva',
            'email' => 'ana@example.com',
            'password' => 'uma-senha-bem-longa',
            'password_confirmation' => 'uma-senha-bem-longa',
        ])->assertCreated();

        $names = User::firstWhere('email', 'ana@example.com')->categories()->pluck('name')->all();

        $this->assertEqualsCanonicalizing(Category::DEFAULT_NAMES, $names);
    }

    public function test_guests_cannot_access_categories(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
    }

    public function test_users_only_see_their_own_categories_with_expense_counts(): void
    {
        $leisure = Category::factory()->for($this->user)->create(['name' => 'Lazer']);
        Category::factory()->for($this->user)->create(['name' => 'Casa']);
        Category::factory()->create(['name' => 'De outra pessoa']);
        Expense::factory(2)->for($this->user)->for($leisure)->create();

        $this->actingAs($this->user, 'web')
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Casa')
            ->assertJsonPath('data.0.expenses_count', 0)
            ->assertJsonPath('data.1.name', 'Lazer')
            ->assertJsonPath('data.1.expenses_count', 2);
    }

    public function test_users_can_create_categories(): void
    {
        $this->actingAs($this->user, 'web')
            ->postJson('/api/categories', ['name' => 'Ginásio'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Ginásio');

        $this->assertSame(['Ginásio'], $this->user->categories()->pluck('name')->all());
    }

    public function test_category_names_must_be_unique_per_user(): void
    {
        Category::factory()->for($this->user)->create(['name' => 'Lazer']);

        $this->actingAs($this->user, 'web')
            ->postJson('/api/categories', ['name' => 'Lazer'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_different_users_can_have_categories_with_the_same_name(): void
    {
        Category::factory()->create(['name' => 'Lazer']);

        $this->actingAs($this->user, 'web')
            ->postJson('/api/categories', ['name' => 'Lazer'])
            ->assertCreated();
    }

    public function test_category_name_is_required_and_limited_in_size(): void
    {
        $this->actingAs($this->user, 'web')
            ->postJson('/api/categories', ['name' => ''])
            ->assertJsonValidationErrors('name');

        $this->actingAs($this->user, 'web')
            ->postJson('/api/categories', ['name' => str_repeat('a', 51)])
            ->assertJsonValidationErrors('name');
    }

    public function test_users_cannot_have_more_than_the_maximum_categories(): void
    {
        Category::factory(Category::MAX_PER_USER)->for($this->user)->create();

        $this->actingAs($this->user, 'web')
            ->postJson('/api/categories', ['name' => 'Mais uma'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertSame(Category::MAX_PER_USER, $this->user->categories()->count());
    }

    public function test_users_can_rename_their_category_keeping_the_same_name(): void
    {
        $category = Category::factory()->for($this->user)->create(['name' => 'Lazer']);

        $this->actingAs($this->user, 'web')
            ->putJson("/api/categories/{$category->id}", ['name' => 'Lazer'])
            ->assertOk();

        $this->actingAs($this->user, 'web')
            ->putJson("/api/categories/{$category->id}", ['name' => 'Diversão'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Diversão');

        $this->assertSame('Diversão', $category->fresh()->name);
    }

    public function test_deleting_a_category_keeps_its_expenses_without_category(): void
    {
        $category = Category::factory()->for($this->user)->create();
        $expense = Expense::factory()->for($this->user)->for($category)->create();

        $this->actingAs($this->user, 'web')
            ->deleteJson("/api/categories/{$category->id}")
            ->assertNoContent();

        $this->assertModelMissing($category);
        $this->assertModelExists($expense);
        $this->assertNull($expense->fresh()->category_id);
    }

    public function test_users_cannot_change_or_delete_someone_elses_category(): void
    {
        $category = Category::factory()->create(['name' => 'Original']);

        $this->actingAs($this->user, 'web')
            ->putJson("/api/categories/{$category->id}", ['name' => 'Alterado'])
            ->assertNotFound();

        $this->actingAs($this->user, 'web')
            ->deleteJson("/api/categories/{$category->id}")
            ->assertNotFound();

        $this->assertSame('Original', $category->fresh()->name);
    }
}
