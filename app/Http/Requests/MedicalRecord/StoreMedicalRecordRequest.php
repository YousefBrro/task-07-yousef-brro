<?php

namespace App\Http\Requests\MedicalRecord;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'diagnosis' => ['required', 'string'],
            'prescription' => ['nullable', 'string'],
            'procedures' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}