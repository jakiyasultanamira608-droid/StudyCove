<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_approved_courses_are_listed(): void
    {
        Course::factory()->approved()->create(['title' => 'Approved Course']);
        Course::factory()->create(['title' => 'Pending Course']);
        Course::factory()->rejected()->create(['title' => 'Rejected Course']);

        $this->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Approved Course')
            ->assertDontSee('Pending Course')
            ->assertDontSee('Rejected Course');
    }

    public function test_courses_can_be_searched_and_filtered_by_category(): void
    {
        $design = Category::factory()->create(['name' => 'Design']);
        Course::factory()->approved()->create(['title' => 'Laravel Basics']);
        Course::factory()->approved()->create(['title' => 'Figma Basics', 'category_id' => $design->id]);

        $this->get(route('courses.index', ['q' => 'laravel']))
            ->assertSee('Laravel Basics')
            ->assertDontSee('Figma Basics');

        $this->get(route('courses.index', ['category' => $design->id]))
            ->assertSee('Figma Basics')
            ->assertDontSee('Laravel Basics');
    }

    public function test_courses_can_be_found_by_instructor_name(): void
    {
        $course = Course::factory()->approved()->create(['title' => 'Data Science 101']);
        $course->instructor->update(['full_name' => 'Nusrat Jahan']);

        $this->get(route('courses.index', ['q' => 'Nusrat']))->assertSee('Data Science 101');
    }

    public function test_the_catalogue_is_paginated(): void
    {
        Course::factory()->approved()->count(10)->create();

        $this->get(route('courses.index'))->assertViewHas('courses', fn ($courses) => $courses->count() === 9 && $courses->total() === 10);
    }

    public function test_course_page_shows_details_lessons_and_reviews(): void
    {
        $course = Course::factory()->approved()->create(['description' => 'Learn step by step.']);
        Lesson::factory()->create(['course_id' => $course->id, 'title' => 'Getting Started']);
        Review::factory()->create(['course_id' => $course->id, 'rating' => 4, 'comment' => 'Very clear lessons.']);
        Review::factory()->create(['course_id' => $course->id, 'rating' => 5]);

        $this->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('Learn step by step.')
            ->assertSee($course->instructor->full_name)
            ->assertSee($course->category->name)
            ->assertSee('Getting Started')
            ->assertSee('Very clear lessons.')
            ->assertSee('4.5');
    }

    public function test_unapproved_course_page_is_not_found(): void
    {
        $this->get(route('courses.show', Course::factory()->create()))->assertNotFound();
    }

    public function test_home_page_features_the_highest_rated_courses_first(): void
    {
        $good = Course::factory()->approved()->create(['title' => 'Good Course']);
        $best = Course::factory()->approved()->create(['title' => 'Best Course']);
        Review::factory()->create(['course_id' => $good->id, 'rating' => 3]);
        Review::factory()->create(['course_id' => $best->id, 'rating' => 5]);

        $this->get(route('home'))->assertOk()->assertSeeInOrder(['Best Course', 'Good Course']);
    }
}
