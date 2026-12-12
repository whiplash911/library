<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\SearchAuthors;
use App\Http\Controllers\Controller;
use App\Http\Resources\AuthorResource;
use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AuthorController extends Controller
{
    /**
     * Search authors.
     *
     * Up to 20 authors whose name contains `search`, alphabetically, for
     * choosing a book's authors. Admins only.
     */
    public function index(Request $request, SearchAuthors $searchAuthors): AnonymousResourceCollection
    {
        Gate::authorize('create', Book::class);

        /** Text to look for in the author's name. */
        $search = $request->string('search')->limit(100, '')->value();

        return AuthorResource::collection($searchAuthors->handle($search));
    }
}
