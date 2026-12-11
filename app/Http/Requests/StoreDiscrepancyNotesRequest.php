<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDiscrepancyNotesRequest extends FormRequest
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
            'discrepancy_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'discrepancy_notes.required' => 'Catatan alasan ketidaksesuaian wajib diisi ketika keputusan berbeda dengan sistem.',
            'discrepancy_notes.min' => 'Catatan alasan minimal 5 karakter.',
        ];
    }
}
