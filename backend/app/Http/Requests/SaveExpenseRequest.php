<?php

namespace App\Http\Requests;

use App\Enums\ExpenseCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation used both to create and to update (PUT) an expense.
 */
class SaveExpenseRequest extends FormRequest
{
    /**
     * Largest accepted amount: 1 000 000,00 € (in cents).
     */
    public const MAX_AMOUNT_CENTS = 100_000_000;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:'.self::MAX_AMOUNT_CENTS],
            'spent_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'category' => ['required', Rule::enum(ExpenseCategory::class)],
        ];
    }
}
