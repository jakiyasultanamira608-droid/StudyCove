<?php

use App\Http\Controllers\Admin\AccessRequestController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CourseController as AdminCourseController;
use App\Http\Controllers\Admin\CourseInstructorController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\InstructorApplicationController as AdminInstructorApplicationController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\RegistrationCodeController;
use App\Http\Controllers\Auth\RegistrationVerificationController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Instructor\AssignmentController as InstructorAssignmentController;
use App\Http\Controllers\Instructor\CourseController as InstructorCourseController;
use App\Http\Controllers\Instructor\DashboardController as InstructorDashboardController;
use App\Http\Controllers\Instructor\LessonController as InstructorLessonController;
use App\Http\Controllers\Instructor\ReviewController as InstructorReviewController;
use App\Http\Controllers\Instructor\SubmissionController as InstructorSubmissionController;
use App\Http\Controllers\InstructorAccessRequestController;
use App\Http\Controllers\InstructorApplicationController;
use App\Http\Controllers\InstructorInvitationController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\LessonAttachmentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePasswordController;
use App\Http\Controllers\SslCommerzCallbackController;
use App\Http\Controllers\Student\AssignmentController as StudentAssignmentController;
use App\Http\Controllers\Student\CheckoutController;
use App\Http\Controllers\Student\CourseController as StudentCourseController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\PaymentController as StudentPaymentController;
use App\Http\Controllers\Student\ReviewController as StudentReviewController;
use App\Http\Controllers\Student\SubmissionController as StudentSubmissionController;
use App\Http\Controllers\SubmissionFileController;
use App\Http\Middleware\EnsureAccountCanUseApp;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/', HomeController::class)->name('home');

/* Course catalogue (FR-10) */
Route::get('courses', [CatalogueController::class, 'index'])->name('courses.index');
Route::get('courses/{course}', [CatalogueController::class, 'show'])->name('courses.show');

/*
 * SSLCommerz returns the student here with a cross-site POST, which carries no login cookie.
 * No session (starting one would sign the student out) and no CSRF token; every payment is
 * confirmed with SSLCommerz's validation API instead. See SslCommerzCallbackController.
 */
Route::prefix('payments/sslcommerz')->name('payments.sslcommerz.')
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class, EnsureAccountCanUseApp::class])
    ->middleware('throttle:30,1')
    ->group(function () {
        Route::post('success', [SslCommerzCallbackController::class, 'success'])->name('success');
        Route::post('fail', [SslCommerzCallbackController::class, 'fail'])->name('fail');
        Route::post('cancel', [SslCommerzCallbackController::class, 'cancel'])->name('cancel');
        Route::post('ipn', [SslCommerzCallbackController::class, 'ipn'])->name('ipn');
    });

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');

    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
    Route::get('register/verify', [RegistrationVerificationController::class, 'create'])->name('register.verify');
    Route::post('register/verify', [RegistrationVerificationController::class, 'store'])->middleware('throttle:10,1')->name('register.verify.store');
    Route::post('register/resend', [RegistrationCodeController::class, 'store'])->middleware('throttle:6,1')->name('register.resend');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');

    /* Instructor onboarding (FR-05) */
    Route::get('teach', [InstructorAccessRequestController::class, 'create'])->name('instructor.apply');
    Route::post('teach', [InstructorAccessRequestController::class, 'store'])->middleware('throttle:6,1')->name('instructor.apply.store');
    Route::get('teach/invitation/{token}', [InstructorInvitationController::class, 'show'])->name('instructor.invitation.show');
    Route::post('teach/invitation/{token}', [InstructorInvitationController::class, 'verify'])->middleware('throttle:10,1')->name('instructor.invitation.verify');
    Route::get('teach/code', [InstructorInvitationController::class, 'createWithCode'])->name('instructor.code');
    Route::post('teach/code', [InstructorInvitationController::class, 'verifyWithCode'])->middleware('throttle:10,1')->name('instructor.code.verify');
    Route::get('teach/application', [InstructorApplicationController::class, 'create'])->name('instructor.application.create');
    Route::post('teach/application', [InstructorApplicationController::class, 'store'])->middleware('throttle:6,1')->name('instructor.application.store');
    Route::get('teach/application/submitted', [InstructorApplicationController::class, 'submitted'])->name('instructor.application.submitted');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfilePasswordController::class, 'update'])->name('profile.password.update');

    /* Notifications (FR-18) */
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::middleware('role:student')->prefix('student')->name('student.')->group(function () {
        Route::get('dashboard', StudentDashboardController::class)->name('dashboard');
        Route::get('courses', [StudentCourseController::class, 'index'])->name('courses.index');
        Route::get('assignments', [StudentAssignmentController::class, 'index'])->name('assignments.index');
        Route::get('payments', [StudentPaymentController::class, 'index'])->name('payments.index');
    });

    /* Invoice of a successful payment, for the student who paid and the administrator */
    Route::get('payments/{payment}/invoice', [InvoiceController::class, 'show'])->name('payments.invoice');

    /* Reviewing a completed course (FR-17) */
    Route::put('courses/{course}/review', [StudentReviewController::class, 'save'])
        ->middleware(['role:student', 'throttle:10,1'])->name('reviews.save');

    /* Handing in assignments (FR-14) */
    Route::post('assignments/{assignment}/submission', [StudentSubmissionController::class, 'store'])
        ->middleware(['role:student', 'throttle:10,1'])->name('assignments.submit');

    /* Payment through the SSLCommerz sandbox, with the demo payment as a backup (FR-12) */
    Route::middleware('role:student')->group(function () {
        Route::get('courses/{course}/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
        Route::post('payments/{payment}/pay', [CheckoutController::class, 'pay'])->middleware('throttle:10,1')->name('checkout.pay');
        Route::get('payments/{payment}/result', [CheckoutController::class, 'result'])->name('checkout.result');
        Route::post('payments/{payment}/confirm', [CheckoutController::class, 'confirm'])->middleware('throttle:10,1')->name('checkout.confirm');
        Route::post('payments/{payment}/cancel', [CheckoutController::class, 'cancel'])->middleware('throttle:10,1')->name('checkout.cancel');
    });

    /* Enrolling and learning (FR-11, FR-13). Who may do what is checked by the policies. */
    Route::post('courses/{course}/enroll', [EnrollmentController::class, 'store'])->middleware('throttle:10,1')->name('courses.enroll');
    Route::get('courses/{course}/learn', [LearnController::class, 'start'])->name('courses.learn');
    Route::scopeBindings()->group(function () {
        Route::get('courses/{course}/lessons/{lesson}', [LearnController::class, 'show'])->name('courses.lessons.show');
        Route::post('courses/{course}/lessons/{lesson}/complete', [LearnController::class, 'complete'])->name('courses.lessons.complete');
    });

    Route::middleware('role:instructor')->prefix('instructor')->name('instructor.')->group(function () {
        Route::get('dashboard', InstructorDashboardController::class)->name('dashboard');

        Route::resource('courses', InstructorCourseController::class);

        Route::scopeBindings()->prefix('courses/{course}')->name('courses.')->group(function () {
            Route::resource('lessons', InstructorLessonController::class)->except(['index', 'show']);
            Route::post('lessons/{lesson}/move', [InstructorLessonController::class, 'move'])->name('lessons.move');
            Route::resource('assignments', InstructorAssignmentController::class)->except(['index']);
        });

        /* Grading (FR-15) */
        Route::get('submissions', [InstructorSubmissionController::class, 'index'])->name('submissions.index');
        Route::put('submissions/{submission}/grade', [InstructorSubmissionController::class, 'grade'])->name('submissions.grade');

        /* Reviews and replies (FR-17) */
        Route::get('reviews', [InstructorReviewController::class, 'index'])->name('reviews.index');
        Route::put('reviews/{review}/reply', [InstructorReviewController::class, 'reply'])->name('reviews.reply');
    });

    Route::get('lessons/{lesson}/attachment', LessonAttachmentController::class)->name('lessons.attachment');
    Route::get('submissions/{submission}/file', SubmissionFileController::class)->name('submissions.file');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', AdminDashboardController::class)->name('dashboard');

        Route::get('access-requests', [AccessRequestController::class, 'index'])->name('access-requests.index');
        Route::post('access-requests/{accessRequest}/approve', [AccessRequestController::class, 'approve'])->name('access-requests.approve');
        Route::post('access-requests/{accessRequest}/deny', [AccessRequestController::class, 'deny'])->name('access-requests.deny');

        Route::get('applications', [AdminInstructorApplicationController::class, 'index'])->name('applications.index');
        Route::get('applications/rejected/{rejectedApplication}', [AdminInstructorApplicationController::class, 'showRejected'])->name('applications.rejected.show');
        Route::get('applications/rejected/{rejectedApplication}/cv', [AdminInstructorApplicationController::class, 'rejectedCv'])->name('applications.rejected.cv');
        Route::get('applications/{application}', [AdminInstructorApplicationController::class, 'show'])->name('applications.show');
        Route::get('applications/{application}/cv', [AdminInstructorApplicationController::class, 'cv'])->name('applications.cv');
        Route::post('applications/{application}/approve', [AdminInstructorApplicationController::class, 'approve'])->name('applications.approve');
        Route::post('applications/{application}/reject', [AdminInstructorApplicationController::class, 'reject'])->name('applications.reject');

        Route::resource('categories', CategoryController::class)->except(['create', 'show']);

        Route::get('courses', [AdminCourseController::class, 'index'])->name('courses.index');
        Route::get('courses/{course}', [AdminCourseController::class, 'show'])->name('courses.show');
        Route::post('courses/{course}/approve', [AdminCourseController::class, 'approve'])->name('courses.approve');
        Route::post('courses/{course}/reject', [AdminCourseController::class, 'reject'])->name('courses.reject');
        Route::post('courses/{course}/instructors', [CourseInstructorController::class, 'store'])->name('courses.instructors.store');
        Route::delete('courses/{course}/instructors/{instructor}', [CourseInstructorController::class, 'destroy'])->name('courses.instructors.destroy');

        Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');

        /* User accounts (FR-21) */
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::post('users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
        Route::post('users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
    });
});
