<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Base data + demo logins (local test values only, password for all: password):
 *   admin@hall.test       hall office (admin)
 *   student@hall.test     resident in Shaheed Smriti Hall, pays on time — can book meals
 *   defaulter@hall.test   resident who never pays — meal booking blocked by trg_token_bi
 *   applicant@hall.test   no seat, pending application — the admin can approve it
 * DemoSeeder then adds halls, ~260 students and 4 months of history.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::transaction(function () {
            foreach ([
                'CSE' => 'Computer Science & Engineering',
                'EEE' => 'Electrical & Electronic Engineering',
                'CE' => 'Civil Engineering',
                'ME' => 'Mechanical Engineering',
                'BBA' => 'Business Administration',
                'ENG' => 'English',
                'ECO' => 'Economics',
                'PHR' => 'Pharmacy',
            ] as $code => $name) {
                Department::create(['code' => $code, 'name' => $name]);
            }

            User::factory()->create(['name' => 'Hall Office', 'email' => 'admin@hall.test', 'role' => 'admin']);

            User::factory()->create(['name' => 'Naimur Rahman', 'email' => 'student@hall.test', 'role' => 'student'])
                ->student()->create([
                    'department_id' => Department::where('code', 'CSE')->value('id'),
                    'student_no' => '2022-1-60-001',
                    'session' => '2022-23',
                    'gender' => 'male',
                    'phone' => '01700000001',
                    'guardian_name' => 'Abdur Rahman',
                    'guardian_phone' => '01800000001',
                ]);
        });

        // outside the transaction above: the billing procedure starts its own
        $this->call(DemoSeeder::class);
    }
}
