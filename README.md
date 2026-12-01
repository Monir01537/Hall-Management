# Residential Hall Management System

DBMS course project. Laravel 13, Blade + Tailwind, MySQL 8+ (developed on Laragon, MySQL 9.6).

It replaces a university hall's paper registers: seat allocation, meal tokens, monthly bills and payments, complaints and the guest register. The business rules live **in the database** (constraints, triggers, views, a stored procedure and a function), so they hold no matter which program writes the data.

## Run it

Laragon must be running (MySQL on `127.0.0.1:3306`, user `root`, no password).

```powershell
cd "D:\Naimur rahman\hall-management"
```

```powershell
php artisan migrate:fresh --seed
```

```powershell
php artisan serve
```

Open http://localhost:8000. The seed takes about a minute: it builds 3 halls, about 260 students and 4 months of history.

If the database does not exist yet, create `hall_management` (and `hall_management_test` for the tests) in HeidiSQL first.

## Demo logins

All passwords are `password`.

| Email | Who | Use it to show |
|---|---|---|
| `admin@hall.test` | Hall office | Everything on the admin side |
| `student@hall.test` | Resident, always pays | Booking meals, the ledger with a running balance |
| `defaulter@hall.test` | Resident who never pays | Meal booking **blocked** by the dues trigger |
| `applicant@hall.test` | No seat, pending application | Admin approves → seat allocated in one transaction |

## Where the DBMS work is

All SQL is in [`database/sql/`](database/sql), commented line by line, and loaded by one migration ([`create_hall_schema`](database/migrations/2026_12_01_000000_create_hall_schema.php)). The files also run as-is in HeidiSQL.

| File | Contents |
|---|---|
| `01_tables.sql` | 14 tables in 3NF: PK, FK (RESTRICT / CASCADE / SET NULL), UNIQUE, CHECK, ENUM, generated columns, indexes |
| `02_routines.sql` | `fn_student_balance()` function; `sp_generate_monthly_bills()` procedure (transaction + rollback handler) |
| `03_triggers.sql` | 7 triggers: seat vacancy + gender, seat status sync, ledger debit/credit, meal booking rules, guest limit |
| `04_views.sql` | 6 views, including running balance (window function) and bill paid status (FIFO) |
| `99_drop_all.sql` | Rollback in dependency order |

Concept → where to see it in the app:

| Concept | In the app |
|---|---|
| Transaction + row lock (`SELECT … FOR UPDATE`) | Admin → Applications → Approve. Also `php artisan demo:race` (below) |
| Trigger with `SIGNAL` | Book a meal as `defaulter@hall.test`; check in a 3rd guest for one student |
| Trigger keeping data in sync | Allocate / move out → seat status changes; bill / payment → ledger entry |
| Stored procedure | Admin → Billing → Generate bills |
| Stored function | Every balance on screen (`fn_student_balance`) |
| Views + window functions | Student → My account (running balance), Billing (paid / partial / unpaid) |
| Generated column + UNIQUE trick (partial unique index) | One active seat per student, one pending application per student |
| Recursive CTE, `RANK()`, `WITH ROLLUP` + `GROUPING()`, window over aggregate | Admin → Reports (each report has **Show SQL**) |
| Conditional `UPDATE` / `DELETE` as atomic checks | Serving a meal token once; cancelling before the cutoff |

## Viva demo script (about 10 minutes)

1. **Schema.** Open `database/sql/01_tables.sql` and show the `allocations` table: the generated columns `active_seat_id` / `active_student_id` with UNIQUE give "one active seat per student" without a partial index.
2. **Race condition.** Run the command below. Two MySQL sessions try to give the same seat to two students. B waits on A's row lock, then the trigger rejects it.

   ```powershell
   php artisan demo:race
   ```

3. **Allocation.** Log in as `admin@hall.test` → Applications → review `applicant@hall.test`'s application → approve with a seat. Then open Halls → the hall: the seat is now *occupied* (set by `trg_alloc_ai`).
4. **Meal rules.** Log in as `student@hall.test` → Meals → Book a meal → a token code appears (made by the trigger). Log in as `defaulter@hall.test` → Meals → Book → *"Meal booking blocked: your dues exceed Tk 3000."* That message comes from `trg_token_bi`.
5. **Counter.** As admin → Meals → Dining counter → type the student's token code → served. Type it again → *Already served* (conditional UPDATE).
6. **Billing.** Admin → Billing → generate last month again → *"No new bills"*: the procedure is idempotent. Show a bill list with paid / partial / unpaid.
7. **Payment and ledger.** Admin → Billing → Record a payment for the defaulter → print the receipt → Students → the defaulter → the ledger shows the credit and the new running balance.
8. **Reports.** Admin → Reports → open *Show SQL* on the occupancy report (ROLLUP) and the collection report (recursive CTE).

## Tests

The tests run against a real MySQL database (`hall_management_test`), because triggers and procedures do not exist in SQLite.

```powershell
php artisan test
```

`tests/Feature/DatabaseRulesTest.php` checks every trigger, view and the procedure directly in SQL. The other test files drive the same rules through the web pages.

## Notes and known limits

- App and MySQL clocks are both Bangladesh time (`Asia/Dhaka`, `+06:00`), because the booking cutoff is checked with MySQL's `NOW()`.
- Meal booking always closes at 22:00 the day before.
- Rooms cannot be edited or deleted after creation, and halls cannot be deleted. Their history depends on them.
- A student who moves to another hall mid-month is billed for both halls only when billing runs for *All halls*.
- Payments are recorded by the hall office; there is no online payment gateway.
