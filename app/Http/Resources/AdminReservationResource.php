<?php

namespace App\Http\Resources;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A reservation as staff see it in a list. Expects `user` loaded, and the
 * `items_count` and `first_book_title` columns from `ListAdminReservations`.
 *
 * @mixin Reservation
 */
class AdminReservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'member' => [
                'id' => $this->user->id,
                'full_name' => $this->user->full_name,
                'email' => $this->user->email,
                'card_number' => $this->user->card_number,
            ],
            'books_count' => (int) $this->getAttribute('items_count'),
            'first_book_title' => $this->getAttribute('first_book_title'),
            'reserved_at' => $this->created_at?->toIso8601String(),
            'ready_at' => $this->ready_at?->toIso8601String(),
            'pickup_by' => $this->pickup_by?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
