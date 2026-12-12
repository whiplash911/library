<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Reference data (roles, genres) is seeded everywhere; the dummy admin,
     * members, books, reservations and loans only in the local environment.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            GenreSeeder::class,
        ]);

        if (app()->isLocal()) {
            $this->call([
                LocalAdminSeeder::class,
                MemberSeeder::class,
                BookSeeder::class,
                ReservationSeeder::class,
                LoanSeeder::class,
            ]);
        }
    }
}
