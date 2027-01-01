<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_shown(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee($user->email);
    }

    public function test_the_name_and_picture_in_the_sidebar_open_the_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('student.dashboard'))
            ->assertSee('class="panel-profile d-flex', escape: false)
            ->assertSee('href="'.route('profile.edit').'"', escape: false)
            ->assertDontSee('<i class="bi bi-person-circle"></i> Profile', escape: false);

        $this->actingAs($user)->get(route('profile.edit'))
            ->assertSee('panel-profile d-flex align-items-center gap-2 p-2 mb-2 active', escape: false);
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_details_and_picture_can_be_updated_but_not_the_email(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['email' => 'original@example.com']);

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'full_name' => 'Karim Ahmed',
            'email' => 'changed@example.com',
            'phone' => '01712345678',
            'bio' => 'I like learning.',
            'profile_picture' => UploadedFile::fake()->image('me.jpg', 400, 400),
        ]);

        $response->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
        $user->refresh();
        $this->assertSame('Karim Ahmed', $user->full_name);
        $this->assertSame('original@example.com', $user->email);
        $this->assertSame('01712345678', $user->phone);
        Storage::disk('public')->assertExists($user->profile_picture);
    }

    public function test_new_picture_replaces_and_deletes_the_old_one(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['profile_picture' => UploadedFile::fake()->image('old.jpg')->store('profile-pictures', 'public')]);
        $oldPicture = $user->profile_picture;

        $this->actingAs($user)->put(route('profile.update'), [
            'full_name' => $user->full_name,
            'profile_picture' => UploadedFile::fake()->image('new.png'),
        ]);

        Storage::disk('public')->assertMissing($oldPicture);
        Storage::disk('public')->assertExists($user->fresh()->profile_picture);
    }

    public function test_picture_can_be_removed(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['profile_picture' => UploadedFile::fake()->image('old.jpg')->store('profile-pictures', 'public')]);
        $oldPicture = $user->profile_picture;

        $this->actingAs($user)->put(route('profile.update'), [
            'full_name' => $user->full_name,
            'remove_profile_picture' => '1',
        ]);

        $this->assertNull($user->fresh()->profile_picture);
        Storage::disk('public')->assertMissing($oldPicture);
    }

    public function test_invalid_details_are_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'full_name' => $user->full_name,
            'phone' => '02712345678',
            'bio' => str_repeat('a', 501),
            'profile_picture' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors(['phone', 'bio', 'profile_picture']);
    }

    public function test_picture_larger_than_two_megabytes_is_rejected(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('profile.update'), [
            'full_name' => $user->full_name,
            'profile_picture' => UploadedFile::fake()->image('big.jpg')->size(2049),
        ]);

        $response->assertSessionHasErrors('profile_picture');
    }

    public function test_password_can_be_changed_with_the_current_password(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertRedirect(route('profile.edit'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_password_is_not_changed_with_a_wrong_current_password(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'not-my-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ]);

        $response->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_new_password_must_differ_from_the_current_one(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('profile.password.update'), [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrorsIn('updatePassword', 'password');
    }
}
