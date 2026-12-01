@php
    $currentSeason = \App\Models\Magasin::club()->currentSeason();
    $seasons = \App\Models\Registration::query()->whereNotNull('season')->distinct()->orderByDesc('season')->pluck('season')
        ->push($currentSeason)->unique()->sortDesc()->values();
    $specialties = \App\Models\Specialty::ordered()->pluck('name', 'id');
    $selectedSeason = request('season', $currentSeason);
@endphp
<form method="GET" action="{{ url($crud->route) }}" class="form-inline d-inline-flex flex-wrap align-items-center ml-2" style="gap:.5rem">
    <select name="season" class="form-control form-control-sm" onchange="this.form.submit()">
        @foreach($seasons as $season)
            <option value="{{ $season }}" @if($selectedSeason === $season) selected @endif>Season {{ $season }}</option>
        @endforeach
        <option value="all" @if($selectedSeason === 'all') selected @endif>All seasons</option>
    </select>
    <select name="specialty" class="form-control form-control-sm" onchange="this.form.submit()">
        <option value="">All specialties</option>
        @foreach($specialties as $id => $name)
            <option value="{{ $id }}" @if((string) request('specialty') === (string) $id) selected @endif>{{ $name }}</option>
        @endforeach
    </select>
    <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
        <option value="">All statuses</option>
        @foreach(\App\Models\Registration::STATUSES as $value => $label)
            <option value="{{ $value }}" @if(request('status') === $value) selected @endif>{{ $label }}</option>
        @endforeach
    </select>
    <a href="{{ route('registration.export', request()->only(['season', 'specialty', 'status'])) }}" class="btn btn-sm btn-outline-primary">
        <i class="la la-file-csv"></i> Export CSV
    </a>
</form>
