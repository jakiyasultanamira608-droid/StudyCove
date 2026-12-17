<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    private function makeUser(string $name, string $email, string $role, string $password, ?string $phone = null): User
    {
        $user = new User([
            'full_name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => $password, // hashed automatically by the model cast
            'role' => $role,
            'is_active' => true,
        ]);
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    public function run(): void
    {
        // 1. Admin (email and password come from SEED_ADMIN_EMAIL / SEED_ADMIN_PASSWORD in .env)
        $adminPassword = config('app.seed_admin.password');

        if (blank($adminPassword)) {
            throw new RuntimeException('Set SEED_ADMIN_PASSWORD in your .env file before seeding.');
        }

        $this->makeUser('System Admin', config('app.seed_admin.email'), 'admin', $adminPassword);

        // 2. Categories
        $categories = [];
        foreach (['Web Development', 'Data Science', 'Design', 'Business', 'Languages'] as $name) {
            $categories[] = Category::create([
                'name' => $name,
                'description' => $name.' courses',
            ]);
        }

        // 3. Instructors with approved profiles
        $instructorData = [
            ['Rahim Uddin', 'teacher1@studycove.test', 'BSc in CSE', 'IUBAT', 'PHP, Laravel, MySQL', 4],
            ['Nusrat Jahan', 'teacher2@studycove.test', 'MSc in Data Science', 'BUET', 'Python, Pandas, ML', 5],
            ['Tanvir Ahmed', 'teacher3@studycove.test', 'BBA in Marketing', 'Dhaka University', 'Marketing, UI design', 3],
        ];

        $instructors = [];
        foreach ($instructorData as [$name, $email, $qualification, $institution, $skills, $years]) {
            $user = $this->makeUser($name, $email, 'instructor', 'Teacher@12345');
            InstructorProfile::create([
                'user_id' => $user->id,
                'qualification' => $qualification,
                'institution' => $institution,
                'skills' => $skills,
                'years_experience' => $years,
                'status' => 'approved',
                'approved_at' => now(),
            ]);
            $instructors[] = $user;
        }

        // 4. Courses: [title, category index, instructor index, price]
        $courseData = [
            ['Laravel for Beginners', 0, 0, 1500],
            ['HTML and CSS Basics', 0, 0, 0],
            ['JavaScript Essentials', 0, 0, 1200],
            ['Python for Data Science', 1, 1, 2000],
            ['Data Analysis with Pandas', 1, 1, 1800],
            ['Intro to Machine Learning', 1, 1, 2500],
            ['UI Design Fundamentals', 2, 2, 1000],
            ['Digital Marketing Basics', 3, 2, 0],
            ['Startup Business Planning', 3, 2, 1400],
            ['Spoken English Practice', 4, 2, 800],
        ];

        $courses = [];
        foreach ($courseData as $i => [$title, $catIndex, $teacherIndex, $price]) {
            $course = Course::create([
                'course_code' => 'SC'.str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'title' => $title,
                'description' => "A beginner friendly course: {$title}.",
                'category_id' => $categories[$catIndex]->id,
                'instructor_id' => $instructors[$teacherIndex]->id,
                'price' => $price,
                'status' => 'approved',
            ]);

            // 4 lessons per course (paid courses show the first two as a preview)
            for ($n = 1; $n <= 4; $n++) {
                $lesson = Lesson::create([
                    'course_id' => $course->id,
                    'title' => "Lesson {$n}: {$title}",
                    'content' => "Content of lesson {$n} for {$title}.",
                    'display_order' => $n,
                ]);

                // One assignment on lesson 2 of every course
                if ($n === 2) {
                    Assignment::create([
                        'lesson_id' => $lesson->id,
                        'title' => "Assignment: {$title}",
                        'description' => 'Complete the task and upload your file.',
                        'due_date' => now()->addDays(7),
                    ]);
                }
            }

            $courses[] = $course;
        }

        // 5. Students, each enrolled in 3 different courses
        $orderNo = 1;
        for ($s = 1; $s <= 3; $s++) {
            $student = $this->makeUser("Student {$s}", "student{$s}@studycove.test", 'student', 'Student@12345');

            foreach ([$s - 1, $s + 2, $s + 5] as $courseIndex) {
                $course = $courses[$courseIndex];
                $isPaid = $course->price > 0;

                Enrollment::create([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                    'status' => 'active',
                    'enrolled_at' => now(),
                    'paid_at' => $isPaid ? now() : null,
                ]);

                if ($isPaid) {
                    Payment::create([
                        'user_id' => $student->id,
                        'course_id' => $course->id,
                        'amount' => $course->price,
                        'trx_id' => 'TRX'.str_pad($orderNo, 6, '0', STR_PAD_LEFT),
                        'order_ref' => 'ORD'.str_pad($orderNo, 6, '0', STR_PAD_LEFT),
                        'status' => 'success',
                    ]);
                    $orderNo++;
                }
            }
        }
    }
}
