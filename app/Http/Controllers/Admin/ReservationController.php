<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ListAdminReservations;
use App\Actions\ListCatalogueBooks;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminReservationResource;
use App\Http\Resources\CatalogueBookResource;
use App\Models\Book;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    /** How many matches the "Add a book" search shows. */
    private const int BOOK_RESULTS = 8;

    /**
     * Every member's reservations, newest first, with member, status and date filters.
     */
    public function index(Request $request, ListAdminReservations $listAdminReservations): Response
    {
        Gate::authorize('manage', Reservation::class);

        $filters = $this->filtersFrom($request);
        $reservations = $listAdminReservations->handle($filters);

        return Inertia::render('admin/reservations/index', [
            // Appended page by page by the "Show more" button.
            'reservations' => Inertia::scroll(fn () => AdminReservationResource::collection($reservations)),
            'total' => $reservations->total(),
            'filters' => $filters,
            'statuses' => $this->statusOptions(ReservationStatus::cases()),
        ]);
    }

    /**
     * One reservation: its member, its books and what staff can do next.
     */
    public function show(Request $request, Reservation $reservation, ListCatalogueBooks $listCatalogueBooks): Response
    {
        Gate::authorize('manage', Reservation::class);

        $reservation->load(['user', 'loan:id,reservation_id', 'books' => fn ($books) => $books->withCatalogueDetails()]);
        $bookSearch = $request->string('book')->trim()->limit(100, '')->value();

        return Inertia::render('admin/reservations/show', [
            'reservation' => [
                'id' => $reservation->id,
                'status' => $reservation->status,
                'reserved_at' => $reservation->created_at?->toIso8601String(),
                'ready_at' => $reservation->ready_at?->toIso8601String(),
                'pickup_by' => $reservation->pickup_by?->toIso8601String(),
                'completed_at' => $reservation->completed_at?->toIso8601String(),
                'cancelled_at' => $reservation->cancelled_at?->toIso8601String(),
                'can_change_books' => $reservation->status->isActive(),
                'loan_id' => $reservation->loan?->id,
                'member' => [
                    'id' => $reservation->user->id,
                    'full_name' => $reservation->user->full_name,
                    'email' => $reservation->user->email,
                    'phone' => $reservation->user->phone,
                    'card_number' => $reservation->user->card_number,
                ],
                'books' => CatalogueBookResource::collection($reservation->books)->resolve($request),
            ],
            'nextStatuses' => $this->statusOptions($reservation->status->allowedNext()),
            'bookSearch' => $bookSearch,
            // The "Add a book" search: empty until staff type (a partial reload with `?book=`),
            // and kept after a failed add so staff can pick another result.
            'bookResults' => fn () => $bookSearch === ''
                ? []
                : CatalogueBookResource::collection(
                    collect($listCatalogueBooks->handle([
                        'q' => $bookSearch,
                        'genre' => null,
                        'language' => null,
                        'added' => null,
                        'available' => false,
                        'sort' => 'title',
                    ])->items())
                        ->reject(fn (Book $book): bool => $reservation->books->contains($book))
                        ->take(self::BOOK_RESULTS)
                        ->values(),
                )->resolve($request),
        ]);
    }

    /**
     * Read the filters from the query string. Unknown values fall back to
     * "no filter" so a stale or hand-edited link still shows the list.
     *
     * @return array{member: string, status: string|null, from: string|null, to: string|null}
     */
    private function filtersFrom(Request $request): array
    {
        $date = function (string $key) use ($request): ?string {
            $value = $request->string($key)->value();

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && strtotime($value) !== false ? $value : null;
        };

        return [
            'member' => $request->string('member')->trim()->limit(100, '')->value(),
            'status' => ReservationStatus::tryFrom($request->string('status')->value())?->value,
            'from' => $date('from'),
            'to' => $date('to'),
        ];
    }

    /**
     * @param  list<ReservationStatus>  $statuses
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(array $statuses): array
    {
        return array_map(function (ReservationStatus $status): array {
            $label = __($status->label());

            return ['value' => $status->value, 'label' => is_string($label) ? $label : $status->label()];
        }, $statuses);
    }
}
