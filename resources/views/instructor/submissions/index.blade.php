<x-layouts.panel title="Submissions">
    <ul class="nav pill-tabs mb-4">
        @foreach (['ungraded' => 'Waiting to be graded', 'graded' => 'Graded', 'all' => 'All'] as $value => $label)
            <li class="nav-item">
                <a href="{{ route('instructor.submissions.index', ['filter' => $value]) }}" @class(['nav-link', 'active' => $filter === $value])>
                    {{ $label }} <span class="opacity-75">({{ $counts[$value] }})</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card border-0">
        <div class="card-body p-0">
            @if ($submissions->isEmpty())
                <div class="text-center text-body-secondary p-5">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    {{ $filter === 'ungraded' ? 'Nothing is waiting to be graded.' : 'No submissions yet.' }}
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-soft">
                        <thead>
                            <tr>
                                <th class="ps-4">Student</th>
                                <th>Assignment</th>
                                <th>Submitted</th>
                                <th>Grade</th>
                                <th class="pe-4"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($submissions as $submission)
                                @php($course = $submission->assignment->lesson->course)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold small">{{ $submission->user->full_name }}</div>
                                        <div class="small text-body-secondary">{{ $submission->user->email }}</div>
                                    </td>
                                    <td>
                                        <div class="small fw-semibold">{{ $submission->assignment->title }}</div>
                                        <div class="small text-body-secondary">{{ $course->title }}</div>
                                    </td>
                                    <td class="small text-body-secondary text-nowrap">{{ $submission->submitted_at->format('j M Y, g:i A') }}</td>
                                    <td class="small fw-semibold">
                                        @if ($submission->isGraded())
                                            {{ $submission->formattedGrade() }} / 100
                                        @else
                                            <span class="badge rounded-pill text-bg-warning">Not graded</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('instructor.courses.assignments.show', [$course, $submission->assignment]) }}#submission-{{ $submission->id }}"
                                           @class(['btn btn-sm', 'btn-dark' => ! $submission->isGraded(), 'btn-light' => $submission->isGraded()])>
                                            {{ $submission->isGraded() ? 'View' : 'Grade' }}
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

    <div class="mt-4">{{ $submissions->links() }}</div>
</x-layouts.panel>
