<?php

namespace Tests\Feature;

use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_can_open_its_own_dashboard(): void
    {
        $student = User::factory()->create();
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($student)->get(route('student.dashboard'))->assertOk()->assertSee('Enrolled courses');
        $this->actingAs($instructor)->get(route('instructor.dashboard'))->assertOk()->assertSee('Submissions to grade');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Courses awaiting approval');
    }

    public function test_student_cannot_open_the_admin_or_instructor_dashboard(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($student)->get(route('instructor.dashboard'))->assertForbidden();
    }

    public function test_admin_cannot_open_the_student_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('student.dashboard'))
            ->assertForbidden();
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }
}
