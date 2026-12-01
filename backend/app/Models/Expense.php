<?php

namespace App\Models;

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
 * @property ?int $category_id
 * @property string $description
 * @property int $amount_cents
 * @property CarbonImmutable $spent_on
 * @property ?Category $category
 */
#[Fillable(['description', 'amount_cents', 'spent_on', 'category_id'])]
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
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The category is optional: deleting a category leaves its expenses "uncategorised".
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
