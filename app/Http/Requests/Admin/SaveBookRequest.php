<?php

namespace App\Http\Requests\Admin;

use App\Actions\ListCatalogueBooks;
use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A book's details, for adding a book (`books.store`) or changing one
 * (`books.update`). The number of copies is only given when adding.
 */
class SaveBookRequest extends FormRequest
{
    /**
     * Only admins may add or change books.
     */
    public function authorize(): bool
    {
        $book = $this->book();

        return $book === null
            ? $this->user()?->can('create', Book::class) ?? false
            : $this->user()?->can('update', $book) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            /** The authors in credit order: each an existing author's `id`, or the `name` of a new author. */
            'authors' => ['required', 'array', 'min:1', 'max:10'],
            'authors.*' => ['array:id,name'],
            'authors.*.id' => ['nullable', 'integer', Rule::exists(Author::class, 'id')],
            'authors.*.name' => ['required_without:authors.*.id', 'nullable', 'string', 'max:255'],
            /** The genres: each an existing genre's `id`, or the `name` of a new genre. */
            'genres' => ['nullable', 'array', 'max:10'],
            'genres.*' => ['array:id,name'],
            'genres.*.id' => ['nullable', 'integer', Rule::exists(Genre::class, 'id')],
            'genres.*.name' => ['required_without:genres.*.id', 'nullable', 'string', 'max:64', 'regex:/[\pL\pN]/u'],
            /** ISBN-10 or ISBN-13. Hyphens and spaces are removed. */
            'isbn' => ['nullable', 'string', 'regex:/^(\d{9}[\dX]|\d{13})$/', Rule::unique(Book::class)->ignore($this->book())],
            'publisher' => ['nullable', 'string', 'max:255'],
            'published_year' => ['nullable', 'integer', 'min:1', 'max:'.now()->year],
            'pages' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'language' => ['required', Rule::in(array_keys(ListCatalogueBooks::LANGUAGES))],
            'description' => ['nullable', 'string', 'max:5000'],
            /** A JPG, PNG or WebP cover image, up to 5 MB. It replaces the current cover. */
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            /** Remove the current cover (ignored when a new cover is sent). */
            'remove_cover' => ['nullable', 'boolean'],
            /** How many copies the library holds. Only when adding a book: copies aren't changed here. */
            'quantity' => $this->book() === null
                ? ['required', 'integer', 'min:1', 'max:99']
                : ['prohibited'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => __('Enter the book’s title.'),
            'authors.required' => __('Choose at least one author.'),
            'authors.min' => __('Choose at least one author.'),
            'isbn.regex' => __('An ISBN has 10 or 13 digits.'),
            'quantity.required' => __('Enter a number from 1 to 99.'),
            'quantity.integer' => __('Enter a number from 1 to 99.'),
            'quantity.min' => __('Enter a number from 1 to 99.'),
            'quantity.max' => __('Enter a number from 1 to 99.'),
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'isbn' => 'ISBN',
        ];
    }

    /**
     * Strip the hyphens and spaces staff type in an ISBN.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('isbn'))) {
            $this->merge(['isbn' => strtoupper((string) preg_replace('/[\s-]+/', '', $this->input('isbn')))]);
        }
    }

    /**
     * The book being changed, or null when adding one.
     */
    private function book(): ?Book
    {
        $book = $this->route('book');

        return $book instanceof Book ? $book : null;
    }
}
