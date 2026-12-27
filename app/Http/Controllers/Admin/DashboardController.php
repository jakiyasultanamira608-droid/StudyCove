<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\InstructorAccessRequest;
use App\Models\InstructorProfile;
use App\Models\Payment;
use App\Models\User;
use App\UserRole;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                ['label' => 'Students', 'value' => User::where('role', UserRole::Student)->count(), 'icon' => 'bi-mortarboard'],
                ['label' => 'Instructors', 'value' => User::where('role', UserRole::Instructor)->count(), 'icon' => 'bi-person-workspace'],
                ['label' => 'Courses awaiting approval', 'value' => Course::where('status', 'pending')->count(), 'icon' => 'bi-hourglass-split'],
                ['label' => 'Successful payments', 'value' => Payment::formatTaka((float) Payment::where('status', Payment::STATUS_SUCCESS)->sum('amount')), 'icon' => 'bi-cash-stack'],
            ],
            'pendingAccessRequests' => InstructorAccessRequest::pending()->count(),
            'pendingApplications' => InstructorProfile::where('status', InstructorProfile::STATUS_PENDING)->count(),
            'pendingCourses' => Course::where('status', Course::STATUS_PENDING)->count(),
        ]);
    }
}
