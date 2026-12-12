<?php

namespace App\Http\Requests\Admin;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class StoreLoanRequest extends FormRequest
{
    /**
     * Only admins may lend books.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Loan::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $today = Loan::today();

        return [
            /** The member borrowing the books: an active (registered, not suspended) user. */
            'member_id' => ['required', 'integer', Rule::exists(User::class, 'id')->whereNotNull('registered_at')->whereNull('revoked_at')],
            /** The books to lend, 1 to 5. One free copy of each is lent. */
            'book_ids' => ['required', 'array', 'min:1', 'max:'.Loan::MAX_BOOKS],
            'book_ids.*' => ['integer', 'distinct', Rule::exists(Book::class, 'id')],
            /** The return date (`Y-m-d`). Defaults to a month from today. */
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after:'.$today->toDateString(), 'before_or_equal:'.$today->addYear()->toDateString()],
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
            'member_id.required' => __('Choose the member borrowing the books.'),
            'member_id.exists' => __('Only registered members who can log in may borrow books.'),
            'book_ids.required' => __('Choose at least one book.'),
            'book_ids.max' => __('A loan can hold up to :max books.', ['max' => Loan::MAX_BOOKS]),
            'due_on.after' => __('The return date must be after today.'),
            'due_on.before_or_equal' => __('The return date can be at most a year away.'),
        ];
    }

    public function member(): User
    {
        return User::query()->findOrFail($this->integer('member_id'));
    }

    /**
     * The chosen books, in the order given.
     *
     * @return Collection<int, Book>
     */
    public function books(): Collection
    {
        /** @var list<int> $ids */
        $ids = array_map('intval', (array) $this->input('book_ids', []));
        $books = Book::query()->findMany($ids)->keyBy('id');

        return collect($ids)->map(fn (int $id) => $books->get($id))->filter()->values();
    }

    public function dueOn(): CarbonImmutable
    {
        $dueOn = $this->string('due_on')->value();

        return $dueOn === ''
            ? Loan::defaultDueOn()
            : CarbonImmutable::createFromFormat('Y-m-d', $dueOn, config()->string('library.timezone'))->startOfDay();
    }
}
