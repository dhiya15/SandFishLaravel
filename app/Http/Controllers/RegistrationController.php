<?php

namespace App\Http\Controllers;

use App\Models\Magasin;
use App\Models\Registration;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RegistrationController extends Controller
{
    /**
     * Everything the registration page needs: whether it is open and the specialties to choose from.
     */
    public function config()
    {
        $club = Magasin::club();
        $season = $club->currentSeason();

        $specialties = Specialty::active()->ordered()->get()->map(function (Specialty $specialty) use ($season) {
            $taken = $specialty->seatsTaken($season);
            $remaining = $specialty->capacity === null ? null : max(0, $specialty->capacity - $taken);
            return [
                'id' => $specialty->id,
                'name' => $specialty->name,
                'slug' => $specialty->slug,
                'description' => $specialty->description,
                'icon' => $specialty->icon,
                'color' => $specialty->color,
                'min_age' => $specialty->min_age,
                'max_age' => $specialty->max_age,
                'capacity' => $specialty->capacity,
                'taken' => $taken,
                'remaining' => $remaining,
                'is_full' => $remaining === 0,
            ];
        });

        return response()->json([
            'open' => $club->registrationIsOpen(),
            'season' => $season,
            'opens_at' => optional($club->registration_opens_at)->toIso8601String(),
            'closes_at' => optional($club->registration_closes_at)->toIso8601String(),
            'closed_message' => $club->registration_closed_message,
            'server_time' => now()->toIso8601String(),
            'specialties' => $specialties,
        ]);
    }

    public function store(Request $request)
    {
        $club = Magasin::club();
        if (!$club->registrationIsOpen()) {
            return $this->fail('Registrations are currently closed.', [], 403);
        }

        $validator = Validator::make($request->all(), [
            'specialty_id' => 'required|integer|exists:specialties,id',
            'student_full_name' => 'required|string|min:3|max:100',
            'student_birth_date' => 'required|date|before:today',
            'student_gender' => 'nullable|in:male,female',
            'student_school' => 'nullable|string|max:150',
            'student_photo' => 'required|file|mimes:jpg,jpeg,png|max:1024',
            'student_birth_certificate' => 'required|file|mimes:pdf|max:2048',
            'parent_full_name' => 'required|string|min:3|max:100',
            'parent_email' => 'required|email|max:150',
            'parent_phone_number' => ['required', 'regex:/^(00213|\+213|0)(5|6|7)[0-9]{8}$/'],
            'notes' => 'nullable|string|max:500',
            'accept_terms' => 'accepted',
        ], [
            'student_photo.max' => 'The photo must be smaller than 1 MB.',
            'student_photo.mimes' => 'The photo must be a JPG or PNG image.',
            'student_birth_certificate.max' => 'The birth certificate must be smaller than 2 MB.',
            'student_birth_certificate.mimes' => 'The birth certificate must be a PDF file.',
            'parent_phone_number.regex' => 'Please enter a valid Algerian mobile number.',
            'accept_terms.accepted' => 'Please confirm the declaration to continue.',
        ]);

        if ($validator->fails()) {
            return $this->fail('Please check the highlighted fields.', $validator->errors(), 422);
        }

        $season = $club->currentSeason();
        $name = trim(preg_replace('/\s+/', ' ', $request->input('student_full_name')));
        $birthDate = Carbon::parse($request->input('student_birth_date'))->toDateString();

        return DB::transaction(function () use ($request, $season, $name, $birthDate) {
            // Lock the specialty row so two parents cannot take the last seat at the same time.
            $specialty = Specialty::whereKey($request->input('specialty_id'))->lockForUpdate()->first();

            if (!$specialty->is_active) {
                return $this->fail('This specialty is not available.', ['specialty_id' => ['This specialty is not available.']], 422);
            }

            $age = Carbon::parse($birthDate)->age;
            if (!$specialty->acceptsAge($age)) {
                $message = "This specialty is for children aged {$specialty->ageRangeLabel()}.";
                return $this->fail($message, ['student_birth_date' => [$message]], 422);
            }

            if ($specialty->capacity !== null && $specialty->seatsTaken($season) >= $specialty->capacity) {
                $message = 'Sorry, this specialty is full for this season.';
                return $this->fail($message, ['specialty_id' => [$message]], 409);
            }

            $alreadyRegistered = Registration::where('season', $season)
                ->where('student_full_name', $name)
                ->whereDate('student_birth_date', $birthDate)
                ->where('status', '!=', Registration::STATUS_REFUSED)
                ->exists();
            if ($alreadyRegistered) {
                return $this->fail('This student is already registered for this season.', [], 409);
            }

            $registration = Registration::create([
                'specialty_id' => $specialty->id,
                'season' => $season,
                'student_full_name' => $name,
                'student_birth_date' => $birthDate,
                'student_gender' => $request->input('student_gender'),
                'student_school' => $request->input('student_school'),
                'student_photo' => $request->file('student_photo'),
                'student_birth_certificate' => $request->file('student_birth_certificate'),
                'parent_full_name' => trim($request->input('parent_full_name')),
                'parent_email' => strtolower(trim($request->input('parent_email'))),
                'parent_phone_number' => $request->input('parent_phone_number'),
                'notes' => $request->input('notes'),
            ]);

            return response()->json([
                'success' => true,
                'reference' => $registration->reference,
                'specialty' => $specialty->name,
                'message' => 'Registration received. We will contact you by email soon.',
            ], 201);
        });
    }

    private function fail($message, $errors = [], $status = 422)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
