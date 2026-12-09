<?php

namespace App\Http\Requests\MedicalRecord;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'diagnosis' => ['sometimes', 'required', 'string'],
            'prescription' => ['nullable', 'string'],
            'procedures' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}