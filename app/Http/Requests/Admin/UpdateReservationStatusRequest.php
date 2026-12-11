<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReservationStatusRequest extends FormRequest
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
            // Staff never move a reservation back to pending.
            'status' => ['required', Rule::enum(ReservationStatus::class)->except([ReservationStatus::Pending])],
        ];
    }
}
