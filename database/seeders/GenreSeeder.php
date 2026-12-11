<?php

namespace Database\Seeders;

use App\Actions\ListCatalogueBooks;
use App\Models\Genre;
use Illuminate\Database\Seeder;

/**
 * The catalogue genres. Reference data: safe to run in every environment and more than once.
 */
class GenreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (ListCatalogueBooks::GENRES as $slug => $name) {
            Genre::query()->updateOrCreate(['slug' => $slug], ['name' => $name]);
        }
    }
}
