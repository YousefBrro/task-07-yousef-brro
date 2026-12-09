<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('doctor')?->user_id;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($userId)],
            'slot_duration' => ['sometimes', 'required', 'integer', 'min:10', 'max:120'],
            'bio' => ['nullable', 'string'],
            'specialty_ids' => ['sometimes', 'array', 'min:1'],
            'specialty_ids.*' => ['integer', 'exists:specialties,id'],
        ];
    }
}