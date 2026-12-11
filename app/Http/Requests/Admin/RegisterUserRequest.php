<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesEmail;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterUserRequest extends FormRequest
{
    use NormalizesEmail {
        prepareForValidation as normalizeEmail;
    }

    /**
     * Only admins may register library users.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /** The member's first name. */
            'first_name' => ['required', 'string', 'max:255'],
            /** The member's last name. */
            'last_name' => ['required', 'string', 'max:255'],
            /** The email address the registration invitation is sent to. */
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            /** The phone number in international format. Spaces, dashes and brackets are removed. */
            'phone' => ['required', 'string', 'regex:/^\+[1-9]\d{6,14}$/'],
            /** The number printed on the physical library card, if one was issued. */
            'card_number' => ['nullable', 'string', 'max:32', Rule::unique(User::class)],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter the phone number in international format, e.g. +359888123456.'),
        ];
    }

    /**
     * Normalise the email, and strip the spacing staff often type in phone numbers.
     */
    protected function prepareForValidation(): void
    {
        $this->normalizeEmail();

        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => preg_replace('/[\s().\/-]+/', '', $this->input('phone'))]);
        }
    }
}
