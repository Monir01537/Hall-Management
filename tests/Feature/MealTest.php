<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Hall;
use App\Models\Meal;
use App\Models\MealToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MealTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $resident;

    private Hall $hall;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        Department::create(['code' => 'CSE', 'name' => 'Computer Science']);
        $this->hall = Hall::create(['name' => 'Shahid Hall', 'gender' => 'male', 'seat_rent' => 3000]);
        $seat = $this->hall->rooms()->create(['room_no' => '101', 'floor' => 1, 'capacity' => 1])->seats()->create(['label' => 'A']);

        $this->resident = $this->student('2022-1');
        DB::table('allocations')->insert(['student_id' => $this->resident->student->id, 'seat_id' => $seat->id, 'start_date' => today()]);
    }

    private function student(string $no): User
    {
        $user = User::factory()->create(['role' => 'student']);
        $user->student()->create([
            'department_id' => Department::value('id'), 'student_no' => $no, 'session' => '2022-23',
            'gender' => 'male', 'phone' => '017', 'guardian_name' => 'G', 'guardian_phone' => '018',
        ]);

        return $user;
    }

    private function meal(string $cutoff = '+2 hours', string $date = 'today', string $type = 'lunch'): Meal
    {
        return Meal::create([
            'hall_id' => $this->hall->id, 'meal_date' => now()->modify($date)->toDateString(), 'meal_type' => $type,
            'menu' => 'Rice, fish', 'price' => 60, 'cutoff_at' => now()->modify($cutoff),
        ]);
    }

    private function book(User $student, Meal $meal)
    {
        return $this->actingAs($student)->post(route('student.meals.book', $meal));
    }

    public function test_admin_publishes_meals_for_a_day(): void
    {
        $date = today()->addDays(3)->toDateString();
        $publish = fn () => $this->actingAs($this->admin)->post(route('admin.meals.store'), [
            'hall_id' => $this->hall->id, 'meal_date' => $date,
            'meals' => ['breakfast' => ['menu' => 'Khichuri', 'price' => 40], 'lunch' => ['menu' => 'Rice, fish', 'price' => 70], 'dinner' => ['menu' => '', 'price' => '']],
        ]);

        $publish()->assertSessionHasNoErrors();
        $this->assertSame(2, Meal::count());                                            // empty dinner skipped
        $this->assertEquals(today()->addDays(2)->setTime(22, 0), Meal::first()->cutoff_at); // 22:00 the day before

        $publish()->assertSessionHasErrors(['general' => 'That meal is already published for this day.']);
        $this->assertSame(2, Meal::count());                                            // transaction: nothing added

        $this->get(route('admin.meals.index', ['hall' => $this->hall->id, 'from' => $date]))->assertOk()->assertSee('Khichuri');
    }

    public function test_student_books_and_cancels_a_token(): void
    {
        $meal = $this->meal();

        $this->book($this->resident, $meal)->assertSessionHasNoErrors();
        $token = MealToken::firstOrFail();
        $this->assertSame(12, strlen($token->token_code));                              // made by trg_token_bi
        $this->get(route('student.meals.index'))->assertSee($token->token_code);

        $this->book($this->resident, $meal)->assertSessionHasErrors(['general' => 'You already have a token for this meal.']);

        $this->delete(route('student.meals.cancel', $meal))->assertSessionHasNoErrors();
        $this->assertSame(0, MealToken::count());
    }

    public function test_cutoff_blocks_booking_and_cancelling(): void
    {
        $this->book($this->resident, $this->meal('-1 hour'))->assertSessionHasErrors(['general' => 'Booking closed: the cutoff time for this meal has passed.']);

        $meal = $this->meal('+1 hour', 'today', 'dinner');
        $this->book($this->resident, $meal);
        $meal->update(['cutoff_at' => now()->subMinute()]);

        $this->delete(route('student.meals.cancel', $meal))->assertSessionHasErrors('general');
        $this->assertSame(1, MealToken::count());
    }

    public function test_student_without_a_seat_cannot_book(): void
    {
        $outsider = $this->student('2022-2');
        $this->book($outsider, $this->meal())->assertSessionHasErrors(['general' => 'You can only book meals in the hall where you have a seat.']);
        $this->get(route('student.meals.index'))->assertSee('You need a seat to book meals');
    }

    public function test_dues_over_3000_block_booking(): void
    {
        // a bill inserts a ledger debit through trg_bill_ai -> balance 3500
        DB::table('monthly_bills')->insert([
            'student_id' => $this->resident->student->id, 'bill_month' => today()->subMonthNoOverflow()->startOfMonth(), 'seat_rent' => 3500,
        ]);

        $this->book($this->resident, $this->meal())->assertSessionHasErrors(['general' => 'Meal booking blocked: your dues exceed Tk 3000. Please pay first.']);
        $this->get(route('student.meals.index'))->assertSee('Booking is blocked above Tk 3000');
    }

    public function test_counter_serves_a_token_once_and_only_on_its_day(): void
    {
        $today = $this->meal();
        $tomorrow = $this->meal('+3 hours', '+1 day');
        $this->book($this->resident, $today);
        $this->book($this->resident, $tomorrow);
        [$t1, $t2] = MealToken::orderBy('id')->pluck('token_code')->all();

        $serve = fn (string $code) => $this->actingAs($this->admin)->post(route('admin.counter.serve'), ['token_code' => strtolower($code)]);

        $serve($t1)->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame('used', MealToken::where('token_code', $t1)->value('status'));
        $serve($t1)->assertSessionHasErrors('token_code');                              // never twice
        $serve($t2)->assertSessionHasErrors('token_code');                              // not today
        $serve('FFFFFFFFFFFF')->assertSessionHasErrors('token_code');
        $this->get(route('admin.counter.show'))->assertOk()->assertSee('Shahid Hall');
    }

    public function test_admin_can_remove_only_an_unbooked_meal(): void
    {
        $booked = $this->meal();
        $this->book($this->resident, $booked);
        $free = $this->meal('+2 hours', 'today', 'dinner');

        $this->actingAs($this->admin)->delete(route('admin.meals.destroy', $booked))
            ->assertSessionHasErrors(['general' => 'Students have already booked this meal, so it cannot be deleted.']);
        $this->delete(route('admin.meals.destroy', $free))->assertSessionHasNoErrors();
        $this->assertSame([$booked->id], Meal::pluck('id')->all());
    }
}
