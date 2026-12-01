@extends(backpack_view('blank'))

@section('header')
    <div class="container-fluid">
        <h2><span class="text-capitalize">Registration settings</span></h2>
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-8">
            @include('admin.partials.registration_status', ['club' => $club])

            @if ($errors->any())
                <div class="alert alert-danger pb-0">
                    <ul class="list-unstyled">
                        @foreach ($errors->all() as $error)
                            <li><i class="la la-info-circle"></i> {{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('registration-settings.update') }}">
                @csrf
                <div class="card">
                    <div class="card-body row">
                        <div class="form-group col-12">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="registration_open"
                                       name="registration_open" value="1"
                                       {{ old('registration_open', $club->registration_open) ? 'checked' : '' }}>
                                <label class="custom-control-label font-weight-bold" for="registration_open">
                                    Accept registrations
                                </label>
                            </div>
                            <small class="form-text text-muted">
                                Master switch. When on, the optional dates below can still delay opening or close automatically.
                            </small>
                        </div>

                        <div class="form-group col-md-4">
                            <label>Season</label>
                            <input type="text" name="registration_season" class="form-control"
                                   placeholder="{{ $club->currentSeason() }}"
                                   value="{{ old('registration_season', $club->registration_season) }}">
                            <small class="form-text text-muted">New registrations are filed under this season. Seat counts restart each season.</small>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Opens on (optional)</label>
                            <input type="datetime-local" name="registration_opens_at" class="form-control"
                                   value="{{ old('registration_opens_at', optional($club->registration_opens_at)->format('Y-m-d\TH:i')) }}">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Closes on (optional)</label>
                            <input type="datetime-local" name="registration_closes_at" class="form-control"
                                   value="{{ old('registration_closes_at', optional($club->registration_closes_at)->format('Y-m-d\TH:i')) }}">
                        </div>

                        <div class="form-group col-12">
                            <label>Message shown while registrations are closed</label>
                            <textarea name="registration_closed_message" rows="3" class="form-control"
                                      placeholder="e.g. Registrations for the new season open in September. Follow us on Facebook to be notified!">{{ old('registration_closed_message', $club->registration_closed_message) }}</textarea>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="la la-save"></i> Save settings</button>
                        <a href="{{ backpack_url('specialty') }}" class="btn btn-link"><i class="la la-shapes"></i> Manage specialties</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
