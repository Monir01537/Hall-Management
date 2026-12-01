<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Checks every trigger, view and routine in database/sql/ against real MySQL.
 * DatabaseTruncation (not RefreshDatabase) because sp_generate_monthly_bills
 * runs its own START TRANSACTION, which would commit a wrapping test transaction.
 */
class DatabaseRulesTest extends TestCase
{
    use DatabaseTruncation;

    private int $deptId;

    private int $hallId;

    private array $seats;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->deptId = DB::table('departments')->insertGetId(['code' => 'CSE', 'name' => 'Computer Science']);
        $this->hallId = DB::table('halls')->insertGetId(['name' => 'Shahid Hall', 'gender' => 'male', 'seat_rent' => 3100]);
        $roomId = DB::table('rooms')->insertGetId(['hall_id' => $this->hallId, 'room_no' => '101', 'floor' => 1, 'capacity' => 2]);
        $this->seats = [
            DB::table('seats')->insertGetId(['room_id' => $roomId, 'label' => 'A']),
            DB::table('seats')->insertGetId(['room_id' => $roomId, 'label' => 'B']),
        ];
    }

    // DatabaseTruncation only clears tables BEFORE each test; clear after too so
    // rows from these tests don't leak into later RefreshDatabase test classes
    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();
        parent::tearDown();
    }

    private function student(string $gender = 'male'): int
    {
        $n = ++$this->n;
        $userId = DB::table('users')->insertGetId([
            'name' => "Student $n", 'email' => "s$n@test.edu", 'password' => 'x', 'role' => 'student',
        ]);

        return DB::table('students')->insertGetId([
            'user_id' => $userId, 'department_id' => $this->deptId, 'student_no' => "2022-$n",
            'session' => '2022-23', 'gender' => $gender, 'phone' => '017', 'guardian_name' => 'G', 'guardian_phone' => '018',
        ]);
    }

    private function allocate(int $studentId, int $seatId, string $start = '2026-01-01'): int
    {
        return DB::table('allocations')->insertGetId(['student_id' => $studentId, 'seat_id' => $seatId, 'start_date' => $start]);
    }

    private function assertRejected(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail("Expected rejection: $message");
        } catch (QueryException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    private function seatStatus(int $seatId): string
    {
        return DB::table('seats')->where('id', $seatId)->value('status');
    }

    public function test_allocation_rules_and_seat_status_triggers(): void
    {
        $a = $this->student();
        $b = $this->student();

        $allocId = $this->allocate($a, $this->seats[0]);
        $this->assertSame('occupied', $this->seatStatus($this->seats[0]));                         // trg_alloc_ai

        $this->assertRejected('not vacant', fn () => $this->allocate($b, $this->seats[0]));         // trg_alloc_bi rule 1
        $this->assertRejected('gender', fn () => $this->allocate($this->student('female'), $this->seats[1])); // rule 2
        $this->assertRejected('uq_alloc_active_student', fn () => $this->allocate($a, $this->seats[1]));     // one active seat per student

        DB::table('allocations')->where('id', $allocId)->update(['end_date' => '2026-06-30']);
        $this->assertSame('vacant', $this->seatStatus($this->seats[0]));                           // trg_alloc_au

        $this->allocate($b, $this->seats[0]);                                                      // ended row no longer blocks
        $this->assertSame(1, DB::table('v_current_residents')->where('seat_id', $this->seats[0])->count());

        // one pending application per student; a decided one no longer blocks
        $apply = fn () => DB::table('seat_applications')->insertGetId(['student_id' => $a, 'hall_id' => $this->hallId]);
        $first = $apply();
        $this->assertRejected('uq_app_pending_student', $apply);
        DB::table('seat_applications')->where('id', $first)->update(['status' => 'rejected']);
        $apply();
    }

    public function test_meal_tokens_billing_payments_and_ledger(): void
    {
        $lastMonth = Carbon::now()->subMonthNoOverflow()->startOfMonth();
        $student = $this->student();
        $outsider = $this->student();
        $this->allocate($student, $this->seats[0], $lastMonth->toDateString());

        $newMeal = fn (string $type) => DB::table('meals')->insertGetId([
            'hall_id' => $this->hallId, 'meal_date' => now()->addDay()->toDateString(), 'meal_type' => $type,
            'menu' => 'Rice, fish', 'price' => 60, 'cutoff_at' => now()->addHours(12),
        ]);

        // open meal: booking works and the trigger fills a 12-char code
        $open = $newMeal('lunch');
        $tokenId = DB::table('meal_tokens')->insertGetId(['student_id' => $student, 'meal_id' => $open]);
        $this->assertSame(12, strlen(DB::table('meal_tokens')->where('id', $tokenId)->value('token_code')));
        $this->assertRejected('only book meals in the hall', fn () => DB::table('meal_tokens')->insert(['student_id' => $outsider, 'meal_id' => $open]));

        // last month's meals: cutoff passed, so only the seeder path (@seeding) can insert
        $past = [];
        foreach (['breakfast' => 40, 'lunch' => 70, 'dinner' => 70] as $type => $price) {
            $past[] = DB::table('meals')->insertGetId([
                'hall_id' => $this->hallId, 'meal_date' => $lastMonth->toDateString(), 'meal_type' => $type,
                'menu' => 'Menu', 'price' => $price, 'cutoff_at' => $lastMonth->copy()->subHour(),
            ]);
        }
        $this->assertRejected('cutoff', fn () => DB::table('meal_tokens')->insert(['student_id' => $student, 'meal_id' => $past[0]]));
        DB::statement('SET @seeding = 1');
        foreach ($past as $mealId) {
            DB::table('meal_tokens')->insert(['student_id' => $student, 'meal_id' => $mealId]);
        }
        DB::statement('SET @seeding = NULL');

        // billing procedure: full month rent + 40 + 70 + 70 meals; ledger debit via trg_bill_ai
        $bill = fn () => DB::statement('CALL sp_generate_monthly_bills(?, ?, @created)', [$this->hallId, $lastMonth->toDateString()]);
        $bill();
        $this->assertSame(1, (int) DB::selectOne('SELECT @created AS n')->n);
        $billRow = DB::table('monthly_bills')->where('student_id', $student)->first();
        $this->assertEquals(3100 + 180, $billRow->total);
        $this->assertEquals($billRow->total, DB::table('ledger_entries')->where('ref_type', 'bill')->value('debit'));

        $bill();
        $this->assertSame(0, (int) DB::selectOne('SELECT @created AS n')->n);                       // idempotent
        $this->assertRejected('already ended', fn () => DB::statement('CALL sp_generate_monthly_bills(NULL, CURDATE(), @c)'));
        $this->assertSame('unpaid', DB::table('v_bill_status')->where('id', $billRow->id)->value('status'));

        // due 3280 > 3000: trg_token_bi blocks booking
        $this->assertRejected('dues exceed', fn () => DB::table('meal_tokens')->insert(['student_id' => $student, 'meal_id' => $newMeal('dinner')]));

        // partial payment: credit entry, running balance, 'partial'
        DB::table('payments')->insert(['student_id' => $student, 'amount' => 1000, 'method' => 'bkash', 'trx_ref' => 'TRX1', 'paid_at' => now()]);
        $this->assertEquals(2280, DB::selectOne('SELECT fn_student_balance(?) AS b', [$student])->b);
        $this->assertEquals(2280, DB::table('v_student_ledger')->where('student_id', $student)->orderByDesc('entry_date')->value('balance'));
        $this->assertSame('partial', DB::table('v_bill_status')->where('id', $billRow->id)->value('status'));
        $this->assertRejected('uq_payments_trx', fn () => DB::table('payments')->insert(['student_id' => $student, 'amount' => 5, 'method' => 'bkash', 'trx_ref' => 'TRX1', 'paid_at' => now()]));

        DB::table('payments')->insert(['student_id' => $student, 'amount' => 2280, 'method' => 'cash', 'paid_at' => now()]);
        $this->assertSame('paid', DB::table('v_bill_status')->where('id', $billRow->id)->value('status'));
        $this->assertEquals(0, DB::table('v_student_dues')->where('student_id', $student)->value('due'));
    }

    public function test_guest_limit_and_occupancy_view(): void
    {
        $student = $this->student();
        $guest = fn () => DB::table('guest_entries')->insert([
            'student_id' => $student, 'guest_name' => 'Guest', 'relation' => 'father', 'phone' => '019', 'check_in' => now(),
        ]);
        $guest();
        $guest();
        $this->assertRejected('at most 2 guests', $guest);                                          // trg_guest_bi

        DB::table('guest_entries')->where('student_id', $student)->limit(1)->update(['check_out' => now()->addHour()]);
        $guest();                                                                                   // a slot freed up

        $this->allocate($student, $this->seats[0]);
        $occ = DB::table('v_hall_occupancy')->where('hall_id', $this->hallId)->first();
        $this->assertEquals([2, 1, 1, 50.0], [$occ->total_seats, $occ->occupied, $occ->vacant, (float) $occ->occupancy_pct]);
    }
}
