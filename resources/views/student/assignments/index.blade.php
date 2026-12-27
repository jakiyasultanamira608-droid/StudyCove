<x-layouts.panel title="Assignments">
    <div class="card border-0">
        <div class="card-body p-0">
            @if ($assignments->isEmpty())
                <div class="text-center text-body-secondary p-5">
                    <i class="bi bi-clipboard fs-1 d-block mb-2"></i>
                    No assignments yet. Assignments from courses you have full access to will appear here.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-soft">
                        <thead>
                            <tr>
                                <th class="ps-4">Assignment</th>
                                <th>Due</th>
                                <th>Status</th>
                                <th>Grade</th>
                                <th class="pe-4"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assignments as $assignment)
                                @php
                                    $submission = $submissions->get($assignment->id);
                                    $lesson = $assignment->lesson;
                                @endphp
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold small">{{ $assignment->title }}</div>
                                        <div class="small text-body-secondary">{{ $lesson->course->title }} · {{ $lesson->title }}</div>
                                    </td>
                                    <td class="small text-nowrap">
                                        {{ $assignment->formattedDueDate() }}
                                        @if ($assignment->isOpen())
                                            <div class="text-body-secondary">{{ $assignment->due_date->diffForHumans() }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($submission?->isGraded())
                                            <span class="badge rounded-pill text-bg-success">Graded</span>
                                        @elseif ($submission)
                                            <span class="badge rounded-pill text-bg-primary">Submitted</span>
                                        @elseif ($assignment->isOpen())
                                            <span class="badge rounded-pill text-bg-warning">To do</span>
                                        @else
                                            <span class="badge rounded-pill text-bg-danger">Missed</span>
                                        @endif
                                    </td>
                                    <td class="small fw-semibold">{{ $submission?->isGraded() ? $submission->formattedGrade().' / 100' : '—' }}</td>
                                    <td class="text-end pe-4">
                                        <a href="{{ route('courses.lessons.show', [$lesson->course, $lesson]) }}#assignment-{{ $assignment->id }}"
                                           @class(['btn btn-sm', 'btn-dark' => $assignment->isOpen() && ! $submission, 'btn-light' => ! ($assignment->isOpen() && ! $submission)])>
                                            {{ $assignment->isOpen() && ! $submission ? 'Submit' : 'Open' }}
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

    <div class="mt-4">{{ $assignments->links() }}</div>
</x-layouts.panel>
