@extends(backpack_view('blank'))

@php
    use App\Models\Magasin;
    use App\Models\Registration;
    use App\Models\Specialty;

    $club = Magasin::club();
    $season = $club->currentSeason();
    $counts = Registration::where('season', $season)
        ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
    $specialties = Specialty::ordered()->get();
    $statusIcons = [
        Registration::STATUS_PENDING => 'la-clock',
        Registration::STATUS_ACCEPTED => 'la-check-circle',
        Registration::STATUS_WAITLISTED => 'la-hourglass-half',
        Registration::STATUS_REFUSED => 'la-times-circle',
    ];
@endphp

@section('header')
    <div class="container-fluid">
        <h2>Dashboard</h2>
    </div>
@endsection

@section('content')
    @include('admin.partials.registration_status', ['club' => $club])

    <div class="row">
        @foreach(Registration::STATUSES as $status => $label)
            <div class="col-6 col-lg-3">
                <a href="{{ backpack_url('registration') }}?status={{ $status }}" class="text-decoration-none">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body d-flex align-items-center">
                            <i class="la {{ $statusIcons[$status] }} la-3x text-{{ Registration::STATUS_COLORS[$status] }} mr-3"></i>
                            <div>
                                <div class="h3 mb-0 text-dark">{{ $counts[$status] ?? 0 }}</div>
                                <div class="text-muted small text-uppercase">{{ $label }}</div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>Seats per specialty · {{ $season }}</strong>
            <span>
                <a href="{{ backpack_url('specialty/create') }}" class="btn btn-sm btn-primary"><i class="la la-plus"></i> Add specialty</a>
                <a href="{{ backpack_url('specialty') }}" class="btn btn-sm btn-link">Manage</a>
            </span>
        </div>
        <div class="card-body">
            @forelse($specialties as $specialty)
                @php
                    $taken = $specialty->seatsTaken($season);
                    $percent = $specialty->capacity ? min(100, round($taken / max(1, $specialty->capacity) * 100)) : 0;
                    $bar = $percent >= 100 ? 'bg-danger' : ($percent >= 80 ? 'bg-warning' : 'bg-success');
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between">
                        <a href="{{ backpack_url('registration') }}?specialty={{ $specialty->id }}" class="font-weight-bold">
                            <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $specialty->color ?: '#6366f1' }}"></span>
                            {{ $specialty->name }}
                            <small class="text-muted font-weight-normal">· {{ $specialty->ageRangeLabel() }}</small>
                            @unless($specialty->is_active)<span class="badge badge-secondary">Hidden</span>@endunless
                        </a>
                        <span class="text-muted">{{ $taken }} / {{ $specialty->capacity ?? '∞' }}</span>
                    </div>
                    @if($specialty->capacity)
                        <div class="progress" style="height:8px">
                            <div class="progress-bar {{ $bar }}" style="width: {{ $percent }}%"></div>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-muted mb-0">No specialties yet. <a href="{{ backpack_url('specialty/create') }}">Create the first one</a> so parents can register.</p>
            @endforelse
        </div>
    </div>
@endsection
