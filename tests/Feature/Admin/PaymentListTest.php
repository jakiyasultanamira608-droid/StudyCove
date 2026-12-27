<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_sees_every_payment_and_the_successful_total(): void
    {
        Payment::factory()->successful()->create(['amount' => 500, 'trx_id' => 'TRXAAAAAAAAAA']);
        Payment::factory()->successful()->create(['amount' => 1200]);
        Payment::factory()->failed()->create(['amount' => 900, 'order_ref' => 'ORD-FAILED-1']);

        $this->actingAs($this->admin)->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('TRXAAAAAAAAAA')
            ->assertSee('ORD-FAILED-1')
            ->assertSee('৳1,700')
            ->assertViewHas('successfulCount', 2);
    }

    public function test_admin_can_search_by_student_course_transaction_or_order_reference(): void
    {
        $student = User::factory()->create(['full_name' => 'Efat Jahan']);
        $course = Course::factory()->approved()->create(['title' => 'Basic PHP']);
        Payment::factory()->successful()->create(['user_id' => $student->id, 'trx_id' => 'TRXSTUDENT001', 'order_ref' => 'ORD-STUDENT']);
        Payment::factory()->successful()->create(['course_id' => $course->id, 'trx_id' => 'TRXCOURSE0001', 'order_ref' => 'ORD-COURSE']);
        Payment::factory()->create(['order_ref' => 'ORD-LOOKUP-99']);

        foreach (['Efat' => 'ORD-STUDENT', 'Basic PHP' => 'ORD-COURSE', 'TRXCOURSE' => 'ORD-COURSE', 'LOOKUP-99' => 'ORD-LOOKUP-99'] as $search => $expected) {
            $this->actingAs($this->admin)->get(route('admin.payments.index', ['q' => $search]))
                ->assertViewHas('payments', fn ($payments) => $payments->total() === 1 && $payments->first()->order_ref === $expected);
        }
    }

    public function test_admin_can_filter_by_status_and_date_range(): void
    {
        Payment::factory()->successful()->create(['order_ref' => 'ORD-OLD', 'created_at' => '2026-11-01 10:00:00']);
        Payment::factory()->successful()->create(['order_ref' => 'ORD-NEW', 'created_at' => '2026-12-20 18:30:00']);
        Payment::factory()->failed()->create(['order_ref' => 'ORD-FAIL', 'created_at' => '2026-12-20 09:00:00']);

        $this->actingAs($this->admin)->get(route('admin.payments.index', ['status' => 'failed']))
            ->assertViewHas('payments', fn ($payments) => $payments->pluck('order_ref')->all() === ['ORD-FAIL']);

        $this->actingAs($this->admin)->get(route('admin.payments.index', ['from' => '2026-12-20', 'to' => '2026-12-20']))
            ->assertViewHas('payments', fn ($payments) => $payments->total() === 2)
            ->assertViewHas('successfulCount', 1);

        $this->actingAs($this->admin)->get(route('admin.payments.index', ['from' => 'not-a-date', 'status' => 'refunded']))
            ->assertOk()
            ->assertViewHas('payments', fn ($payments) => $payments->total() === 3);
    }

    public function test_the_list_is_paginated(): void
    {
        Payment::factory()->count(16)->create();

        $this->actingAs($this->admin)->get(route('admin.payments.index'))
            ->assertViewHas('payments', fn ($payments) => $payments->count() === 15 && $payments->total() === 16);
    }

    public function test_only_the_admin_can_see_payments(): void
    {
        $student = User::factory()->create();
        $instructor = User::factory()->instructor()->has(InstructorProfile::factory())->create();

        $this->actingAs($student)->get(route('admin.payments.index'))->assertForbidden();
        $this->actingAs($instructor)->get(route('admin.payments.index'))->assertForbidden();
    }

    public function test_the_dashboard_total_matches_the_payment_list(): void
    {
        Payment::factory()->successful()->create(['amount' => 1499.50]);
        Payment::factory()->failed()->create(['amount' => 800]);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertSee('৳1,499.50');
        $this->actingAs($this->admin)->get(route('admin.payments.index'))->assertSee('৳1,499.50');
    }
}
