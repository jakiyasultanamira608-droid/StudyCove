<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use App\Services\LessonProgressService;
use App\Services\UserAccountService;
use App\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * User account management (FR-21): list, search, filter, view details, activate and deactivate.
 */
class UserController extends Controller
{
    private const STATUSES = ['active', 'inactive'];

    public function __construct(private UserAccountService $accounts) {}

    public function index(Request $request): View
    {
        $role = UserRole::tryFrom((string) $request->query('role'));
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'role' => $role?->value ?? '',
            'status' => in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : '',
        ];

        $users = User::with('instructorProfile')
            ->when($filters['q'] !== '', function (Builder $users) use ($filters): void {
                $term = '%'.$filters['q'].'%';

                $users->where(fn (Builder $match) => $match
                    ->where('full_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->when($role !== null, fn (Builder $users) => $users->where('role', $role))
            ->when($filters['status'] !== '', fn (Builder $users) => $users->where('is_active', $filters['status'] === 'active'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'roleCounts' => User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
        ]);
    }

    public function show(User $user, LessonProgressService $progress): View
    {
        $user->load('instructorProfile');

        $details = match ($user->role) {
            UserRole::Student => $this->studentDetails($user, $progress),
            UserRole::Instructor => $this->instructorDetails($user),
            UserRole::Admin => [],
        };

        return view('admin.users.show', [
            'user' => $user,
            'isLastActiveAdmin' => $user->isAdmin() && $user->is_active
                && User::where('role', UserRole::Admin)->where('is_active', true)->count() <= 1,
            ...$details,
        ]);
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        $this->accounts->deactivate($request->user(), $user);

        return redirect()->route('admin.users.show', $user)
            ->with('success', $user->full_name.'\'s account was deactivated. They have been signed out and cannot log in.');
    }

    public function activate(User $user): RedirectResponse
    {
        $this->accounts->activate($user);

        return redirect()->route('admin.users.show', $user)
            ->with('success', $user->full_name.'\'s account is active again.');
    }

    /**
     * @return array<string, mixed>
     */
    private function studentDetails(User $student, LessonProgressService $progress): array
    {
        $enrollments = $student->enrollments()
            ->with(['course' => fn ($course) => $course->withCount('lessons')])
            ->latest('enrolled_at')
            ->get();

        $completedByCourse = $progress->completedCountsByCourse($student);

        return [
            'enrollments' => $enrollments,
            'progressByCourse' => $enrollments->mapWithKeys(fn (Enrollment $enrollment): array => [
                $enrollment->course_id => $progress->percentage($completedByCourse[$enrollment->course_id] ?? 0, $enrollment->course->lessons_count),
            ]),
            'facts' => [
                'Successful payments' => Payment::formatTaka((float) $student->payments()->where('status', Payment::STATUS_SUCCESS)->sum('amount')),
                'Assignments submitted' => $student->submissions()->count(),
                'Reviews written' => $student->reviews()->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function instructorDetails(User $instructor): array
    {
        return [
            'courses' => $instructor->courses()
                ->withCount(['lessons', 'enrollments'])
                ->withAvg('reviews', 'rating')
                ->latest('courses.id')
                ->get(),
        ];
    }
}
