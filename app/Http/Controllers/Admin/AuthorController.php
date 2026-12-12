<?php

namespace App\Http\Controllers\Admin;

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
     * Authors whose name contains the search, for the book form's authors box.
     */
    public function index(Request $request, SearchAuthors $searchAuthors): AnonymousResourceCollection
    {
        Gate::authorize('create', Book::class);

        return AuthorResource::collection($searchAuthors->handle($request->string('search')->limit(100, '')->value()));
    }
}
