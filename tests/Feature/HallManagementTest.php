<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Hall;
use App\Models\Seat;
use App\Models\SeatApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HallManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        Department::create(['code' => 'CSE', 'name' => 'Computer Science']);
    }

    private function hall(string $gender = 'male', int $seats = 2): Hall
    {
        $hall = Hall::create(['name' => "Hall {$gender} ".++$this->n, 'gender' => $gender, 'seat_rent' => 3000]);
        $this->actingAs($this->admin)->post(route('admin.rooms.store', $hall), ['room_no' => '101', 'floor' => 1, 'capacity' => $seats]);

        return $hall;
    }

    private function student(string $gender = 'male'): User
    {
        $user = User::factory()->create(['role' => 'student']);
        $user->student()->create([
            'department_id' => Department::value('id'), 'student_no' => '2022-'.++$this->n, 'session' => '2022-23',
            'gender' => $gender, 'phone' => '017', 'guardian_name' => 'G', 'guardian_phone' => '018',
        ]);

        return $user;
    }

    private function seat(Hall $hall, string $label = 'A'): Seat
    {
        return Seat::whereHas('room', fn ($q) => $q->where('hall_id', $hall->id))->where('label', $label)->firstOrFail();
    }

    private function apply(User $student, Hall $hall)
    {
        return $this->actingAs($student)->post(route('student.application.store'), ['hall_id' => $hall->id, 'reason' => 'Far from home']);
    }

    private function approve(SeatApplication $application, Seat $seat)
    {
        return $this->actingAs($this->admin)->post(route('admin.applications.approve', $application), [
            'seat_id' => $seat->id, 'start_date' => now()->toDateString(),
        ]);
    }

    public function test_admin_creates_hall_and_room_gets_its_seats(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.halls.store'), ['name' => 'Shahid Hall', 'gender' => 'male', 'seat_rent' => 3100])
            ->assertSessionHasNoErrors();
        $hall = Hall::where('name', 'Shahid Hall')->firstOrFail();

        $this->post(route('admin.rooms.store', $hall), ['room_no' => '204', 'floor' => 2, 'capacity' => 3])->assertSessionHasNoErrors();
        $this->assertSame(['A', 'B', 'C'], Seat::orderBy('label')->pluck('label')->all());

        $this->post(route('admin.rooms.store', $hall), ['room_no' => '204', 'floor' => 2, 'capacity' => 1])->assertSessionHasErrors('room_no');
        $this->get(route('admin.halls.show', $hall))->assertOk()->assertSee('Room 204');
        $this->get(route('admin.halls.index'))->assertOk()->assertSee('Shahid Hall');
    }

    public function test_student_applies_and_admin_allocates_a_seat(): void
    {
        $hall = $this->hall();
        $student = $this->student();

        $this->apply($student, $hall)->assertSessionHasNoErrors();
        $this->apply($student, $hall)->assertSessionHasErrors('general');          // one pending application only

        $application = SeatApplication::firstOrFail();
        $this->actingAs($this->admin)->get(route('admin.applications.show', $application))->assertOk()->assertSee('Room 101');

        $this->approve($application, $this->seat($hall))->assertSessionHasNoErrors()->assertRedirect(route('admin.applications.index'));

        $this->assertSame('approved', $application->fresh()->status);
        $this->assertSame('occupied', $this->seat($hall)->status);                  // trg_alloc_ai
        $this->actingAs($student)->get(route('student.application.create'))->assertSee('You have a seat');
        $this->actingAs($student)->get(route('student.dashboard'))->assertSee('Seat A');
    }

    public function test_allocating_a_taken_seat_fails_and_rolls_back(): void
    {
        $hall = $this->hall();
        [$first, $second] = [$this->student(), $this->student()];
        $this->apply($first, $hall);
        $this->apply($second, $hall);
        [$a, $b] = SeatApplication::orderBy('id')->get()->all();

        $this->approve($a, $this->seat($hall));
        $this->approve($b, $this->seat($hall))->assertSessionHasErrors(['general' => 'This seat is not vacant.']);

        $this->assertSame('pending', $b->fresh()->status);                          // whole transaction rolled back
        $this->assertSame(1, DB::table('allocations')->count());
        $this->approve($a, $this->seat($hall, 'B'))->assertSessionHasErrors('general'); // already decided
    }

    public function test_student_cannot_apply_to_a_hall_of_the_other_gender(): void
    {
        $this->apply($this->student('female'), $this->hall('male'))->assertSessionHasErrors('hall_id');
        $this->assertSame(0, SeatApplication::count());
    }

    public function test_seat_maintenance_toggle_and_move_out(): void
    {
        $hall = $this->hall();
        $seat = $this->seat($hall);

        $this->actingAs($this->admin)->patch(route('admin.seats.update', $seat), ['status' => 'maintenance']);
        $this->assertSame('maintenance', $seat->fresh()->status);
        $this->patch(route('admin.seats.update', $seat), ['status' => 'vacant']);

        $student = $this->student();
        $this->apply($student, $hall);
        $this->approve(SeatApplication::firstOrFail(), $seat);

        $this->patch(route('admin.seats.update', $seat), ['status' => 'maintenance'])->assertSessionHasErrors('general');
        $this->assertSame('occupied', $seat->fresh()->status);

        $allocation = $student->student->activeAllocation;
        $this->patch(route('admin.allocations.end', $allocation), ['end_date' => now()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('vacant', $seat->fresh()->status);                        // trg_alloc_au
        $this->patch(route('admin.allocations.end', $allocation), ['end_date' => now()->toDateString()])->assertSessionHasErrors('general');
    }

    public function test_reject_needs_a_reason_and_is_shown_to_the_student(): void
    {
        $hall = $this->hall();
        $student = $this->student();
        $this->apply($student, $hall);
        $application = SeatApplication::firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.applications.reject', $application), [])->assertSessionHasErrors('remarks');
        $this->post(route('admin.applications.reject', $application), ['remarks' => 'No seats this term'])->assertSessionHasNoErrors();

        $this->assertSame('rejected', $application->fresh()->status);
        $this->actingAs($student)->get(route('student.application.create'))->assertSee('No seats this term')->assertSee('Apply for a seat');
    }
}
