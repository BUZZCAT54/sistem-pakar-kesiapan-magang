<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreSusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_MAHASISWA, User::ROLE_PENILAI) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'notes' => ['nullable', 'string', 'max:1000'],
        ];

        for ($i = 1; $i <= 10; $i++) {
            $rules["q{$i}"] = ['required', 'integer', 'min:1', 'max:5'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q*.required' => 'Seluruh 10 pernyataan SUS wajib diisi (skala 1–5).',
            'q*.min' => 'Skor SUS minimal 1.',
            'q*.max' => 'Skor SUS maksimal 5.',
        ];
    }
}
