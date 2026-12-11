<?php

namespace App\Http\Requests;

use App\Models\Evaluation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBlindJudgmentRequest extends FormRequest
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
            'expert_category' => ['required', 'string', Rule::in(Evaluation::EXPERT_CATEGORIES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expert_category.required' => 'Pilih keputusan kategori kesiapan pakar terlebih dahulu.',
            'expert_category.in' => 'Kategori keputusan pakar tidak valid.',
        ];
    }
}
