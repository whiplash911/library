<?php

namespace Database\Seeders;

use App\Actions\LendBooks;
use App\Actions\ReturnLoanItem;
use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Dummy loans for local development.
 *
 * Every completed reservation became a loan when it was picked up, and about
 * 150 more were made at the desk over the past three months. Loans made more
 * than five weeks ago are mostly back; some newer ones are, too. The rest are
 * open, a few of them overdue. Run it after `ReservationSeeder`.
 */
class LoanSeeder extends Seeder
{
    /** Roughly how many loans to make at the desk. */
    public int $deskLoans = 150;

    /**
     * Run the database seeds.
     */
    public function run(LendBooks $lendBooks, ReturnLoanItem $returnLoanItem): void
    {
        $staff = User::query()->whereHas('roles', fn (Builder $roles) => $roles->where('name', UserRole::Admin))->first();
        $memberIds = User::query()
            ->active()
            ->whereHas('roles', fn (Builder $roles) => $roles->where('name', UserRole::Member))
            ->pluck('id')
            ->all();

        if ($staff === null || count($memberIds) < 40) {
            throw new RuntimeException('Seed the admin and members first: run `php artisan migrate:fresh --seed`.');
        }

        $planned = [];

        Reservation::query()
            ->where('status', ReservationStatus::Completed)
            ->with(['user', 'books'])
            ->each(function (Reservation $reservation) use (&$planned): void {
                $planned[] = [
                    'member' => $reservation->user,
                    'books' => $reservation->books,
                    'at' => CarbonImmutable::instance($reservation->completed_at ?? $reservation->created_at ?? now()),
                    'reservation' => $reservation,
                ];
            });

        $bookIds = Book::query()->whereHas('availableCopies')->inRandomOrder()->limit(2000)->pluck('id')->all();

        for ($index = 0; $index < $this->deskLoans; $index++) {
            $planned[] = [
                'member' => User::query()->findOrFail((int) fake()->randomElement($memberIds)),
                'books' => Book::query()->findMany(fake()->randomElements($bookIds, fake()->numberBetween(1, 3))),
                'at' => CarbonImmutable::now()->subMinutes(fake()->numberBetween(30, 90 * 24 * 60)),
                'reservation' => null,
            ];
        }

        // Oldest first, so the newest loans are the ones still out.
        usort($planned, fn (array $a, array $b): int => $a['at'] <=> $b['at']);

        foreach ($planned as $plan) {
            /** @var CarbonImmutable $at */
            $at = $plan['at'];

            try {
                $loan = $lendBooks->handle($plan['member'], $plan['books'], $at->addMonthNoOverflow(), $staff, $plan['reservation']);
            } catch (ValidationException) {
                continue; // The member had too many loans, or a book had no copy left.
            }

            $loan->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
            $this->maybeReturn($loan, $at, $returnLoanItem);
        }
    }

    /**
     * Bring the books back for most older loans and some newer ones, dated
     * within the loan's month (or a little late).
     */
    private function maybeReturn(Loan $loan, CarbonImmutable $lentAt, ReturnLoanItem $returnLoanItem): void
    {
        $ageInDays = $lentAt->diffInDays(now());
        $chance = $ageInDays > 35 ? 88 : ($ageInDays > 10 ? 35 : 5);

        if (fake()->numberBetween(1, 100) > $chance || $lentAt->addDays(3)->isFuture()) {
            return;
        }

        $returnedAt = CarbonImmutable::instance(fake()->dateTimeBetween($lentAt->addDays(3), min(now(), $lentAt->addDays(40))));

        foreach ($loan->items as $item) {
            $returnLoanItem->handle($item);
            $item->forceFill(['returned_at' => $returnedAt])->save();
        }

        $loan->refresh();

        if ($loan->returned_at !== null) {
            $loan->forceFill(['returned_at' => $returnedAt])->save();
        }
    }
}
