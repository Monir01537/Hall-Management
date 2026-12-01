<?php

namespace Tests\Concerns;

use App\Models\Department;
use App\Models\Hall;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Small builders for feature tests: an admin, a hall with seats, students, residents. */
trait HallFixtures
{
    private int $seq = 0;

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    protected function hallWithSeats(string $gender = 'male', int $seats = 2, float $rent = 3100): Hall
    {
        $hall = Hall::create(['name' => 'Hall '.++$this->seq, 'gender' => $gender, 'seat_rent' => $rent]);
        $room = $hall->rooms()->create(['room_no' => '101', 'floor' => 1, 'capacity' => $seats]);
        foreach (range(0, $seats - 1) as $i) {
            $room->seats()->create(['label' => chr(65 + $i)]);
        }

        return $hall;
    }

    protected function student(string $gender = 'male'): User
    {
        $deptId = Department::value('id') ?? Department::create(['code' => 'CSE', 'name' => 'Computer Science'])->id;
        $user = User::factory()->create(['role' => 'student']);
        $user->student()->create([
            'department_id' => $deptId, 'student_no' => '2022-'.++$this->seq, 'session' => '2022-23',
            'gender' => $gender, 'phone' => '017', 'guardian_name' => 'G', 'guardian_phone' => '018',
        ]);

        return $user;
    }

    /** A student who holds the next vacant seat of $hall since $from. */
    protected function resident(Hall $hall, string $from = 'today'): User
    {
        $user = $this->student($hall->gender);
        $seat = Seat::whereHas('room', fn ($q) => $q->where('hall_id', $hall->id))->where('status', 'vacant')->firstOrFail();
        DB::table('allocations')->insert(['student_id' => $user->student->id, 'seat_id' => $seat->id, 'start_date' => now()->modify($from)->toDateString()]);

        return $user;
    }
}
