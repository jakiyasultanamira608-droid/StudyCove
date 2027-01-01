<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorAccessRequest;
use App\Models\InstructorProfile;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Submission;
use App\Models\User;
use App\UserRole;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();
        config(['app.seed_demo_password' => 'demo-password']);
        User::factory()->admin()->create();
    }

    public function test_it_loads_the_demo_data_described_in_the_roadmap(): void
    {
        $this->seed(DemoDataSeeder::class);

        $demoUsers = User::where('email', 'like', '%@'.DemoDataSeeder::EMAIL_DOMAIN);
        $this->assertSame(3, (clone $demoUsers)->where('role', UserRole::Student)->count());
        $this->assertSame(3, InstructorProfile::where('status', InstructorProfile::STATUS_APPROVED)->count());
        $this->assertSame(5, Category::count());
        $this->assertSame(10, Course::count());
        $this->assertSame(8, Course::approved()->count());
        $this->assertSame(1, Course::where('status', Course::STATUS_PENDING)->count());
        $this->assertNotNull(Course::where('status', Course::STATUS_REJECTED)->value('rejection_reason'));

        $this->assertSame(Course::count(), Course::distinct()->count('course_code'));
        $this->assertSame(['Rahim Uddin', 'Tanvir Ahmed'], Course::where('title', 'UI Design Fundamentals')->first()->instructors->pluck('full_name')->all());
        $this->assertTrue(Course::pluck('course_code')->every(fn (string $code): bool => (bool) preg_match('/^SC\d{3,}$/', $code)));

        $this->assertSame(2, Enrollment::where('status', Enrollment::STATUS_PENDING)->count());
        $this->assertSame(7, Enrollment::where('status', Enrollment::STATUS_ACTIVE)->count());
        $this->assertSame(4, Payment::where('status', Payment::STATUS_SUCCESS)->count());
        $this->assertSame(1, Payment::where('status', Payment::STATUS_FAILED)->count());
        $this->assertSame(4, Submission::count());
        $this->assertSame(2, Submission::whereNotNull('grade')->count());
        $this->assertSame(2, Review::count());
        $this->assertSame(1, InstructorAccessRequest::pending()->count());
        $this->assertSame(1, InstructorProfile::where('status', InstructorProfile::STATUS_PENDING)->count());

        Submission::all()->each(fn (Submission $submission) => Storage::disk('local')->assertExists($submission->file_path));
        Storage::disk('local')->assertExists(InstructorProfile::where('status', InstructorProfile::STATUS_PENDING)->value('cv_file'));

        Mail::assertNothingOutgoing();
    }

    public function test_every_demo_account_can_sign_in_with_the_demo_password(): void
    {
        $this->seed(DemoDataSeeder::class);

        foreach (['ayesha', 'karim', 'farhana', 'rahim', 'nusrat', 'tanvir'] as $name) {
            $this->post(route('login.store'), ['email' => $name.'@'.DemoDataSeeder::EMAIL_DOMAIN, 'password' => 'demo-password'])
                ->assertSessionHasNoErrors();
            $this->assertAuthenticated();
            $this->post(route('logout'));
        }
    }

    public function test_each_demo_dashboard_opens(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->actingAs(User::where('email', 'ayesha@'.DemoDataSeeder::EMAIL_DOMAIN)->first())
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('JavaScript Essentials')
            ->assertSee('88');

        $this->actingAs(User::where('email', 'rahim@'.DemoDataSeeder::EMAIL_DOMAIN)->first())
            ->get(route('instructor.dashboard'))
            ->assertOk()
            ->assertSee('REST APIs with Laravel')
            ->assertSee('Ayesha Rahman');
    }

    public function test_it_refuses_to_run_twice(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->expectException(RuntimeException::class);
        $this->seed(DemoDataSeeder::class);
    }

    public function test_it_needs_a_demo_password(): void
    {
        config(['app.seed_demo_password' => null]);

        $this->expectExceptionMessage('Set DEMO_PASSWORD');
        $this->seed(DemoDataSeeder::class);
    }
}
