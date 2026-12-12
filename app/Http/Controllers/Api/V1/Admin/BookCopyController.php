<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\AddBookCopy;
use App\Actions\ListBookCopies;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookCopyResource;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class BookCopyController extends Controller
{
    /**
     * List a book's copies.
     *
     * Every copy, lost ones included: free copies first, then those on loan,
     * then lost ones, newest first within each. Admins only.
     */
    public function index(Book $book, ListBookCopies $listBookCopies): AnonymousResourceCollection
    {
        Gate::authorize('update', $book);

        return BookCopyResource::collection($listBookCopies->handle($book));
    }

    /**
     * Add a copy of a book.
     *
     * Adds one free copy, acquired today. Admins only.
     *
     * @status 201
     */
    public function store(Book $book, AddBookCopy $addBookCopy): JsonResponse
    {
        Gate::authorize('update', $book);

        return BookCopyResource::make($addBookCopy->handle($book))
            ->response()
            ->setStatusCode(201);
    }
}
