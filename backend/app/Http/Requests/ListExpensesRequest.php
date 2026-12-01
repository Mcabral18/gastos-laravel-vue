<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class ListExpensesRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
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
}
