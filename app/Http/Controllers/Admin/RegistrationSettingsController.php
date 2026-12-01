<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Magasin;
use Illuminate\Http\Request;

class RegistrationSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.registration_settings', [
            'title' => 'Registration settings',
            'club' => Magasin::club(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'registration_season' => ['nullable', 'string', 'max:20'],
            'registration_opens_at' => ['nullable', 'date'],
            'registration_closes_at' => array_merge(['nullable', 'date'], $request->filled('registration_opens_at') ? ['after:registration_opens_at'] : []),
            'registration_closed_message' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['registration_open'] = $request->boolean('registration_open');

        Magasin::updateOrCreate(['id' => 1], $data);
        \Alert::add('success', 'Registration settings saved.')->flash();
        return redirect()->back();
    }

    /**
     * One-click open/close used by the dashboard. Opening "now" also clears a
     * schedule that would otherwise keep the form closed.
     */
    public function toggle()
    {
        $club = Magasin::club();
        $open = !$club->registrationIsOpen();

        $data = ['registration_open' => $open];
        if ($open) {
            if ($club->registration_opens_at && $club->registration_opens_at->isFuture()) {
                $data['registration_opens_at'] = null;
            }
            if ($club->registration_closes_at && $club->registration_closes_at->isPast()) {
                $data['registration_closes_at'] = null;
            }
        }
        Magasin::updateOrCreate(['id' => 1], $data);

        \Alert::add('success', $open ? 'Registrations are now OPEN.' : 'Registrations are now CLOSED.')->flash();
        return redirect()->back();
    }
}
