<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistrationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // only allow updates if the user is logged in
        return backpack_auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * Admins can register walk-in students, so documents are optional here.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'specialty_id' => 'required|exists:specialties,id',
            'status' => ['required', Rule::in(array_keys(Registration::STATUSES))],
            'season' => 'required|string|max:20',
            'student_full_name' => 'required|string|min:3|max:100',
            'student_birth_date' => 'required|date|before:today',
            'student_gender' => 'nullable|in:male,female',
            'student_school' => 'nullable|string|max:150',
            'student_photo' => $this->hasFile('student_photo') ? 'file|mimes:jpg,jpeg,png|max:1024' : 'nullable',
            'student_birth_certificate' => $this->hasFile('student_birth_certificate') ? 'file|mimes:pdf|max:2048' : 'nullable',
            'parent_full_name' => 'nullable|string|max:100',
            'parent_email' => 'nullable|email|max:150',
            'parent_phone_number' => 'nullable|string|max:20',
            'notes' => 'nullable|string|max:500',
            'admin_notes' => 'nullable|string|max:2000',
        ];
    }

    /**
     * Get the validation attributes that apply to the request.
     *
     * @return array
     */
    public function attributes()
    {
        return [
            //
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array
     */
    public function messages()
    {
        return [
            //
        ];
    }
}
