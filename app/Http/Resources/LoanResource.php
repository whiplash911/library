<?php

namespace App\Http\Resources;

use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One of the member's own loans, with its books.
 *
 * @mixin Loan
 */
class LoanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            /** `on_loan`, `overdue` (past its return date) or `returned` (every book is back). */
            'status' => $this->status(),
            'loaned_at' => $this->created_at?->toIso8601String(),
            /** The return date, `Y-m-d`. */
            'due_on' => $this->due_on->toDateString(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            /** The reservation the loan was made from, or null when lent at the desk. */
            'reservation_id' => $this->reservation_id,
            'items' => $this->items->map(fn (LoanItem $item): array => [
                'id' => $item->id,
                /** `on_loan`, `returned` or `lost`. */
                'status' => $item->state(),
                'returned_at' => $item->returned_at?->toIso8601String(),
                'book' => CatalogueBookResource::make($item->copy->book)->resolve($request),
            ])->all(),
        ];
    }
}
