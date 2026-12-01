@php
    $isOpen = $club->registrationIsOpen();
    if ($isOpen) {
        $detail = $club->registration_closes_at
            ? 'Closes automatically on ' . $club->registration_closes_at->format('d/m/Y \a\t H:i') . '.'
            : 'Parents can register right now.';
    } elseif ($club->registration_open && $club->registration_opens_at && $club->registration_opens_at->isFuture()) {
        $detail = 'Scheduled to open on ' . $club->registration_opens_at->format('d/m/Y \a\t H:i') . '.';
    } elseif ($club->registration_open && $club->registration_closes_at && $club->registration_closes_at->isPast()) {
        $detail = 'The closing date (' . $club->registration_closes_at->format('d/m/Y H:i') . ') has passed.';
    } else {
        $detail = 'The registration form shows a "closed" message.';
    }
@endphp
<div class="card border-0 shadow-sm mb-4" style="border-left: 6px solid {{ $isOpen ? '#16a34a' : '#dc2626' }} !important;">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
        <div class="mb-2 mb-md-0">
            <div class="text-muted small text-uppercase font-weight-bold">Registrations · season {{ $club->currentSeason() }}</div>
            <div class="h3 mb-1 {{ $isOpen ? 'text-success' : 'text-danger' }}">
                <i class="la {{ $isOpen ? 'la-door-open' : 'la-door-closed' }}"></i>
                {{ $isOpen ? 'Open' : 'Closed' }}
            </div>
            <div class="text-muted">{{ $detail }}</div>
        </div>
        <div>
            <form method="POST" action="{{ route('registration-settings.toggle') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-lg {{ $isOpen ? 'btn-outline-danger' : 'btn-success' }}">
                    <i class="la {{ $isOpen ? 'la-lock' : 'la-lock-open' }}"></i>
                    {{ $isOpen ? 'Close registrations now' : 'Open registrations now' }}
                </button>
            </form>
            @if(!request()->routeIs('registration-settings.edit'))
                <a href="{{ route('registration-settings.edit') }}" class="btn btn-lg btn-link">
                    <i class="la la-cog"></i> Schedule
                </a>
            @endif
        </div>
    </div>
</div>
