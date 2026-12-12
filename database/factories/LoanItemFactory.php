<?php

namespace Database\Factories;

use App\Enums\CopyStatus;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoanItem>
 */
class LoanItemFactory extends Factory
{
    /**
     * Define the model's default state: a copy out on an open loan.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'loan_id' => Loan::factory(),
            'book_copy_id' => BookCopy::factory()->state(['status' => CopyStatus::Circulating]),
        ];
    }
}
