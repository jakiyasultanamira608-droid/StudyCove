<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $student = $request->user();

        return view('student.dashboard', [
            'stats' => [
                ['label' => 'Enrolled courses', 'value' => $student->enrollments()->where('status', 'active')->count(), 'icon' => 'bi-journal-bookmark'],
                ['label' => 'Lessons completed', 'value' => $student->lessonProgress()->where('is_completed', true)->count(), 'icon' => 'bi-check2-circle'],
                ['label' => 'Assignments submitted', 'value' => $student->submissions()->count(), 'icon' => 'bi-upload'],
                ['label' => 'Unread notifications', 'value' => $student->userNotifications()->where('is_read', false)->count(), 'icon' => 'bi-bell'],
            ],
        ]);
    }
}
