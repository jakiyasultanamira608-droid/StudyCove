<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_sees_categories_with_course_counts(): void
    {
        $category = Category::factory()->create(['name' => 'Web Development']);
        Course::factory()->count(2)->create(['category_id' => $category->id]);

        $this->actingAs($this->admin)->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Web Development');
    }

    public function test_admin_can_add_edit_and_delete_a_category(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), ['name' => 'Design', 'description' => 'Design courses'])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::where('name', 'Design')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), ['name' => 'Graphic Design', 'description' => null])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertSame('Graphic Design', $category->fresh()->name);

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category));
        $this->assertModelMissing($category);
    }

    public function test_category_names_must_be_unique(): void
    {
        Category::factory()->create(['name' => 'Business']);
        $other = Category::factory()->create(['name' => 'Languages']);

        $this->actingAs($this->admin)->post(route('admin.categories.store'), ['name' => 'Business'])
            ->assertSessionHasErrors('name');
        $this->actingAs($this->admin)->put(route('admin.categories.update', $other), ['name' => 'Business'])
            ->assertSessionHasErrors('name');
    }

    public function test_keeping_the_same_name_when_editing_is_allowed(): void
    {
        $category = Category::factory()->create(['name' => 'Business']);

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), ['name' => 'Business', 'description' => 'Updated'])
            ->assertSessionHasNoErrors();
    }

    public function test_category_with_courses_cannot_be_deleted(): void
    {
        $course = Course::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $course->category))
            ->assertSessionHas('error');

        $this->assertModelExists($course->category);
    }

    public function test_only_admins_can_manage_categories(): void
    {
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();

        $this->actingAs($instructor)->get(route('admin.categories.index'))->assertForbidden();
        $this->actingAs($instructor)->post(route('admin.categories.store'), ['name' => 'Hacking'])->assertForbidden();
        $this->assertDatabaseMissing('categories', ['name' => 'Hacking']);
    }
}
