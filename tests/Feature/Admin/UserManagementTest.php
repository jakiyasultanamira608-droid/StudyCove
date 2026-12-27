<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\Payment;
use App\Models\User;
use App\Services\UserAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['full_name' => 'Site Admin']);
    }

    public function test_admin_sees_every_user_with_role_counts(): void
    {
        User::factory()->create(['full_name' => 'Efat Jahan']);
        User::factory()->instructor()->has(InstructorProfile::factory())->create(['full_name' => 'Rafiq Teacher']);

        $this->actingAs($this->admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Efat Jahan')
            ->assertSee('Rafiq Teacher')
            ->assertSee('Site Admin');
    }

    public function test_admin_can_search_by_name_email_or_phone(): void
    {
        User::factory()->create(['full_name' => 'Efat Jahan', 'email' => 'efat@example.com']);
        User::factory()->create(['full_name' => 'Nusrat Islam', 'phone' => '01711000000']);

        $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => 'efat@']))
            ->assertSee('Efat Jahan')->assertDontSee('Nusrat Islam');

        $this->actingAs($this->admin)->get(route('admin.users.index', ['q' => '017110']))
            ->assertSee('Nusrat Islam')->assertDontSee('Efat Jahan');
    }

    public function test_admin_can_filter_by_role_and_status(): void
    {
        User::factory()->create(['full_name' => 'Active Student']);
        User::factory()->inactive()->create(['full_name' => 'Blocked Student']);
        User::factory()->instructor()->has(InstructorProfile::factory())->create(['full_name' => 'Rafiq Teacher']);

        $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'instructor']))
            ->assertSee('Rafiq Teacher')->assertDontSee('Active Student');

        $this->actingAs($this->admin)->get(route('admin.users.index', ['role' => 'student', 'status' => 'inactive']))
            ->assertSee('Blocked Student')->assertDontSee('Active Student');
    }

    public function test_student_details_show_enrolments_and_payments(): void
    {
        $student = User::factory()->create(['full_name' => 'Efat Jahan']);
        $course = Course::factory()->approved()->create(['title' => 'Basic PHP', 'price' => 500]);
        Enrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
        Payment::factory()->successful()->create(['user_id' => $student->id, 'course_id' => $course->id, 'amount' => 500]);

        $this->actingAs($this->admin)
            ->get(route('admin.users.show', $student))
            ->assertOk()
            ->assertSee('Efat Jahan')
            ->assertSee('Basic PHP')
            ->assertSee(Payment::formatTaka(500))
            ->assertSee('Deactivate account');
    }

    public function test_instructor_details_show_their_courses(): void
    {
        $course = Course::factory()->approved()->create(['title' => 'Laravel Basics']);

        $this->actingAs($this->admin)
            ->get(route('admin.users.show', $course->instructor))
            ->assertOk()
            ->assertSee('Laravel Basics');
    }

    public function test_deactivating_signs_the_user_out_and_blocks_login(): void
    {
        $student = User::factory()->create(['remember_token' => 'remember-me']);
        DB::table('sessions')->insert([
            'id' => 'student-session',
            'user_id' => $student->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        config(['session.driver' => 'database']);

        $this->actingAs($this->admin)
            ->post(route('admin.users.deactivate', $student))
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHas('success');

        $this->assertFalse($student->fresh()->is_active);
        $this->assertNull($student->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $student->id]);

        $this->actingAs($student->fresh())->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.users.show', $this->admin))
            ->assertSee('This is your own account.')
            ->assertDontSee('Deactivate account');

        $this->actingAs($this->admin)
            ->post(route('admin.users.deactivate', $this->admin))
            ->assertSessionHasErrors(['account' => 'You cannot deactivate your own account.']);

        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_admin_can_deactivate_another_admin_while_one_stays_active(): void
    {
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.users.deactivate', $otherAdmin))
            ->assertSessionDoesntHaveErrors();

        $this->assertFalse($otherAdmin->fresh()->is_active);
    }

    public function test_the_last_active_admin_cannot_be_deactivated(): void
    {
        $lastAdmin = User::factory()->admin()->create();
        $this->admin->update(['is_active' => false]);

        try {
            app(UserAccountService::class)->deactivate($this->admin, $lastAdmin);
            $this->fail('The last active admin was deactivated.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'This is the last active administrator account, so it cannot be deactivated.',
                $exception->errors()['account'][0],
            );
        }

        $this->assertTrue($lastAdmin->fresh()->is_active);
        $this->actingAs($lastAdmin)
            ->get(route('admin.users.show', $lastAdmin))
            ->assertDontSee('Deactivate account');
    }

    public function test_admin_can_activate_an_account_again(): void
    {
        $student = User::factory()->inactive()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.users.activate', $student))
            ->assertRedirect(route('admin.users.show', $student));

        $this->assertTrue($student->fresh()->is_active);
    }

    public function test_non_admins_cannot_manage_users(): void
    {
        $student = User::factory()->create();
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();

        foreach ([$student, $instructor] as $user) {
            $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.users.show', $this->admin))->assertForbidden();
            $this->actingAs($user)->post(route('admin.users.deactivate', $this->admin))->assertForbidden();
        }

        $this->assertTrue($this->admin->fresh()->is_active);
    }
}
