<div class="card {{ $class ?? '' }}">
    @if (!empty($title))
        <div class="card-header">
            <h3>@if (!empty($icon))<i class="{{ $icon }}"></i> @endif{{ $title }}</h3>
        </div>
    @endif
    <div class="card-body">
        {{ $slot }}
    </div>
</div>
