<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Demo data for the viva: 3 halls (288 seats), ~260 students, 4 finished months of meals,
 * tokens, bills (made by the stored procedure) and payments, plus complaints and guests.
 * Deterministic (mt_srand), so every fresh seed looks the same.
 * Runs after DatabaseSeeder created the departments, the admin and the demo student,
 * and NOT inside a transaction: sp_generate_monthly_bills runs its own.
 */
class DemoSeeder extends Seeder
{
    private const MALE = ['Rahim', 'Karim', 'Tanvir', 'Sakib', 'Imran', 'Fahim', 'Rakib', 'Shuvo', 'Arif', 'Nayeem', 'Mahmud', 'Jubayer', 'Tahmid', 'Rifat', 'Hasan', 'Sajid', 'Anik', 'Mehedi', 'Rashed', 'Zahid', 'Nafis', 'Tamim', 'Shakil', 'Mamun', 'Riyad'];

    private const FEMALE = ['Nusrat', 'Farzana', 'Tasnim', 'Sumaiya', 'Jannat', 'Mim', 'Rumana', 'Sadia', 'Anika', 'Lamia', 'Tahmina', 'Nabila', 'Fariha', 'Sharmin', 'Mahiya', 'Raisa', 'Orin', 'Afsana'];

    private const SURNAMES = ['Hossain', 'Rahman', 'Islam', 'Ahmed', 'Chowdhury', 'Khan', 'Uddin', 'Sarkar', 'Mia', 'Talukder', 'Haque', 'Bhuiyan', 'Siddique', 'Alam', 'Kabir', 'Majumder'];

    private const DISTRICTS = ['Dhaka', 'Rajshahi', 'Khulna', 'Sylhet', 'Barishal', 'Rangpur', 'Mymensingh', 'Chattogram', 'Cumilla', 'Bogura'];

    private const MENUS = [
        'breakfast' => ['Khichuri, egg', 'Paratha, dal, egg', 'Bread, banana, tea', 'Ruti, mixed vegetable', 'Chira, doi, banana'],
        'lunch' => ['Rice, rui fish, dal', 'Rice, chicken curry, dal', 'Rice, egg curry, vegetables', 'Rice, beef curry, dal', 'Rice, pangas fish, shak'],
        'dinner' => ['Rice, chicken curry', 'Rice, dal, fish fry', 'Polao, chicken roast', 'Rice, mixed vegetable, egg', 'Khichuri, beef'],
    ];

    private const PRICES = ['breakfast' => [35, 45], 'lunch' => [65, 80], 'dinner' => [70, 90]];

    private Carbon $start;

    private int $historyDays;

    private int $adminId;

    public function run(): void
    {
        mt_srand(42);
        $this->start = now()->subMonthsNoOverflow(4)->startOfMonth();   // history begins 4 full months ago
        $this->historyDays = (int) $this->start->diffInDays(today());
        $this->adminId = User::where('role', 'admin')->value('id');

        $halls = $this->halls();
        [$male, $female] = $this->students();
        $this->allocations($halls, $male, $female);
        $this->applications($halls, $male, $female);
        $this->meals($halls);
        $this->tokens();
        $this->bills();
        $this->payments(demoId: $male[0], defaulterId: $male[1]);
        $this->complaints();
        $this->guests();
    }

    /** 3 halls x 4 floors x 6 rooms x 4 seats; 2 seats per hall under maintenance. */
    private function halls(): array
    {
        $halls = [];
        foreach ([
            ['Shaheed Smriti Hall', 'male', 3100, 'Dr. Kamal Hossain'],
            ['Bijoy Ekattor Hall', 'male', 3300, 'Dr. Mahbub Alam'],
            ['Begum Rokeya Hall', 'female', 3000, 'Dr. Nasrin Sultana'],
        ] as [$name, $gender, $rent, $provost]) {
            $hallId = DB::table('halls')->insertGetId(['name' => $name, 'gender' => $gender, 'seat_rent' => $rent, 'provost_name' => $provost]);
            foreach (range(1, 4) as $floor) {
                foreach (range(1, 6) as $n) {
                    $roomId = DB::table('rooms')->insertGetId(['hall_id' => $hallId, 'room_no' => (string) ($floor * 100 + $n), 'floor' => $floor, 'capacity' => 4]);
                    DB::table('seats')->insert(array_map(fn ($l) => ['room_id' => $roomId, 'label' => $l], ['A', 'B', 'C', 'D']));
                }
            }
            $seatIds = DB::table('seats')->join('rooms', 'rooms.id', '=', 'seats.room_id')
                ->where('rooms.hall_id', $hallId)->orderBy('seats.id')->pluck('seats.id')->all();
            // the last two seats of each hall are broken
            DB::table('seats')->whereIn('id', array_slice($seatIds, -2))->update(['status' => 'maintenance']);
            $halls[] = ['id' => $hallId, 'seats' => array_slice($seatIds, 0, -2)];
        }

        return $halls;
    }

    /**
     * 180 male (demo student first) and 80 female students. Returns [male ids, female ids].
     * male[1] = defaulter@hall.test, male[170] = applicant@hall.test.
     */
    private function students(): array
    {
        $password = Hash::make('password');
        $deptIds = DB::table('departments')->orderBy('id')->pluck('id')->all();
        $demo = DB::table('students')->join('users', 'users.id', '=', 'students.user_id')->where('users.email', 'student@hall.test')->value('students.id');

        $make = function (string $gender, int $count) use ($password, $deptIds): array {
            $names = $gender === 'male' ? self::MALE : self::FEMALE;
            $special = $gender === 'male' ? [0 => 'defaulter@hall.test', 169 => 'applicant@hall.test'] : [];
            $ids = [];
            foreach (range(0, $count - 1) as $i) {
                $first = $names[mt_rand(0, count($names) - 1)];
                $last = self::SURNAMES[mt_rand(0, count(self::SURNAMES) - 1)];
                $year = mt_rand(2020, 2024);
                $seq = ($gender === 'male' ? 100 : 500) + $i;
                $userId = DB::table('users')->insertGetId([
                    'name' => "$first $last", 'role' => 'student', 'password' => $password,
                    'email' => $special[$i] ?? strtolower("$first.$last.$seq@student.test"),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $ids[] = DB::table('students')->insertGetId([
                    'user_id' => $userId, 'department_id' => $deptIds[$i % count($deptIds)],
                    'student_no' => sprintf('%d-%d-%02d-%03d', $year, mt_rand(1, 3), 50 + $i % count($deptIds), $seq),
                    'session' => $year.'-'.substr((string) ($year + 1), 2), 'gender' => $gender,
                    'phone' => '017'.mt_rand(10000000, 99999999), 'guardian_name' => self::MALE[mt_rand(0, count(self::MALE) - 1)].' '.$last,
                    'guardian_phone' => '018'.mt_rand(10000000, 99999999), 'address' => self::DISTRICTS[mt_rand(0, count(self::DISTRICTS) - 1)],
                ]);
            }

            return $ids;
        };

        return [array_merge([$demo], $make('male', 179)), $make('female', 80)];
    }

    /**
     * Residents fill the halls; 15 students moved out during the term (history rows on seats
     * that stayed empty afterwards, so no two stays overlap on one seat).
     */
    private function allocations(array $halls, array $male, array $female): void
    {
        $rows = [];
        foreach ([[$halls[0], array_slice($male, 0, 80)], [$halls[1], array_slice($male, 80, 80)], [$halls[2], array_slice($female, 0, 68)]] as [$hall, $residents]) {
            foreach ($residents as $i => $studentId) {
                // 70% here since the start of the term, the rest moved in later
                $from = $i % 10 < 7 ? $this->start->copy() : $this->start->copy()->addDays(min(($i * 7) % 100, $this->historyDays - 5));
                $rows[] = ['student_id' => $studentId, 'seat_id' => $hall['seats'][$i], 'start_date' => $from->toDateString(), 'end_date' => null];
            }
        }

        // moved out: male[160..169] in the two male halls, female[68..72] in the female hall
        foreach ([[$halls[0], array_slice($male, 160, 5), 80], [$halls[1], array_slice($male, 165, 5), 80], [$halls[2], array_slice($female, 68, 5), 68]] as [$hall, $students, $firstFree]) {
            foreach ($students as $k => $studentId) {
                $rows[] = ['student_id' => $studentId, 'seat_id' => $hall['seats'][$firstFree + $k],
                    'start_date' => $this->start->toDateString(), 'end_date' => $this->start->copy()->addDays(40 + $k * 9)->toDateString()];
            }
        }

        // triggers run per row: trg_alloc_bi checks vacancy + gender, trg_alloc_ai marks seats occupied
        DB::table('allocations')->insert($rows);
    }

    /** Pending (incl. applicant@hall.test) and rejected applications from students without a seat. */
    private function applications(array $halls, array $male, array $female): void
    {
        $rows = [];
        foreach ([[array_slice($male, 170, 6), $halls[0]['id']], [array_slice($female, 73, 6), $halls[2]['id']]] as [$students, $hallId]) {
            foreach ($students as $k => $id) {
                $rows[] = ['student_id' => $id, 'hall_id' => $hallId, 'reason' => 'My family lives in '.self::DISTRICTS[$k].', too far to travel every day.',
                    'status' => 'pending', 'reviewed_by' => null, 'remarks' => null, 'reviewed_at' => null, 'created_at' => now()->subDays(6 - $k)];
            }
        }
        foreach ([...array_slice($male, 176, 3), $female[79]] as $k => $id) {
            $rows[] = ['student_id' => $id, 'hall_id' => $k < 3 ? $halls[1]['id'] : $halls[2]['id'], 'reason' => 'I want a seat near the library.',
                'status' => 'rejected', 'reviewed_by' => $this->adminId, 'remarks' => 'Your home is inside the city; seats go to students from outside first.',
                'reviewed_at' => now()->subDays(20), 'created_at' => now()->subDays(25)];
        }
        DB::table('seat_applications')->insert($rows);
    }

    /** Three meals a day in every hall, from the history start to a week ahead. Cutoff 22:00 the day before. */
    private function meals(array $halls): void
    {
        $rows = [];
        for ($day = $this->start->copy(); $day->lte(today()->addDays(6)); $day->addDay()) {
            foreach ($halls as $hall) {
                foreach (self::MENUS as $type => $menus) {
                    $rows[] = ['hall_id' => $hall['id'], 'meal_date' => $day->toDateString(), 'meal_type' => $type,
                        'menu' => $menus[($day->dayOfYear + $hall['id']) % count($menus)],
                        'price' => mt_rand(...self::PRICES[$type]), 'cutoff_at' => $day->copy()->subDay()->setTime(22, 0)];
                }
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('meals')->insert($chunk);
        }
    }

    /** ~70% of meals booked by each resident of that hall; ~90% of past bookings collected. */
    private function tokens(): void
    {
        DB::statement('SET @seeding = 1');   // trg_token_bi: skip cutoff/hall/dues rules for historical rows
        DB::statement(<<<'SQL'
            -- Demo tokens: every resident books about 70% of their hall's meals while living there.
            -- (student_id, meal_id) arithmetic instead of RAND() keeps the data the same on every seed
            -- and lets the status and used_at columns agree with each other.
            INSERT INTO meal_tokens (student_id, meal_id, status, used_at, created_at)
            SELECT a.student_id,
                   m.id,
                   IF(m.meal_date < CURDATE() AND (a.student_id * 7 + m.id) % 10 < 9, 'used', 'booked'),
                   IF(m.meal_date < CURDATE() AND (a.student_id * 7 + m.id) % 10 < 9,
                      TIMESTAMP(m.meal_date, ELT(FIELD(m.meal_type, 'breakfast', 'lunch', 'dinner'), '08:15:00', '13:20:00', '20:30:00')),
                      NULL),
                   m.cutoff_at - INTERVAL 2 HOUR
              FROM allocations a
              JOIN seats s ON s.id = a.seat_id
              JOIN rooms r ON r.id = s.room_id
              JOIN meals m ON m.hall_id = r.hall_id                                   -- meals of the student's hall
                          AND m.meal_date BETWEEN a.start_date AND COALESCE(a.end_date, '9999-12-31')
             WHERE (a.student_id * 13 + m.id * 7) % 100 < 70                         -- about 70% of those meals
            SQL);
        DB::statement('SET @seeding = NULL');
    }

    /** Every finished month is billed by the stored procedure, exactly as the Billing page does. */
    private function bills(): void
    {
        for ($month = $this->start->copy(); $month->lt(today()->startOfMonth()); $month->addMonth()) {
            DB::statement('CALL sp_generate_monthly_bills(NULL, ?, @created)', [$month->toDateString()]);
        }
    }

    /** Payment habits per student: most pay every bill, a few are late or pay half, one never pays. */
    private function payments(int $demoId, int $defaulterId): void
    {
        DB::statement(<<<'SQL'
            -- Demo payments, at most one per bill. Habit by student_id % 20:
            --   0..16  (85%) pay every bill in full, a few days after the month ends;
            --   17, 18 (10%) pay in full but have not paid the latest bill yet;
            --   19     ( 5%) always pay only half.
            -- defaulter@hall.test never pays; student@hall.test always pays in full.
            -- trg_payment_ai writes each ledger credit.
            INSERT INTO payments (student_id, amount, method, trx_ref, paid_at, received_by)
            SELECT b.student_id,
                   IF(b.student_id % 20 = 19 AND b.student_id <> ?, ROUND(b.total / 2, 0), b.total),
                   ELT(1 + b.id % 4, 'cash', 'bkash', 'nagad', 'bank'),
                   IF(b.id % 4 = 0, NULL, CONCAT('TX', LPAD(b.id, 8, '0'))),                -- cash has no reference
                   LEAST(NOW() - INTERVAL 1 HOUR,                                          -- never in the future
                         TIMESTAMP(LAST_DAY(b.bill_month) + INTERVAL (3 + b.id % 12) DAY, '11:30:00')),
                   ?
              FROM monthly_bills b
             WHERE b.student_id = ?
                OR (b.student_id <> ?
                    AND NOT (b.student_id % 20 IN (17, 18)                                  -- late payers skip
                             AND b.bill_month = (SELECT MAX(bill_month) FROM monthly_bills)))  -- the latest month
            SQL, [$demoId, $this->adminId, $demoId, $defaulterId]);
    }

    /** 70 complaints over the term: most resolved, some open or in progress. */
    private function complaints(): void
    {
        $texts = [
            'electricity' => ['The fan in our room stopped working.', 'Light in the corridor is broken.', 'Socket near the table sparks.'],
            'water' => ['No water in the 3rd floor bathroom since morning.', 'Tap is leaking all night.'],
            'internet' => ['Wi-Fi is very slow in the evening.', 'Router on our floor is off.'],
            'furniture' => ['Bed frame is broken.', 'Reading table drawer is stuck.'],
            'cleanliness' => ['Dustbin not emptied for two days.', 'Bathroom needs cleaning.'],
            'other' => ['Stray dogs near the gate at night.', 'Noise from construction early in the morning.'],
        ];
        $residents = DB::table('allocations')->whereNull('end_date')->pluck('student_id')->all();
        $rows = [];
        foreach (range(1, 70) as $i) {
            $category = array_keys($texts)[mt_rand(0, 5)];
            $created = $this->start->copy()->addDays(mt_rand(0, $this->historyDays))->setTime(mt_rand(8, 22), mt_rand(0, 59))->min(now()->subHour());
            $roll = mt_rand(1, 100);
            $status = $roll <= 65 || $created->lt(now()->subDays(20)) ? 'resolved' : ($roll <= 80 ? 'in_progress' : 'open');
            $resolved = $status === 'resolved' ? $created->copy()->addHours(mt_rand(2, 96))->min(now()) : null;
            $rows[] = ['student_id' => $residents[mt_rand(0, count($residents) - 1)], 'category' => $category,
                'details' => $texts[$category][mt_rand(0, count($texts[$category]) - 1)],
                'priority' => ['low', 'medium', 'medium', 'high'][mt_rand(0, 3)], 'status' => $status,
                'admin_note' => $status === 'resolved' ? 'Fixed by the hall maintenance team.' : null,
                'resolved_at' => $resolved, 'created_at' => $created, 'updated_at' => $resolved ?? $created];
        }
        DB::table('complaints')->insert($rows);
    }

    /** 60 finished visits plus 4 guests inside right now. */
    private function guests(): void
    {
        $residents = DB::table('allocations')->whereNull('end_date')->pluck('student_id')->all();
        $relations = ['Father', 'Mother', 'Brother', 'Sister', 'Cousin', 'Friend', 'Uncle'];
        $rows = [];
        foreach (range(1, 64) as $i) {
            $inside = $i > 60;
            $in = $inside ? now()->subHours(mt_rand(1, 3)) : now()->subDays(mt_rand(1, $this->historyDays))->setTime(mt_rand(9, 18), mt_rand(0, 59));
            $rows[] = ['student_id' => $residents[($i * 37) % count($residents)],
                'guest_name' => self::MALE[mt_rand(0, count(self::MALE) - 1)].' '.self::SURNAMES[mt_rand(0, count(self::SURNAMES) - 1)],
                'relation' => $relations[mt_rand(0, count($relations) - 1)], 'phone' => '019'.mt_rand(10000000, 99999999), 'nid' => null,
                'check_in' => $in, 'check_out' => $inside ? null : $in->copy()->addHours(mt_rand(1, 5))];
        }
        DB::table('guest_entries')->insert($rows);
    }
}
