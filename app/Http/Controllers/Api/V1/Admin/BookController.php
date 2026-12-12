<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\ListAdminBooks;
use App\Actions\SaveBook;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBookRequest;
use App\Http\Resources\AdminBookResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BookController extends Controller
{
    /**
     * List the catalogue as staff.
     *
     * Newest first, 10 a page, with copy counts. `search` matches the title,
     * an author's name, or the ISBN (hyphens and spaces ignored). Admins only.
     */
    public function index(Request $request, ListAdminBooks $listAdminBooks): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Book::class);

        /** Text to look for in the title, an author's name or the ISBN. */
        $search = $request->string('search')->trim()->limit(100, '')->value();

        return AdminBookResource::collection($listAdminBooks->handle($search));
    }

    /**
     * Add a book.
     *
     * Adds the book with `quantity` free copies. Authors and genres are given
     * as an existing `id` or the `name` of a new one, which is added to the
     * catalogue. Send it as `multipart/form-data` to include a cover image.
     * Admins only.
     *
     * @status 201
     */
    public function store(SaveBookRequest $request, SaveBook $saveBook): JsonResponse
    {
        /** @var array{title: string, authors: list<array{id?: int|null, name?: string|null}>, language: string} $details */
        $details = $request->validated();

        return AdminBookResource::make($this->withDetails($saveBook->handle($details)))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a book as staff, with its copy counts. Admins only.
     */
    public function show(Book $book): AdminBookResource
    {
        Gate::authorize('view', $book);

        return AdminBookResource::make($this->withDetails($book));
    }

    /**
     * Change a book's details.
     *
     * Replaces the details, authors and genres; copies stay as they are, so
     * `quantity` is rejected. To upload a new cover, send `multipart/form-data`
     * as a `POST` with `_method=PUT`. Admins only.
     */
    public function update(SaveBookRequest $request, Book $book, SaveBook $saveBook): AdminBookResource
    {
        /** @var array{title: string, authors: list<array{id?: int|null, name?: string|null}>, language: string} $details */
        $details = $request->validated();

        return AdminBookResource::make($this->withDetails($saveBook->handle($details, $book)));
    }

    /**
     * Load what `AdminBookResource` needs.
     */
    private function withDetails(Book $book): Book
    {
        return $book->load(['authors:id,name', 'genres:id,slug,name'])
            ->loadCount(['countedCopies as copies_total', 'availableCopies as copies_available']);
    }
}
