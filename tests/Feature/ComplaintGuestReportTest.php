<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\GuestEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\HallFixtures;
use Tests\TestCase;

class ComplaintGuestReportTest extends TestCase
{
    use HallFixtures, RefreshDatabase;

    public function test_complaint_lifecycle_keeps_resolved_at_consistent(): void
    {
        $student = $this->student();
        $this->actingAs($student)->post(route('student.complaints.store'), ['category' => 'water', 'details' => 'No water on floor 2'])->assertSessionHasNoErrors();
        $complaint = Complaint::firstOrFail();

        $update = fn (string $status) => $this->actingAs($this->admin())->patch(route('admin.complaints.update', $complaint), [
            'status' => $status, 'priority' => 'high', 'admin_note' => 'Plumber called',
        ]);

        $update('resolved')->assertSessionHasNoErrors();
        $this->assertNotNull($complaint->fresh()->resolved_at);
        $update('open');
        $this->assertNull($complaint->fresh()->resolved_at);                       // reopened: CHECK holds

        $this->get(route('admin.complaints.index', ['status' => 'all']))->assertOk()->assertSee('No water on floor 2');
        $this->actingAs($student)->get(route('student.complaints.index'))->assertSee('Plumber called');
    }

    public function test_guest_register_limit_and_checkout(): void
    {
        $admin = $this->admin();
        $host = $this->resident($this->hallWithSeats());
        $checkIn = fn (string $name) => $this->actingAs($admin)->post(route('admin.guests.store'), [
            'student_no' => $host->student->student_no, 'guest_name' => $name, 'relation' => 'Father', 'phone' => '019',
        ]);

        $checkIn('Guest 1')->assertSessionHasNoErrors();
        $checkIn('Guest 2')->assertSessionHasNoErrors();
        $checkIn('Guest 3')->assertSessionHasErrors(['general' => 'A student may host at most 2 guests at a time.']);   // trg_guest_bi

        $first = GuestEntry::firstOrFail();
        $this->patch(route('admin.guests.checkout', $first))->assertSessionHasNoErrors();
        $this->patch(route('admin.guests.checkout', $first))->assertSessionHasErrors('general');                       // only once
        $checkIn('Guest 3')->assertSessionHasNoErrors();

        $this->post(route('admin.guests.store'), ['student_no' => $this->student()->student->student_no, 'guest_name' => 'X', 'relation' => 'Friend', 'phone' => '1'])
            ->assertSessionHasErrors('student_no');                                                                      // host must be a resident
        $this->get(route('admin.guests.index'))->assertOk()->assertSee('Guest 3');
        $this->actingAs($host)->get(route('student.guests'))->assertOk()->assertSee('Inside now');
    }

    public function test_all_six_reports_run(): void
    {
        $this->resident($this->hallWithSeats());

        $this->actingAs($this->admin())->get(route('admin.reports'))->assertOk()
            ->assertSee('Billed vs collected')->assertSee('Top 10 defaulters')->assertSee('Occupancy by hall and floor')
            ->assertSee('Meal tokens')->assertSee('Complaints by category')->assertSee('Residents by department')
            ->assertSee('All halls')                                                   // WITH ROLLUP grand total
            ->assertSee('WITH RECURSIVE', false);                                      // Show SQL
    }
}
