<?php

namespace App\Http\Resources;

use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A loan as staff see it. Needs `member` and `items.copy.book` loaded;
 * `lender` and the books' `authors` are shown when loaded.
 *
 * @mixin Loan
 */
class AdminLoanResource extends JsonResource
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
            /** `on_loan`, `overdue` or `returned`. */
            'status' => $this->status(),
            'member' => [
                'id' => $this->member->id,
                'full_name' => $this->member->full_name,
                'email' => $this->member->email,
                'card_number' => $this->member->card_number,
            ],
            'reservation_id' => $this->reservation_id,
            /** The staff member who lent the books. */
            'lent_by' => $this->whenLoaded('lender', fn () => $this->lender?->full_name),
            'loaned_at' => $this->created_at?->toIso8601String(),
            /** The return date, `Y-m-d`. */
            'due_on' => $this->due_on->toDateString(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            'items' => $this->items->map(fn (LoanItem $item): array => [
                'id' => $item->id,
                'copy_id' => $item->book_copy_id,
                /** `on_loan`, `returned` or `lost`. */
                'status' => $item->state(),
                'returned_at' => $item->returned_at?->toIso8601String(),
                'book' => [
                    'id' => $item->copy->book->id,
                    'title' => $item->copy->book->title,
                    /** @var list<string>|null */
                    'authors' => $item->copy->book->relationLoaded('authors')
                        ? $item->copy->book->authors->pluck('name')->all()
                        : null,
                ],
            ])->all(),
        ];
    }
}
