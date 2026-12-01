<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query string accepted by GET /api/expenses:
 * ?month=2026-12&category_id=3&search=super
 */
class ListExpensesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $this->user()->id),
            ],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * The first day of the requested month (?month=2026-12), or of the current month.
     *
     * The "!" in the format resets the missing day to 1. Without it, asking for
     * "2026-02" on the 31st would overflow into March.
     */
    public function month(): CarbonImmutable
    {
        $month = $this->validated('month');

        return $month === null
            ? CarbonImmutable::now()->startOfMonth()
            : CarbonImmutable::createFromFormat('!Y-m', $month);
    }

    public function categoryId(): ?int
    {
        $categoryId = $this->validated('category_id');

        return $categoryId === null ? null : (int) $categoryId;
    }

    /**
     * The search text turned into a LIKE pattern ("%text%").
     *
     * "%" and "_" are wildcards in SQL LIKE, so they are escaped with "\":
     * searching for "50%" must find "Desconto 50%", not everything starting with "50".
     */
    public function searchPattern(): ?string
    {
        $search = trim((string) $this->validated('search'));

        if ($search === '') {
            return null;
        }

        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
    }
}
