<?php

namespace Database\Seeders;

use App\Models\Assignment;
use App\Models\Category;
use App\Models\Course;
use App\Models\InstructorAccessRequest;
use App\Models\InstructorProfile;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\AssignmentService;
use App\Services\CourseReviewService;
use App\Services\CourseService;
use App\Services\CourseTeamService;
use App\Services\EnrollmentService;
use App\Services\InstructorInvitationService;
use App\Services\LessonProgressService;
use App\Services\LessonService;
use App\Services\PaymentService;
use App\Services\ReviewService;
use App\Services\SubmissionService;
use App\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Sample content for demonstrating StudyCove. Not run by default.
 *
 * Creates 3 approved instructors, 3 students, the 5 categories and 10 courses
 * (8 approved, 1 waiting for approval, 1 rejected), with lessons, assignments,
 * progress, payments, submissions, grades, reviews and notifications, plus one
 * access request and one instructor application for the admin to decide.
 *
 * Everything goes through the application's own services, with the clock set back,
 * so the records look like a few weeks of real use. Every sample account uses
 * the DEMO_PASSWORD value from .env.
 *
 * Run after DatabaseSeeder: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public const EMAIL_DOMAIN = 'studycove.test';

    private Carbon $today;

    private string $password;

    public function __construct(
        private CourseService $courseService,
        private CourseReviewService $courseReviews,
        private LessonService $lessons,
        private AssignmentService $assignments,
        private EnrollmentService $enrollments,
        private PaymentService $payments,
        private LessonProgressService $progress,
        private SubmissionService $submissions,
        private ReviewService $reviews,
        private InstructorInvitationService $invitations,
        private CourseTeamService $team,
    ) {}

    public function run(): void
    {
        $this->password = (string) config('app.seed_demo_password');

        if (blank($this->password)) {
            throw new RuntimeException('Set DEMO_PASSWORD in your .env file before loading the demo data.');
        }

        if (User::where('email', 'like', '%@'.self::EMAIL_DOMAIN)->exists()) {
            throw new RuntimeException('The demo data is already loaded.');
        }

        $admin = User::where('role', UserRole::Admin)->where('is_active', true)->first()
            ?? throw new RuntimeException('Run the main DatabaseSeeder first so an administrator exists.');

        $this->today = now()->startOfHour();

        try {
            DB::transaction(fn () => $this->seed($admin));
        } finally {
            Carbon::setTestNow();
        }
    }

    private function seed(User $admin): void
    {
        $categories = $this->categories();
        $instructors = $this->instructors();
        $courses = $this->courses($categories, $instructors);
        $students = $this->students();

        // One shared course: the admin added Rahim to Tanvir's UI design course.
        $this->at(30, fn () => $this->team->assign($courses['ui'], $instructors['rahim']->id));

        $this->studentActivity($students, $courses);
        $this->adminQueue($admin);
        $this->markOldNotificationsRead();
    }

    /**
     * @return array<string, Category>
     */
    private function categories(): array
    {
        $descriptions = [
            'Web Development' => 'Build websites and web applications.',
            'Data Science' => 'Work with data, statistics and machine learning.',
            'Design' => 'Visual, interface and user experience design.',
            'Business' => 'Marketing, management and starting a business.',
            'Languages' => 'Speaking, reading and writing in new languages.',
        ];

        $categories = [];
        foreach ($descriptions as $name => $description) {
            $categories[$name] = Category::firstOrCreate(['name' => $name], ['description' => $description]);
        }

        return $categories;
    }

    /**
     * @return array<string, User>
     */
    private function instructors(): array
    {
        $people = [
            'rahim' => ['Rahim Uddin', '01711000101', 'BSc in Computer Science and Engineering', 'IUBAT', 'PHP, Laravel, MySQL, JavaScript', 6,
                'Full-stack developer who has built Laravel applications for local businesses for six years.'],
            'nusrat' => ['Nusrat Jahan', '01811000102', 'MSc in Data Science', 'BUET', 'Python, Pandas, statistics, machine learning', 5,
                'Data analyst who enjoys turning messy spreadsheets into clear answers.'],
            'tanvir' => ['Tanvir Ahmed', '01911000103', 'BBA in Marketing', 'University of Dhaka', 'UI design, Figma, digital marketing, IELTS coaching', 4,
                'Designer and marketer who also coaches spoken English on weekends.'],
        ];

        $instructors = [];
        foreach ($people as $key => [$name, $phone, $qualification, $institution, $skills, $years, $bio]) {
            $instructors[$key] = $this->at(45, function () use ($key, $name, $phone, $qualification, $institution, $skills, $years, $bio): User {
                $user = $this->makeUser($name, $key, UserRole::Instructor, $phone, $bio);

                $user->instructorProfile()->create([
                    'qualification' => $qualification,
                    'institution' => $institution,
                    'skills' => $skills,
                    'years_experience' => $years,
                    'status' => InstructorProfile::STATUS_APPROVED,
                    'approved_at' => now(),
                ]);

                return $user;
            });
        }

        return $instructors;
    }

    /**
     * @param  array<string, Category>  $categories
     * @param  array<string, User>  $instructors
     * @return array<string, Course>
     */
    private function courses(array $categories, array $instructors): array
    {
        $plans = [
            'html' => ['HTML and CSS Basics', 'Web Development', 'rahim', 0, 'approved',
                'Build your first web pages. You will learn how HTML structures a page and how CSS gives it colour, spacing and layout.',
                ['What a web page is made of', 'Headings, paragraphs and links', 'Styling with CSS', 'Page layout with Flexbox']],
            'laravel' => ['Laravel for Beginners', 'Web Development', 'rahim', 1500, 'approved',
                'Learn the Laravel framework step by step: routes, controllers, Blade views and Eloquent models, ending with a small working app.',
                ['Installing Laravel', 'Routes and controllers', 'Blade templates', 'Eloquent models and migrations']],
            'javascript' => ['JavaScript Essentials', 'Web Development', 'rahim', 1200, 'approved',
                'Make web pages interactive. Variables, functions, arrays, objects and the DOM, with small exercises after each lesson.',
                ['Variables and data types', 'Functions and conditions', 'Arrays and objects', 'Working with the DOM']],
            'api' => ['REST APIs with Laravel', 'Web Development', 'rahim', 1800, 'pending',
                'Design and build a JSON API with Laravel, including validation, resources and authentication.',
                ['What a REST API is', 'API routes and resources', 'Validating requests', 'Protecting routes with tokens']],
            'python' => ['Python for Data Science', 'Data Science', 'nusrat', 2000, 'approved',
                'Start with Python from zero and use it to load, clean and explore real data sets.',
                ['Python basics', 'Lists, loops and functions', 'Reading CSV files', 'Simple charts with Matplotlib']],
            'pandas' => ['Data Analysis with Pandas', 'Data Science', 'nusrat', 1800, 'approved',
                'Use Pandas to filter, group and summarise data and answer questions with tables and charts.',
                ['Series and DataFrames', 'Filtering and sorting', 'Grouping and aggregating', 'Cleaning missing data']],
            'ml' => ['Intro to Machine Learning', 'Data Science', 'nusrat', 2500, 'rejected',
                'An introduction to supervised learning with scikit-learn.',
                ['What machine learning is', 'Your first model']],
            'ui' => ['UI Design Fundamentals', 'Design', 'tanvir', 1000, 'approved',
                'Design clean, usable screens. Colour, type, spacing and layout, practised in Figma.',
                ['Principles of good interface design', 'Colour and typography', 'Spacing and alignment', 'Prototyping in Figma']],
            'marketing' => ['Digital Marketing Basics', 'Business', 'tanvir', 0, 'approved',
                'Learn how small businesses find customers online through social media, search and e-mail.',
                ['How digital marketing works', 'Social media for small businesses', 'Search engine basics', 'Measuring results']],
            'english' => ['Spoken English Practice', 'Languages', 'tanvir', 800, 'approved',
                'Speak English with more confidence in everyday situations, interviews and presentations.',
                ['Introducing yourself', 'Everyday conversations', 'Speaking in interviews', 'Giving a short presentation']],
        ];

        $courses = [];
        foreach ($plans as $key => [$title, $category, $teacher, $price, $status, $description, $lessonTitles]) {
            $daysAgo = $status === 'pending' ? 3 : 40;

            $course = $this->at($daysAgo, function () use ($title, $category, $teacher, $price, $description, $lessonTitles, $categories, $instructors): Course {
                $course = $this->courseService->create($instructors[$teacher], [
                    'title' => $title,
                    'description' => $description,
                    'category_id' => $categories[$category]->id,
                    'price' => $price,
                ], null);

                foreach ($lessonTitles as $number => $lessonTitle) {
                    $lesson = $this->lessons->create($course, [
                        'title' => $lessonTitle,
                        'content' => $this->lessonContent($title, $lessonTitle),
                        'video_url' => null,
                    ], null);

                    if ($number === 1) {
                        $this->assignments->create([
                            'lesson_id' => $lesson->id,
                            'title' => 'Practice task: '.$lessonTitle,
                            'description' => 'Apply what you learned in "'.$lessonTitle.'". Upload your work as one file (PDF, Word or ZIP).',
                            // Kept more than a day away so loading the demo never triggers reminder e-mails.
                            'due_date' => $this->today->copy()->addDays(5 + count($lessonTitles))->setTime(23, 59),
                        ]);
                    }
                }

                return $course;
            });

            match ($status) {
                'approved' => $this->at($daysAgo - 2, fn () => $this->courseReviews->approve($course)),
                'rejected' => $this->at($daysAgo - 2, fn () => $this->courseReviews->reject(
                    $course,
                    'Please add at least four lessons and one assignment so students get a complete course, then resubmit it.',
                )),
                default => null,
            };

            $courses[$key] = $course->refresh();
        }

        return $courses;
    }

    /**
     * @return array<string, User>
     */
    private function students(): array
    {
        $people = [
            'ayesha' => ['Ayesha Rahman', '01711000201', 'Second-year CSE student learning web development.'],
            'karim' => ['Karim Hossain', '01811000202', 'Accountant moving into data analysis.'],
            'farhana' => ['Farhana Akter', '01911000203', null],
        ];

        $students = [];
        foreach ($people as $key => [$name, $phone, $bio]) {
            $students[$key] = $this->at(25, fn (): User => $this->makeUser($name, $key, UserRole::Student, $phone, $bio));
        }

        return $students;
    }

    /**
     * Each student is at a different stage, so every dashboard and list has something to show.
     *
     * @param  array<string, User>  $students
     * @param  array<string, Course>  $courses
     */
    private function studentActivity(array $students, array $courses): void
    {
        ['ayesha' => $ayesha, 'karim' => $karim, 'farhana' => $farhana] = $students;

        // Ayesha finished the free HTML course, got a grade, reviewed it and received a reply.
        $this->at(20, fn () => $this->enrollments->enroll($ayesha, $courses['html']));
        $this->completeLessons($ayesha, $courses['html'], 2, daysAgo: 18);
        $htmlSubmission = $this->at(16, fn () => $this->submit($ayesha, $courses['html'], 'ayesha-headings-and-links.pdf'));
        $this->at(15, fn () => $this->submissions->grade($htmlSubmission, 88, 'Well structured page and correct use of links. Add alt text to your images next time.'));
        $this->completeLessons($ayesha, $courses['html'], 4, daysAgo: 12);
        $htmlReview = $this->at(11, fn () => $this->reviews->save($ayesha, $courses['html'], 5, 'Clear and easy to follow. The Flexbox lesson finally made layout make sense to me.'));
        $this->at(10, fn () => $this->reviews->reply($htmlReview, 'Thank you, Ayesha! Try the Laravel course next to put these pages on a real server.'));

        // Ayesha paid for Laravel, is halfway through and has work waiting to be graded.
        $this->at(9, fn () => $this->pay($ayesha, $courses['laravel']));
        $this->completeLessons($ayesha, $courses['laravel'], 2, daysAgo: 4);
        $this->at(2, fn () => $this->submit($ayesha, $courses['laravel'], 'ayesha-routes-and-controllers.zip'));

        // Ayesha started checkout for JavaScript but cancelled, so the payment is still open.
        $this->at(1, function () use ($ayesha, $courses): void {
            $this->enrollments->enroll($ayesha, $courses['javascript']);
            $this->payments->cancel($this->payments->startCheckout($ayesha, $courses['javascript']));
        });
        $this->completeLessons($ayesha, $courses['javascript'], 1, daysAgo: 1);

        // Karim paid for Python, is nearly done and has a graded submission.
        $this->at(14, fn () => $this->pay($karim, $courses['python']));
        $this->completeLessons($karim, $courses['python'], 3, daysAgo: 6);
        $pythonSubmission = $this->at(8, fn () => $this->submit($karim, $courses['python'], 'karim-loops-and-functions.pdf'));
        $this->at(7, fn () => $this->submissions->grade($pythonSubmission, 74.5, 'Good start. Your function works, but split the long loop into smaller functions.'));

        // Karim finished the free marketing course and left a review that has no reply yet.
        $this->at(8, fn () => $this->enrollments->enroll($karim, $courses['marketing']));
        $this->completeLessons($karim, $courses['marketing'], 4, daysAgo: 3);
        $this->at(3, fn () => $this->reviews->save($karim, $courses['marketing'], 4, 'Useful examples for small shops. I would like a lesson on Facebook ads.'));

        $this->at(5, fn () => $this->enrollments->enroll($karim, $courses['html']));
        $this->completeLessons($karim, $courses['html'], 1, daysAgo: 5);

        // Farhana paid for two courses and has only just enrolled in Pandas (payment not started).
        $this->at(6, fn () => $this->pay($farhana, $courses['ui']));
        $this->completeLessons($farhana, $courses['ui'], 1, daysAgo: 5);
        $this->at(4, fn () => $this->pay($farhana, $courses['english']));
        $this->completeLessons($farhana, $courses['english'], 2, daysAgo: 2);
        $this->at(1, fn () => $this->submit($farhana, $courses['english'], 'farhana-everyday-conversations.docx'));
        $this->at(2, fn () => $this->enrollments->enroll($farhana, $courses['pandas']));
    }

    /**
     * One request to teach waiting for a decision and one submitted application waiting for approval.
     */
    private function adminQueue(User $admin): void
    {
        $this->at(1, fn () => $this->invitations->request('mehedi.hasan@'.self::EMAIL_DOMAIN));

        $accessRequest = $this->at(4, fn (): InstructorAccessRequest => InstructorAccessRequest::create([
            'email' => 'sabbir.khan@'.self::EMAIL_DOMAIN,
            'method' => InstructorAccessRequest::METHOD_LINK,
            'status' => InstructorAccessRequest::STATUS_APPROVED,
            'decided_by' => $admin->id,
            'decided_at' => now(),
        ]));

        $this->at(3, fn () => $this->invitations->submitApplication($accessRequest, [
            'full_name' => 'Sabbir Khan',
            'phone' => '01611000104',
            'qualification' => 'BSc in Electrical and Electronic Engineering',
            'institution' => 'Khulna University of Engineering and Technology',
            'skills' => 'Arduino, electronics, C programming',
            'years_experience' => 3,
            'bio' => 'Embedded systems engineer who wants to teach electronics to beginners.',
        ], $this->sampleFile('sabbir-khan-cv.pdf', $this->samplePdf('Sabbir Khan - CV'))));
    }

    private function pay(User $student, Course $course): void
    {
        $this->enrollments->enroll($student, $course);
        $this->payments->confirm($this->payments->startCheckout($student, $course));
    }

    private function completeLessons(User $student, Course $course, int $count, int $daysAgo): void
    {
        $course->lessons()->orderBy('display_order')->take($count)->get()
            ->each(fn ($lesson) => $this->at($daysAgo, fn () => $this->progress->setCompleted($student, $lesson, true)));
    }

    private function submit(User $student, Course $course, string $fileName): Submission
    {
        $assignment = Assignment::whereHas('lesson', fn ($lesson) => $lesson->where('course_id', $course->id))->firstOrFail();

        $contents = pathinfo($fileName, PATHINFO_EXTENSION) === 'pdf'
            ? $this->samplePdf('Sample submission by '.$student->full_name)
            : 'Sample submission by '.$student->full_name;

        return $this->submissions->submit($student, $assignment, $this->sampleFile($fileName, $contents));
    }

    private function markOldNotificationsRead(): void
    {
        UserNotification::whereHas('user', fn ($user) => $user->where('email', 'like', '%@'.self::EMAIL_DOMAIN))
            ->where('created_at', '<', $this->today->copy()->subDays(5))
            ->update(['is_read' => true, 'is_seen' => true]);
    }

    private function makeUser(string $fullName, string $key, UserRole $role, ?string $phone, ?string $bio): User
    {
        $user = new User([
            'full_name' => $fullName,
            'email' => $key.'@'.self::EMAIL_DOMAIN,
            'phone' => $phone,
            'bio' => $bio,
            'password' => $this->password,
            'role' => $role,
            'is_active' => true,
        ]);
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    private function lessonContent(string $courseTitle, string $lessonTitle): string
    {
        return "Welcome to \"{$lessonTitle}\", part of {$courseTitle}.\n\n"
            .'In this lesson we look at the main ideas step by step, with a short example after each one. '
            ."Read through the explanation first, then try the example yourself before moving on.\n\n"
            .'When you are comfortable with the ideas, mark the lesson as complete to update your progress.';
    }

    /**
     * Run an action as if it happened the given number of days ago, so created dates look realistic.
     *
     * @template T
     *
     * @param  callable(): T  $action
     * @return T
     */
    private function at(int $daysAgo, callable $action): mixed
    {
        Carbon::setTestNow($this->today->copy()->subDays($daysAgo)->setTime(10, 30));

        try {
            return $action();
        } finally {
            Carbon::setTestNow();
        }
    }

    private function sampleFile(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'studycove-demo-');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, null, null, true);
    }

    /**
     * A tiny valid one-page PDF showing a single line of text.
     */
    private function samplePdf(string $text): string
    {
        $stream = 'BT /F1 18 Tf 72 720 Td ('.str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text).') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
