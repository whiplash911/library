<?php

namespace App\Http\Resources;

use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Expects `book` loaded with catalogue details.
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
            /** pending: staff haven't set a copy aside yet; ready: waiting at the front desk until `pickup_by`. */
            'status' => $this->status,
            'book' => CatalogueBookResource::make($this->whenLoaded('book')),
            'reserved_at' => $this->created_at?->toIso8601String(),
            'ready_at' => $this->ready_at?->toIso8601String(),
            /** Last day to pick the book up, once it is ready. */
            'pickup_by' => $this->pickup_by?->toIso8601String(),
            'collected_at' => $this->collected_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
