<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cross-cutting checks from PRD section 10 (Acceptance Criteria) that apply to every page rather than one feature.
 */
class AcceptanceCriteriaTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_private_page_and_action_sends_guests_to_the_login_page(): void
    {
        $privateRoutes = $this->appRoutes()->filter(fn (Route $route): bool => in_array('auth', $route->gatherMiddleware(), true));

        $this->assertGreaterThan(50, $privateRoutes->count());

        foreach ($privateRoutes as $route) {
            $method = collect($route->methods())->reject(fn (string $method): bool => $method === 'HEAD')->first();

            $this->call($method, $this->urlFor($route))
                ->assertRedirect(route('login'), "{$method} {$route->uri()} is open to guests.");
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function panelsAndOutsiders(): array
    {
        return [
            'student opens admin pages' => ['role:admin', 'student'],
            'instructor opens admin pages' => ['role:admin', 'instructor'],
            'student opens instructor pages' => ['role:instructor', 'student'],
            'admin opens instructor pages' => ['role:instructor', 'admin'],
            'instructor opens student pages' => ['role:student', 'instructor'],
            'admin opens student pages' => ['role:student', 'admin'],
        ];
    }

    #[DataProvider('panelsAndOutsiders')]
    public function test_each_role_sees_only_its_own_panel(string $roleMiddleware, string $outsiderRole): void
    {
        $outsider = match ($outsiderRole) {
            'student' => User::factory()->create(),
            'instructor' => User::factory()->instructor()->has(InstructorProfile::factory())->create(),
            'admin' => User::factory()->admin()->create(),
        };

        $panelRoutes = $this->appRoutes()->filter(fn (Route $route): bool => in_array($roleMiddleware, $route->gatherMiddleware(), true));

        $this->assertNotEmpty($panelRoutes);

        foreach ($panelRoutes as $route) {
            $method = collect($route->methods())->reject(fn (string $method): bool => $method === 'HEAD')->first();

            $this->actingAs($outsider)
                ->call($method, $this->urlFor($route))
                ->assertForbidden();
        }
    }

    public function test_the_session_is_regenerated_at_login_and_ended_at_logout(): void
    {
        $student = User::factory()->create();

        $this->get(route('login'));
        $sessionBeforeLogin = session()->getId();

        $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password']);
        $sessionAfterLogin = session()->getId();
        $this->assertNotSame($sessionBeforeLogin, $sessionAfterLogin);

        $this->post(route('logout'));
        $this->assertNotSame($sessionAfterLogin, session()->getId());
        $this->assertGuest();
    }

    public function test_duplicate_transaction_ids_are_rejected_by_the_database(): void
    {
        $payment = Payment::factory()->successful()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        Payment::factory()->successful()->create(['trx_id' => $payment->trx_id]);
    }

    public function test_duplicate_order_references_are_rejected_by_the_database(): void
    {
        $payment = Payment::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        Payment::factory()->create(['order_ref' => $payment->order_ref]);
    }

    public function test_duplicate_course_codes_are_rejected_by_the_database(): void
    {
        $course = Course::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        Course::factory()->create(['course_code' => $course->course_code]);
    }

    public function test_every_email_is_sent_through_the_queue(): void
    {
        $mailables = collect(File::files(app_path('Mail')))
            ->map(fn ($file): string => 'App\\Mail\\'.$file->getFilenameWithoutExtension())
            ->push(ResetPasswordNotification::class);

        $this->assertGreaterThanOrEqual(7, $mailables->count());

        foreach ($mailables as $mailable) {
            $this->assertTrue(is_subclass_of($mailable, ShouldQueue::class), "{$mailable} is sent during the request instead of through the queue.");
        }
    }

    public function test_an_empty_catalogue_search_shows_a_clear_message(): void
    {
        Course::factory()->approved()->create(['title' => 'Laravel Basics']);

        $this->get(route('courses.index', ['q' => 'astronomy']))
            ->assertOk()
            ->assertSee('No courses found')
            ->assertDontSee('Laravel Basics');
    }

    /**
     * The application's own routes (not those added by packages).
     *
     * @return Collection<int, Route>
     */
    private function appRoutes(): Collection
    {
        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => Str::startsWith($route->getActionName(), 'App\\'));
    }

    /**
     * Fill every route parameter with a placeholder: access must be refused before any record is looked up.
     */
    private function urlFor(Route $route): string
    {
        return url(preg_replace('/\{[^}]+\}/', '1', $route->uri()));
    }
}
