<?php

namespace Tests\Feature;

use App\Models\InstructorProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\InstructorApplicationReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_users_see_only_their_own_notifications_newest_first(): void
    {
        $this->notify('Older message', isRead: true);
        $this->notify('Newest message');
        UserNotification::create(['user_id' => User::factory()->create()->id, 'message' => 'Someone else', 'is_read' => false]);

        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeInOrder(['Newest message', 'Older message'])
            ->assertDontSee('Someone else')
            ->assertSee('1 unread');
    }

    public function test_the_new_count_shows_in_the_navbar_and_sidebar(): void
    {
        $this->notify('One');
        $this->notify('Two');
        $this->notify('Three', isRead: true);

        $this->actingAs($this->user)->get(route('student.dashboard'))
            ->assertSee('Notifications, 2 new')
            ->assertSee('2<span class="visually-hidden"> new</span>', escape: false);
    }

    public function test_opening_the_list_clears_the_count_but_keeps_unclicked_messages_highlighted(): void
    {
        $first = $this->notify('First');
        $second = $this->notify('Second');

        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Notifications, 2 new')
            ->assertDontSee('notification-count')
            ->assertSee('2 unread')
            ->assertSee('notification-row is-unread');

        $this->assertTrue($first->fresh()->is_seen);
        $this->assertFalse($first->fresh()->is_read);

        $this->actingAs($this->user)->get(route('student.dashboard'))->assertDontSee('notification-count');

        // A newer notification brings the count back, while the older ones stay unread.
        $this->notify('Third');
        $this->actingAs($this->user->fresh())->get(route('student.dashboard'))->assertSee('Notifications, 1 new');

        $this->actingAs($this->user->fresh())->get(route('notifications.open', $second));
        $this->actingAs($this->user->fresh())->get(route('notifications.index'))->assertSee('2 unread');
    }

    public function test_opening_a_notification_marks_it_read_and_goes_to_its_page(): void
    {
        $notification = $this->notify('Your course was approved.', link: '/courses/5');

        $this->actingAs($this->user)->get(route('notifications.open', $notification))->assertRedirect('/courses/5');

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_links_to_other_websites_are_never_followed(): void
    {
        foreach (['https://evil.example/steal', '//evil.example', '/\\evil.example'] as $link) {
            $notification = $this->notify('Odd link', link: $link);

            $this->actingAs($this->user)->get(route('notifications.open', $notification))->assertRedirect(route('notifications.index'));
        }
    }

    public function test_one_or_all_notifications_can_be_marked_as_read(): void
    {
        $first = $this->notify('First');
        $second = $this->notify('Second');
        $third = $this->notify('Third');
        $someoneElses = UserNotification::create(['user_id' => User::factory()->create()->id, 'message' => 'Other', 'is_read' => false]);

        $this->actingAs($this->user)->post(route('notifications.read', $first))->assertRedirect(route('notifications.index'));
        $this->assertTrue($first->fresh()->is_read);
        $this->assertFalse($second->fresh()->is_read);

        $this->actingAs($this->user)->post(route('notifications.read-all'))->assertSessionHas('success');

        $this->assertTrue($second->fresh()->is_read);
        $this->assertTrue($third->fresh()->is_read);
        $this->assertFalse($someoneElses->fresh()->is_read);
    }

    public function test_other_users_notifications_cannot_be_opened_or_changed(): void
    {
        $notification = UserNotification::create(['user_id' => User::factory()->create()->id, 'message' => 'Private', 'link' => '/courses/1', 'is_read' => false]);

        $this->actingAs($this->user)->get(route('notifications.open', $notification))->assertNotFound();
        $this->actingAs($this->user)->post(route('notifications.read', $notification))->assertNotFound();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_guests_must_sign_in(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_an_approved_instructor_is_welcomed_with_a_notification(): void
    {
        Mail::fake();
        $instructor = User::factory()->instructor()->create();
        $profile = InstructorProfile::factory()->create(['user_id' => $instructor->id, 'status' => InstructorProfile::STATUS_PENDING]);

        app(InstructorApplicationReviewService::class)->approve($profile);

        $this->assertTrue(UserNotification::where('user_id', $instructor->id)->where('message', 'like', 'Welcome to StudyCove!%')->exists());
    }

    private function notify(string $message, bool $isRead = false, ?string $link = null): UserNotification
    {
        return UserNotification::create(['user_id' => $this->user->id, 'message' => $message, 'link' => $link, 'is_read' => $isRead, 'is_seen' => $isRead]);
    }
}
