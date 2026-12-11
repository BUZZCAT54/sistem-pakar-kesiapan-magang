<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyEvidenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'score.required' => 'Skor rubrik wajib diisi.',
            'score.integer' => 'Skor rubrik harus berupa bilangan bulat.',
            'score.min' => 'Skor rubrik minimal 0.',
            'score.max' => 'Skor rubrik maksimal 100.',
        ];
    }
}
