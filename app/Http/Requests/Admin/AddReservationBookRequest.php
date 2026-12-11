<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddReservationBookRequest extends FormRequest
{
    /**
     * Staff only.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage', Reservation::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')],
        ];
    }
}
