<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A course can be taught by several instructors, all with the same access.
 * courses.instructor_id stays as the instructor who created the course.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_instructor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['course_id', 'user_id']);
        });

        // Every existing course keeps its current instructor.
        DB::table('course_instructor')->insertUsing(
            ['course_id', 'user_id', 'created_at', 'updated_at'],
            DB::table('courses')->select('id', 'instructor_id', 'created_at', 'updated_at'),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('course_instructor');
    }
};
