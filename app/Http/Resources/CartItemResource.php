<?php

namespace App\Http\Resources;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Date;

/**
 * A book in the cart. Wraps a book loaded through `Cart::books()`, so the
 * pivot carries when it was added.
 *
 * @mixin Book
 */
class CartItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{book: CatalogueBookResource, added_at: string|null}
     */
    public function toArray(Request $request): array
    {
        $addedAt = $this->resource->getRelationValue('pivot')?->getAttribute('created_at');

        return [
            'book' => CatalogueBookResource::make($this->resource),
            /**
             * When the book was put in the cart.
             *
             * @var string|null
             */
            'added_at' => $addedAt === null ? null : Date::parse($addedAt)->toIso8601String(),
        ];
    }
}
