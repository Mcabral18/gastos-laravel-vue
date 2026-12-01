<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A category created by a user to group their expenses.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 */
#[Fillable(['name'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * Categories every new account starts with.
     */
    public const DEFAULT_NAMES = ['Alimentação', 'Transporte', 'Habitação', 'Saúde', 'Educação', 'Lazer', 'Outros'];

    /**
     * Maximum number of categories per user (protects against abuse).
     */
    public const MAX_PER_USER = 50;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }
}
