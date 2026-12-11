<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateIndicatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'min_score' => ['required', 'integer', 'min:0', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],
            'accepted_evidence' => ['required', 'string', 'max:2000'],
        ];
    }
}
