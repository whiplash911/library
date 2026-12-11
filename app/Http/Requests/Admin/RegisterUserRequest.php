<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesEmail;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterUserRequest extends FormRequest
{
    use NormalizesEmail;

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
            /** The email address the registration invitation is sent to. */
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            /** The number printed on the physical library card, if one was issued. */
            'card_number' => ['nullable', 'string', 'max:32', Rule::unique(User::class)],
        ];
    }
}
