<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SpecialtyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return backpack_auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'name' => 'required|string|min:2|max:100',
            'description' => 'nullable|string|max:1000',
            'icon' => 'nullable|string|max:60',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'min_age' => 'nullable|integer|min:3|max:99',
            'max_age' => 'nullable|integer|min:3|max:99' . ($this->filled('min_age') ? '|gte:min_age' : ''),
            'capacity' => 'nullable|integer|min:0|max:10000',
            'is_active' => 'boolean',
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
            'max_age.gte' => 'The maximum age must be greater than or equal to the minimum age.',
        ];
    }
}
