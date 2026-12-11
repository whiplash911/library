<?php

namespace Database\Seeders;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Dummy reservations for local development, from the seeded members and books.
 *
 * About 200 reservations of 1–3 books each. Most were picked up over the past
 * six months; roughly ten each are pending, ready for pick-up and cancelled.
 * Each open reservation (pending or ready) belongs to a different member, so no
 * member goes over the limit or holds a book twice.
 * Run it after `MemberSeeder` and `BookSeeder` on a fresh database.
 */
class ReservationSeeder extends Seeder
{
    /** Roughly how many reservations to create. */
    public int $count = 200;

    /** @var list<array<string, mixed>> */
    private array $reservations = [];

    /** @var list<array<string, mixed>> */
    private array $items = [];

    private int $nextId;

    /** @var array<int, int> */
    private array $bookIds;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $members = User::query()
            ->active()
            ->whereHas('roles', fn (Builder $roles) => $roles->where('name', UserRole::Member))
            ->pluck('registered_at', 'id');
        $this->bookIds = Book::query()->whereHas('circulatingCopies')->pluck('id')->map(intval(...))->all();

        if ($members->count() < 40 || count($this->bookIds) < 10) {
            throw new RuntimeException('Seed members and books first: run `php artisan migrate:fresh --seed`.');
        }

        $this->nextId = (int) DB::table('reservations')->max('id') + 1;
        $now = CarbonImmutable::now();

        $pending = fake()->numberBetween(8, 12);
        $ready = fake()->numberBetween(8, 12);
        $cancelled = fake()->numberBetween(8, 12);
        $completed = $this->count - $pending - $ready - $cancelled;

        // Open reservations go to members who have none yet, one each.
        $memberIds = $members->keys()->shuffle()->values();
        $openMembers = $memberIds->splice(0, $pending + $ready);

        foreach ($openMembers->take($pending) as $memberId) {
            $placed = $this->after($members[$memberId], $now->subMinutes(fake()->numberBetween(10, 2 * 24 * 60)));
            $this->add($memberId, ReservationStatus::Pending, $placed);
        }

        foreach ($openMembers->slice($pending) as $memberId) {
            $readyAt = $now->subMinutes(fake()->numberBetween(30, 3 * 24 * 60 - 60));
            $placed = $this->after($members[$memberId], $readyAt->subMinutes(fake()->numberBetween(60, 36 * 60)));
            $this->add($memberId, ReservationStatus::Ready, $placed, [
                'ready_at' => $readyAt,
                'pickup_by' => $this->pickupBy($readyAt),
            ]);
        }

        for ($index = 0; $index < $cancelled; $index++) {
            $memberId = (int) $memberIds->random();
            $placed = $this->after($members[$memberId], $now->subMinutes(fake()->numberBetween(5 * 24 * 60, 60 * 24 * 60)));
            // About half were cancelled before being set aside; the rest weren't picked up in time.
            $wasReady = fake()->boolean();
            $readyAt = $placed->addMinutes(fake()->numberBetween(60, 36 * 60));
            $this->add($memberId, ReservationStatus::Cancelled, $placed, $wasReady
                ? ['ready_at' => $readyAt, 'pickup_by' => $this->pickupBy($readyAt), 'cancelled_at' => $this->pickupBy($readyAt)->addMinutes(fake()->numberBetween(60, 600))]
                : ['cancelled_at' => $placed->addMinutes(fake()->numberBetween(5, 3 * 24 * 60))]);
        }

        for ($index = 0; $index < $completed; $index++) {
            $memberId = (int) $memberIds->random();
            $placed = $this->after($members[$memberId], $now->subMinutes(fake()->numberBetween(6 * 24 * 60, 180 * 24 * 60)));
            $readyAt = $placed->addMinutes(fake()->numberBetween(60, 2 * 24 * 60));
            $this->add($memberId, ReservationStatus::Completed, $placed, [
                'ready_at' => $readyAt,
                'pickup_by' => $this->pickupBy($readyAt),
                'completed_at' => $readyAt->addMinutes(fake()->numberBetween(30, 3 * 24 * 60)),
            ]);
        }

        DB::transaction(function (): void {
            foreach (array_chunk($this->reservations, 250) as $chunk) {
                DB::table('reservations')->insert($chunk);
            }

            foreach (array_chunk($this->items, 500) as $chunk) {
                DB::table('reservation_items')->insert($chunk);
            }
        });
    }

    /**
     * Queue one reservation with 1–3 different books.
     *
     * @param  array<string, CarbonImmutable>  $dates  The status's own timestamps.
     */
    private function add(int $memberId, ReservationStatus $status, CarbonImmutable $placed, array $dates = []): void
    {
        $id = $this->nextId++;
        $lastChange = max([$placed, ...array_values(array_diff_key($dates, ['pickup_by' => true]))]);

        $this->reservations[] = [
            'id' => $id,
            'user_id' => $memberId,
            'status' => $status->value,
            'ready_at' => $dates['ready_at'] ?? null,
            'pickup_by' => $dates['pickup_by'] ?? null,
            'completed_at' => $dates['completed_at'] ?? null,
            'cancelled_at' => $dates['cancelled_at'] ?? null,
            'created_at' => $placed,
            'updated_at' => $lastChange,
        ];

        foreach ((array) fake()->randomElements($this->bookIds, fake()->numberBetween(1, 3)) as $bookId) {
            $this->items[] = [
                'reservation_id' => $id,
                'book_id' => $bookId,
                'created_at' => $placed,
                'updated_at' => $placed,
            ];
        }
    }

    /**
     * A ready reservation waits at the desk until the end of its last pick-up day.
     */
    private function pickupBy(CarbonImmutable $readyAt): CarbonImmutable
    {
        return Reservation::pickupDeadline($readyAt);
    }

    /**
     * The given date, but not before the member registered.
     */
    private function after(mixed $registeredAt, CarbonImmutable $date): CarbonImmutable
    {
        $registered = $registeredAt instanceof CarbonImmutable ? $registeredAt : CarbonImmutable::parse((string) $registeredAt);

        return $date->max($registered->addHour());
    }
}
