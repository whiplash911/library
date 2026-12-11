<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

/**
 * Trim and lowercase the `email` input before validation, so lookups and
 * uniqueness checks match how emails are stored (see `User::email()`).
 */
trait NormalizesEmail
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }
}
