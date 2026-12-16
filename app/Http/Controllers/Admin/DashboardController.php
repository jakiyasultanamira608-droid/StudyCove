<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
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
                ['label' => 'Successful payments (BDT)', 'value' => number_format((float) Payment::where('status', 'success')->sum('amount')), 'icon' => 'bi-cash-stack'],
            ],
        ]);
    }
}
