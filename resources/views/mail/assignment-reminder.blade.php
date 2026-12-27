<x-mail::message>
# Hi {{ $fullName }},

Your assignment **{{ $assignmentTitle }}** in **{{ $courseTitle }}** is due on **{{ $dueDate }}**, and you have not submitted it yet.

<x-mail::button :url="$lessonUrl" color="success">
Submit my work
</x-mail::button>

Submissions close at the due date.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
