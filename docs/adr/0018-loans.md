# 18. Loans

- **Status:** Accepted
- **Date:** 2026-12-12

## Context

Copies could be marked on loan, but nothing recorded who had them or when they were due back. Completing a reservation didn't hand any copies over. Staff need to lend books at the desk, see what is out, and take books back.

## Decision

**Model**

- A `Loan` belongs to a member (`user_id`), and records the staff member who lent the books (`lent_by`), the reservation it came from (`reservation_id`, if any), a return date (`due_on`) and `returned_at`.
- A `LoanItem` is one copy in the loan. It is out until it has `returned_at` or `lost_at`. `BookCopy::currentLoanItem()` gives an on-loan copy's loan and member.
- `LoanStatus` is worked out, never stored: `on_loan`, `overdue` (still out after `due_on`, by `library.timezone`) or `returned`. Nothing is sent to members about overdue loans.

**Lending** (`LendBooks`, used at the desk and when a reservation is completed)

- Only active members (registered, not suspended) may borrow.
- A loan holds 1 to 5 different books (`Loan::MAX_BOOKS`). A member may have `library.max_loans` open loans (`LIBRARY_MAX_LOANS`, default 5).
- Staff choose books, not copies: each book's oldest free copy is lent, locked for update, and becomes `circulating`. A book with no free copy is refused, by name.
- The return date defaults to a month from today (`Loan::defaultDueOn()`). At the desk staff can pick another, from tomorrow to a year ahead.
- Marking a reservation **completed** lends its books in the same transaction. If any book has no free copy, or the member has too many open loans, completing is refused and nothing changes. Reserving still doesn't hold a copy (ADR 14), so a copy can be lent at the desk while a reservation waits for it.

**Returning**

- Books come back one at a time (`ReturnLoanItem`): the copy is free again, and the loan is returned once no book is out.
- Marking an on-loan copy lost (`MarkCopyLost`) closes its loan item with `lost_at`.

**Admin** (`/administration/loans`, `Admin\LoanController`)

- A list with member, status and date filters (`ListAdminLoans`), a "New loan" form whose member and book pickers search the server (`SearchMembers`, `SearchLendableBooks`, which only lists books with a free copy), and a loan page where staff mark books returned.
- The book copies card links an on-loan copy to its member and loan. A completed reservation links to its loan.
- **API** (ADR 2): `GET`/`POST /api/v1/admin/loans`, `GET /api/v1/admin/loans/{loan}` and `PUT /api/v1/admin/loans/{loan}/items/{item}/return` use the same Actions, request and `LoanPolicy`.

## Consequences

- The return date can't be changed once a loan is made, and members can't see their loans yet. Both are in [docs/tech-debt.md](../tech-debt.md).
- Local data: `BookSeeder` makes only free and lost copies; `LoanSeeder` lends them, from completed reservations and at the desk.

## Key code

- `app/Models/{Loan,LoanItem}.php`, `app/Enums/LoanStatus.php`
- `app/Actions/{LendBooks,ReturnLoanItem,ListAdminLoans,SearchMembers,SearchLendableBooks,ChangeReservationStatus,MarkCopyLost}.php`
- `app/Http/Requests/Admin/StoreLoanRequest.php`, `app/Policies/LoanPolicy.php`, `app/Http/Resources/AdminLoanResource.php`
- `app/Http/Controllers/Admin/{LoanController,LoanLookupController,ReturnedLoanItemController}.php` and their API versions
- `resources/js/pages/admin/loans/{index,create,show}.tsx`, `resources/js/components/admin/loan-status-pill.tsx`
