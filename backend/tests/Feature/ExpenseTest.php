<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15 12:00:00');
        $this->user = User::factory()->create();
    }

    /**
     * @return array{description: string, amount_cents: int, spent_on: string, category: string}
     */
    private function validPayload(): array
    {
        return [
            'description' => 'Supermercado',
            'amount_cents' => 1250,
            'spent_on' => '2026-12-10',
            'category' => 'food',
        ];
    }

    public function test_guests_cannot_access_expenses(): void
    {
        $this->getJson('/api/expenses')->assertUnauthorized();
        $this->postJson('/api/expenses', $this->validPayload())->assertUnauthorized();
    }

    public function test_users_with_unverified_email_cannot_access_expenses(): void
    {
        $unverified = User::factory()->unverified()->create();

        $this->actingAs($unverified, 'web')->getJson('/api/expenses')->assertForbidden();
    }

    public function test_listing_returns_only_the_users_expenses_for_the_month_with_total(): void
    {
        Expense::factory()->for($this->user)->spentOn('2026-12-01')->create(['amount_cents' => 1000]);
        Expense::factory()->for($this->user)->spentOn('2026-12-31')->create(['amount_cents' => 250]);
        Expense::factory()->for($this->user)->spentOn('2026-11-30')->create();
        Expense::factory()->spentOn('2026-12-05')->create();

        $response = $this->actingAs($this->user, 'web')->getJson('/api/expenses?month=2026-12');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.spent_on', '2026-12-31')
            ->assertJsonPath('data.1.spent_on', '2026-12-01')
            ->assertJsonPath('meta.month', '2026-12')
            ->assertJsonPath('meta.total_cents', 1250);
    }

    public function test_listing_defaults_to_the_current_month(): void
    {
        Expense::factory()->for($this->user)->spentOn('2026-12-03')->create();
        Expense::factory()->for($this->user)->spentOn('2026-11-03')->create();

        $this->actingAs($this->user, 'web')
            ->getJson('/api/expenses')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.month', '2026-12');
    }

    public function test_february_is_not_confused_with_march_at_the_end_of_a_month(): void
    {
        $this->travelTo('2026-03-31 12:00:00');
        Expense::factory()->for($this->user)->spentOn('2026-02-10')->create();

        $this->actingAs($this->user, 'web')
            ->getJson('/api/expenses?month=2026-02')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.month', '2026-02');
    }

    public function test_invalid_month_is_rejected(): void
    {
        $this->actingAs($this->user, 'web')
            ->getJson('/api/expenses?month=dezembro')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('month');
    }

    public function test_users_can_create_expenses(): void
    {
        $response = $this->actingAs($this->user, 'web')->postJson('/api/expenses', $this->validPayload());

        $response->assertCreated()
            ->assertJsonPath('data.description', 'Supermercado')
            ->assertJsonPath('data.amount_cents', 1250)
            ->assertJsonPath('data.spent_on', '2026-12-10')
            ->assertJsonPath('data.category', 'food');

        $this->assertSame(1, $this->user->expenses()->count());
    }

    public function test_expense_is_always_owned_by_the_logged_in_user(): void
    {
        $otherUser = User::factory()->create();

        $this->actingAs($this->user, 'web')
            ->postJson('/api/expenses', [...$this->validPayload(), 'user_id' => $otherUser->id])
            ->assertCreated();

        $this->assertSame(1, $this->user->expenses()->count());
        $this->assertSame(0, $otherUser->expenses()->count());
    }

    /**
     * @return array<string, array{0: string, 1: mixed}>
     */
    public static function invalidFields(): array
    {
        return [
            'missing description' => ['description', ''],
            'description too long' => ['description', str_repeat('a', 256)],
            'zero amount' => ['amount_cents', 0],
            'negative amount' => ['amount_cents', -500],
            'decimal amount' => ['amount_cents', 12.5],
            'amount too large' => ['amount_cents', 100_000_001],
            'text amount' => ['amount_cents', 'doze'],
            'invalid date' => ['spent_on', '2026-02-30'],
            'wrong date format' => ['spent_on', '10/12/2026'],
            'future date' => ['spent_on', '2026-12-16'],
            'unknown category' => ['category', 'casino'],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_expense_data_is_rejected(string $field, mixed $value): void
    {
        $this->actingAs($this->user, 'web')
            ->postJson('/api/expenses', [...$this->validPayload(), $field => $value])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame(0, Expense::count());
    }

    public function test_users_can_view_their_expense(): void
    {
        $expense = Expense::factory()->for($this->user)->create();

        $this->actingAs($this->user, 'web')
            ->getJson("/api/expenses/{$expense->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $expense->id);
    }

    public function test_users_can_update_their_expense(): void
    {
        $expense = Expense::factory()->for($this->user)->create();

        $this->actingAs($this->user, 'web')
            ->putJson("/api/expenses/{$expense->id}", [...$this->validPayload(), 'amount_cents' => 9999])
            ->assertOk()
            ->assertJsonPath('data.amount_cents', 9999);

        $this->assertSame(9999, $expense->fresh()->amount_cents);
    }

    public function test_users_can_delete_their_expense(): void
    {
        $expense = Expense::factory()->for($this->user)->create();

        $this->actingAs($this->user, 'web')
            ->deleteJson("/api/expenses/{$expense->id}")
            ->assertNoContent();

        $this->assertModelMissing($expense);
    }

    public function test_users_cannot_view_someone_elses_expense(): void
    {
        $expense = Expense::factory()->create();

        $this->actingAs($this->user, 'web')
            ->getJson("/api/expenses/{$expense->id}")
            ->assertNotFound();
    }

    public function test_users_cannot_update_someone_elses_expense(): void
    {
        $expense = Expense::factory()->create(['amount_cents' => 500]);

        $this->actingAs($this->user, 'web')
            ->putJson("/api/expenses/{$expense->id}", $this->validPayload())
            ->assertNotFound();

        $this->assertSame(500, $expense->fresh()->amount_cents);
    }

    public function test_users_cannot_delete_someone_elses_expense(): void
    {
        $expense = Expense::factory()->create();

        $this->actingAs($this->user, 'web')
            ->deleteJson("/api/expenses/{$expense->id}")
            ->assertNotFound();

        $this->assertModelExists($expense);
    }

    public function test_deleting_a_user_deletes_their_expenses(): void
    {
        $expense = Expense::factory()->for($this->user)->create();

        $this->user->delete();

        $this->assertModelMissing($expense);
    }
}
