<?php

namespace Tests\Feature;

use App\Models\Meal;
use App\Models\Payment;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\HallFixtures;
use Tests\TestCase;

/**
 * DatabaseTruncation, not RefreshDatabase: sp_generate_monthly_bills runs START TRANSACTION,
 * which would commit a wrapping test transaction.
 */
class BillingTest extends TestCase
{
    use DatabaseTruncation, HallFixtures;

    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();   // leave nothing for later test classes
        parent::tearDown();
    }

    public function test_generate_bills_pay_and_read_the_ledger(): void
    {
        $admin = $this->admin();
        $hall = $this->hallWithSeats(rent: 3100);
        $lastMonth = now()->subMonthNoOverflow()->startOfMonth();
        $student = $this->resident($hall, $lastMonth->toDateString());

        // one lunch last month, booked through the seeder path
        $meal = Meal::create(['hall_id' => $hall->id, 'meal_date' => $lastMonth, 'meal_type' => 'lunch', 'menu' => 'Rice', 'price' => 70, 'cutoff_at' => $lastMonth->copy()->subHour()]);
        DB::statement('SET @seeding = 1');
        DB::table('meal_tokens')->insert(['student_id' => $student->student->id, 'meal_id' => $meal->id]);
        DB::statement('SET @seeding = NULL');

        $generate = fn (string $month) => $this->actingAs($admin)->post(route('admin.billing.generate'), ['month' => $month]);

        $generate($lastMonth->format('Y-m'))->assertSessionHasNoErrors()->assertSessionHas('status', fn ($s) => str_starts_with($s, '1 bills'));
        $generate($lastMonth->format('Y-m'))->assertSessionHas('status', fn ($s) => str_starts_with($s, 'No new bills'));   // idempotent
        $generate(now()->format('Y-m'))->assertSessionHasErrors(['general' => 'Only a month that has already ended can be billed.']);

        $this->get(route('admin.billing.index', ['month' => $lastMonth->format('Y-m')]))->assertOk()->assertSee('3,170.00')->assertSee('unpaid');

        // partial payment via the form -> receipt, ledger credit, bill partial
        $this->post(route('admin.payments.store'), [
            'student_no' => $student->student->student_no, 'amount' => 1000, 'method' => 'bkash', 'trx_ref' => 'BK1', 'paid_at' => now()->format('Y-m-d H:i'),
        ])->assertRedirect(route('admin.payments.show', Payment::firstOrFail()));
        $this->get(route('admin.payments.show', Payment::firstOrFail()))->assertOk()->assertSee('1,000.00')->assertSee('2,170.00');

        $this->post(route('admin.payments.store'), ['student_no' => $student->student->student_no, 'amount' => 5, 'method' => 'bkash', 'paid_at' => now()->format('Y-m-d H:i')])
            ->assertSessionHasErrors('trx_ref');                                       // non-cash needs a reference
        $this->post(route('admin.payments.store'), ['student_no' => $student->student->student_no, 'amount' => 5, 'method' => 'bkash', 'trx_ref' => 'BK1', 'paid_at' => now()->format('Y-m-d H:i')])
            ->assertSessionHasErrors('general');                                       // same reference twice (UNIQUE)

        $this->actingAs($student)->get(route('student.account'))->assertOk()
            ->assertSee('partial')->assertSee('Payment (bkash BK1)')->assertSee('2,170.00');
        $this->actingAs($admin)->get(route('admin.students.show', $student->student))->assertOk()->assertSee('Seat history');
        $this->get(route('admin.students.index', ['filter' => 'dues']))->assertOk()->assertSee($student->name);
    }
}
