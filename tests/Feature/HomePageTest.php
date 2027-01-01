<?php

namespace Tests\Feature;

use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_the_home_page_with_the_shared_layout(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('<title>Learn at your own pace | StudyCove</title>', escape: false);
        $response->assertSee('One place to learn and to teach');
        $response->assertSee('navbar-pill');
        $response->assertSee('All rights reserved.');
    }

    public function test_guests_are_invited_to_teach_and_to_create_an_account(): void
    {
        $this->get(route('home'))
            ->assertSee('Sign up as a student')
            ->assertSee(route('register'))
            ->assertSee('I want to teach')
            ->assertSee(route('instructor.apply'))
            ->assertSee('Create a free account')
            ->assertDontSee('Go to my dashboard');
    }

    public function test_signed_in_users_are_not_offered_teaching_or_sign_up_links(): void
    {
        $users = [
            User::factory()->create(),
            User::factory()->instructor()->has(InstructorProfile::factory())->create(),
            User::factory()->admin()->create(),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)->get(route('home'))
                ->assertOk()
                ->assertSee('Go to my dashboard')
                ->assertDontSee('Sign up as a student')
                ->assertDontSee('I want to teach')
                ->assertDontSee(route('instructor.apply'))
                ->assertDontSee('One place to learn and to teach')
                ->assertDontSee('Create a free account');
        }
    }

    public function test_flash_messages_are_shown_on_the_page(): void
    {
        $response = $this->withSession(['success' => 'Your changes were saved.'])->get(route('home'));

        $response->assertOk();
        $response->assertSee('Your changes were saved.');
        $response->assertSee('alert-success');
    }
}
