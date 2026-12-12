<?php

namespace App\Http\Resources;

use App\Models\BookCopy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A copy of a book, as staff see it. Load `currentLoanItem.loan.member` to
 * show who has it (see `ListBookCopies`).
 *
 * @mixin BookCopy
 */
class BookCopyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $loan = $this->relationLoaded('currentLoanItem') ? $this->currentLoanItem?->loan : null;

        return [
            'id' => $this->id,
            /** `free` (on the shelf), `circulating` (on loan) or `lost`. */
            'status' => $this->status,
            /** When the copy was added. */
            'added_at' => $this->created_at?->toIso8601String(),
            /**
             * The member who has the copy, while it is on loan.
             *
             * @var array{id: int, full_name: string|null}|null
             */
            'borrower' => $loan === null ? null : [
                'id' => $loan->member->id,
                'full_name' => $loan->member->full_name,
            ],
            /**
             * The loan the copy is out on, while it is on loan.
             *
             * @var array{id: int, due_on: string}|null
             */
            'loan' => $loan === null ? null : [
                'id' => $loan->id,
                'due_on' => $loan->due_on->toDateString(),
            ],
        ];
    }
}
