<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

trait NormalizesEmail
{
    /**
     * Trim and lowercase the email so "Ana@Mail.com " and "ana@mail.com" are the same account.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }
}
