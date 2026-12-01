<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use Carbon\CarbonImmutable;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An expense belonging to a user.
 *
 * Money is stored as an integer number of cents (12,50 € => 1250) to avoid
 * floating point rounding errors.
 *
 * @property int $id
 * @property int $user_id
 * @property string $description
 * @property int $amount_cents
 * @property CarbonImmutable $spent_on
 * @property ExpenseCategory $category
 */
#[Fillable(['description', 'amount_cents', 'spent_on', 'category'])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'spent_on' => 'immutable_date',
            'category' => ExpenseCategory::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
