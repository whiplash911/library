<?php

namespace App\Http\Resources;

use App\Models\BookCopy;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A copy of a book, as staff see it.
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
        return [
            'id' => $this->id,
            /** `free` (on the shelf), `circulating` (on loan) or `lost`. */
            'status' => $this->status,
            /** When the copy was added. */
            'added_at' => $this->created_at?->toIso8601String(),
            /**
             * Who has the copy on loan. Always null until loans are built.
             *
             * @var array{id: int, name: string}|null
             */
            'borrower' => null,
            /**
             * The loan the copy is out on. Always null until loans are built.
             *
             * @var string|null
             */
            'loan_url' => null,
        ];
    }
}
