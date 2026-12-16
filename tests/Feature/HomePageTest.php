<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_guest_can_view_the_home_page_with_the_shared_layout(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('<title>Learn from verified instructors | StudyCove</title>', escape: false);
        $response->assertSee('How StudyCove works');
        $response->assertSee('navbar-studycove');
        $response->assertSee('All rights reserved.');
    }

    public function test_flash_messages_are_shown_on_the_page(): void
    {
        $response = $this->withSession(['success' => 'Your changes were saved.'])->get(route('home'));

        $response->assertOk();
        $response->assertSee('Your changes were saved.');
        $response->assertSee('alert-success');
    }
}
