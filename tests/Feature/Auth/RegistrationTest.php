<?php

namespace Tests\Feature\Auth;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', $this->form());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@example.com')->first();
        $this->assertSame('student', $user->role);
        $this->assertSame('2022-1-60-099', $user->student->student_no);
    }

    public function test_registration_cannot_create_an_admin(): void
    {
        $this->post('/register', $this->form(['role' => 'admin']));

        $this->assertSame('student', User::where('email', 'test@example.com')->value('role'));
    }

    public function test_invalid_profile_saves_nothing(): void
    {
        $this->post('/register', $this->form(['session' => '2022']))->assertSessionHasErrors('session');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'student_no' => '2022-1-60-099',
            'department_id' => Department::create(['code' => 'CSE', 'name' => 'Computer Science'])->id,
            'session' => '2022-23',
            'gender' => 'male',
            'phone' => '01700000000',
            'guardian_name' => 'Guardian',
            'guardian_phone' => '01800000000',
        ];
    }
}
