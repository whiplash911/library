<?php

namespace App\Http\Resources;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Expects `books` loaded with catalogue details.
 *
 * @mixin Reservation
 */
class ReservationResource extends JsonResource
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
            /** pending: staff haven't set the books aside yet; ready: waiting at the front desk until `pickup_by`; completed: picked up; cancelled. */
            'status' => $this->status,
            /** The reserved books, in the order they were added. */
            'books' => CatalogueBookResource::collection($this->whenLoaded('books')),
            'reserved_at' => $this->created_at?->toIso8601String(),
            'ready_at' => $this->ready_at?->toIso8601String(),
            /** Last day to pick the books up, once it is ready. */
            'pickup_by' => $this->pickup_by?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
