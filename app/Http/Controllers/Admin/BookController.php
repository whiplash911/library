<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ListAdminBooks;
use App\Actions\ListBookCopies;
use App\Actions\ListCatalogueBooks;
use App\Actions\SaveBook;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBookRequest;
use App\Http\Resources\AdminBookResource;
use App\Http\Resources\BookCopyResource;
use App\Http\Resources\GenreResource;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    /**
     * The catalogue, newest first, with a search by title, author or ISBN.
     */
    public function index(Request $request, ListAdminBooks $listAdminBooks): Response
    {
        Gate::authorize('viewAny', Book::class);

        $search = $request->string('search')->trim()->limit(100, '')->value();

        return Inertia::render('admin/books/index', [
            'books' => AdminBookResource::collection($listAdminBooks->handle($search)),
            'filters' => ['search' => $search],
        ]);
    }

    /**
     * The form to add a book.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Book::class);

        return Inertia::render('admin/books/form', [
            'book' => null,
            ...$this->formOptions($request),
        ]);
    }

    /**
     * Add a book with its copies, then show the empty form again for the next one.
     */
    public function store(SaveBookRequest $request, SaveBook $saveBook): RedirectResponse
    {
        /** @var array{title: string, authors: list<array{id?: int|null, name?: string|null}>, language: string} $details */
        $details = $request->validated();
        $book = $saveBook->handle($details);

        Inertia::flash('book_added', ['id' => $book->id, 'title' => $book->title]);

        return to_route('admin.books.create');
    }

    /**
     * A book's details in the same form, to change them, with its copies.
     */
    public function edit(Request $request, Book $book, ListBookCopies $listBookCopies): Response
    {
        Gate::authorize('update', $book);

        $book->load(['authors:id,name', 'genres:id,slug,name'])
            ->loadCount(['countedCopies as copies_total', 'availableCopies as copies_available']);

        return Inertia::render('admin/books/form', [
            'book' => AdminBookResource::make($book)->resolve($request),
            'copies' => BookCopyResource::collection($listBookCopies->handle($book))->resolve($request),
            ...$this->formOptions($request),
        ]);
    }

    /**
     * Save a book's changed details.
     */
    public function update(SaveBookRequest $request, Book $book, SaveBook $saveBook): RedirectResponse
    {
        /** @var array{title: string, authors: list<array{id?: int|null, name?: string|null}>, language: string} $details */
        $details = $request->validated();
        $saveBook->handle($details, $book);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The changes to “:title” were saved.', ['title' => $book->title])]);

        return to_route('admin.books.edit', $book);
    }

    /**
     * The genres and languages the form offers.
     *
     * @return array{genres: array<mixed>, languages: list<array{value: string, label: string}>}
     */
    private function formOptions(Request $request): array
    {
        $languages = [];

        foreach (ListCatalogueBooks::LANGUAGES as $value => $label) {
            $languages[] = ['value' => $value, 'label' => __($label)];
        }

        return [
            'genres' => GenreResource::collection(Genre::query()->orderBy('name')->get())->resolve($request),
            'languages' => $languages,
        ];
    }
}
