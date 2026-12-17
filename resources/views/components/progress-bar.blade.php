@props(['percent' => 0, 'label' => true])

<div {{ $attributes->merge(['class' => 'd-flex align-items-center gap-2']) }}>
    <div class="mini-progress flex-grow-1" role="progressbar" aria-label="Course progress"
         aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100">
        <span style="width: {{ $percent }}%"></span>
    </div>
    @if ($label)
        <span class="small fw-semibold text-nowrap">{{ $percent }}%</span>
    @endif
</div>
