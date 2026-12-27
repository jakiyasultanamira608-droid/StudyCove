<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorAccessRequest;
use App\Models\InstructorProfile;
use App\Models\Payment;
use App\Models\User;
use App\UserRole;
use Illuminate\View\View;

/**
 * Administrator dashboard (FR-22). Every number is counted from saved records.
 */
class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $usersByRole = User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $coursesByStatus = Course::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $enrollmentsByStatus = Enrollment::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $successfulPayments = Payment::where('status', Payment::STATUS_SUCCESS);
        $successfulPaymentCount = (clone $successfulPayments)->count();
        $studentCount = (int) ($usersByRole[UserRole::Student->value] ?? 0);
        $instructorCount = (int) ($usersByRole[UserRole::Instructor->value] ?? 0);

        return view('admin.dashboard', [
            'stats' => [
                [
                    'label' => 'Users',
                    'value' => $usersByRole->sum(),
                    'icon' => 'bi-people',
                    'hint' => $studentCount.' '.str('student')->plural($studentCount).' · '.$instructorCount.' '.str('instructor')->plural($instructorCount),
                ],
                [
                    'label' => 'Courses',
                    'value' => $coursesByStatus->sum(),
                    'icon' => 'bi-journal-richtext',
                    'hint' => ($coursesByStatus[Course::STATUS_APPROVED] ?? 0).' published',
                ],
                [
                    'label' => 'Enrollments',
                    'value' => $enrollmentsByStatus->sum(),
                    'icon' => 'bi-person-check',
                    'hint' => ($enrollmentsByStatus[Enrollment::STATUS_ACTIVE] ?? 0).' active · '.($enrollmentsByStatus[Enrollment::STATUS_PENDING] ?? 0).' awaiting payment',
                ],
                [
                    'label' => 'Successful payments',
                    'value' => Payment::formatTaka((float) (clone $successfulPayments)->sum('amount')),
                    'icon' => 'bi-cash-stack',
                    'hint' => $successfulPaymentCount.' '.str('payment')->plural($successfulPaymentCount),
                ],
            ],
            'pendingAccessRequests' => InstructorAccessRequest::pending()->count(),
            'pendingApplications' => InstructorProfile::where('status', InstructorProfile::STATUS_PENDING)->count(),
            'pendingCourses' => $coursesByStatus[Course::STATUS_PENDING] ?? 0,
            'recentPayments' => Payment::with(['user', 'course'])->where('status', Payment::STATUS_SUCCESS)->latest('id')->take(5)->get(),
        ]);
    }
}
