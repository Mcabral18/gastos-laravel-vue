<?php

namespace App\Http\Requests;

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
     * The category is optional, but when present it must be one of the
     * logged-in user's categories: nobody can attach an expense to a
     * category that belongs to someone else.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:'.self::MAX_AMOUNT_CENTS],
            'spent_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->id),
            ],
        ];
    }
}
