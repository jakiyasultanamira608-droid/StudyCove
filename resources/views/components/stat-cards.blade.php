@props(['stats'])

{{-- Each stat: label, value, icon, and an optional hint line under the label. --}}
<div class="row g-3">
    @foreach ($stats as $stat)
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 stat-card h-100">
                <div class="card-body p-4">
                    <span class="stat-icon mb-3"><i class="bi {{ $stat['icon'] }}"></i></span>
                    <div class="stat-value mb-1">{{ $stat['value'] }}</div>
                    <div class="small text-body-secondary">{{ $stat['label'] }}</div>
                    @isset($stat['hint'])
                        <div class="small text-body-tertiary mt-1">{{ $stat['hint'] }}</div>
                    @endisset
                </div>
            </div>
        </div>
    @endforeach
</div>
