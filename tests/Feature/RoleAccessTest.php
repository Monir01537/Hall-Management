<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function student(): User
    {
        $user = User::factory()->create(['role' => 'student']);
        $user->student()->create([
            'department_id' => Department::create(['code' => 'CSE', 'name' => 'Computer Science'])->id,
            'student_no' => '2022-1', 'session' => '2022-23', 'gender' => 'male',
            'phone' => '017', 'guardian_name' => 'G', 'guardian_phone' => '018',
        ]);

        return $user;
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_each_role_lands_on_its_own_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->student())->get('/dashboard')->assertRedirect(route('student.dashboard'));
    }

    public function test_admin_dashboard_renders_for_admin_only(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('Hall office dashboard');
        $this->actingAs($this->student())->get('/admin')->assertForbidden();
    }

    public function test_student_dashboard_renders_for_student_only(): void
    {
        $this->actingAs($this->student())->get('/student')->assertOk()->assertSee('No seat yet')->assertSee('No dues');
        $this->actingAs($this->admin())->get('/student')->assertForbidden();
    }
}
