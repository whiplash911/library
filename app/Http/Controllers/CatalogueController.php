<?php

namespace App\Http\Controllers;

use App\Actions\ListCatalogueBooks;
use App\Http\Resources\CatalogueBookResource;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogueController extends Controller
{
    /**
     * The public catalogue: newest books first, with search and filters, 24 books a page.
     */
    public function index(Request $request, ListCatalogueBooks $listCatalogueBooks): Response
    {
        $filters = $this->filtersFrom($request);
        $books = $listCatalogueBooks->handle($filters);

        return Inertia::render('catalogue/index', [
            // Appended page by page by the "Show more books" button.
            'books' => Inertia::scroll(fn () => CatalogueBookResource::collection($books)),
            'total' => $books->total(),
            'filters' => $filters,
            'options' => [
                'genres' => $this->options(ListCatalogueBooks::GENRES),
                'formats' => $this->options(ListCatalogueBooks::FORMATS),
                'languages' => $this->options(ListCatalogueBooks::LANGUAGES),
                'added' => $this->options(ListCatalogueBooks::ADDED),
                'sorts' => $this->options(ListCatalogueBooks::SORTS),
            ],
        ]);
    }

    /**
     * Read the filters from the query string. Unknown values fall back to
     * "no filter" so a stale or hand-edited link still shows the catalogue.
     *
     * @return array{q: string, genre: string|null, format: string|null, language: string|null, added: string|null, available: bool, sort: string}
     */
    private function filtersFrom(Request $request): array
    {
        $allowed = fn (string $key, array $values): ?string => array_key_exists($request->string($key)->value(), $values)
            ? $request->string($key)->value()
            : null;

        return [
            'q' => $request->string('q')->trim()->limit(100, '')->value(),
            'genre' => $allowed('genre', ListCatalogueBooks::GENRES),
            'format' => $allowed('format', ListCatalogueBooks::FORMATS),
            'language' => $allowed('language', ListCatalogueBooks::LANGUAGES),
            'added' => $allowed('added', ListCatalogueBooks::ADDED),
            'available' => $request->boolean('available'),
            'sort' => $allowed('sort', ListCatalogueBooks::SORTS) ?? 'newest',
        ];
    }

    /**
     * @param  array<string, string>  $labels
     * @return list<array{value: string, label: string}>
     */
    private function options(array $labels): array
    {
        return array_map(function (string $value, string $label): array {
            $translatedLabel = __($label);

            return ['value' => $value, 'label' => is_string($translatedLabel) ? $translatedLabel : $label];
        }, array_keys($labels), $labels);
    }
}
