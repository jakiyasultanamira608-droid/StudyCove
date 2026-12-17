<x-layouts.panel title="Courses">
    <ul class="nav pill-tabs mb-4">
        @foreach (['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label)
            <li class="nav-item">
                <a href="{{ route('admin.courses.index', ['status' => $value]) }}" @class(['nav-link', 'active' => $status === $value])>
                    {{ $label }} <span class="opacity-75">({{ $counts[$value] ?? 0 }})</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card border-0">
        <div class="card-body p-0">
            @if ($courses->isEmpty())
                <div class="text-center text-body-secondary p-5">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    {{ $status === 'pending' ? 'No courses are waiting for review.' : 'No '.$status.' courses.' }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-soft">
                        <thead>
                            <tr>
                                <th class="ps-4">Course</th>
                                <th>Instructor</th>
                                <th class="text-center">Lessons</th>
                                <th>Price</th>
                                <th class="pe-4"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($courses as $course)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold">{{ $course->title }}</div>
                                        <div class="small text-body-secondary">{{ $course->course_code }} · {{ $course->category->name }}</div>
                                    </td>
                                    <td class="small">{{ $course->instructor->full_name }}</td>
                                    <td class="text-center">{{ $course->lessons_count }}</td>
                                    <td class="small fw-semibold">{{ $course->formattedPrice() }}</td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('admin.courses.show', $course) }}" @class(['btn btn-sm', 'btn-dark' => $course->isPending(), 'btn-light' => ! $course->isPending()])>
                                            {{ $course->isPending() ? 'Review' : 'View' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="mt-4">{{ $courses->links() }}</div>
</x-layouts.panel>
