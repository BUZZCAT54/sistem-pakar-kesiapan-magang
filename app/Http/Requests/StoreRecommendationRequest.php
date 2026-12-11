<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreRecommendationRequest extends FormRequest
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
            'indicator_id' => ['required', 'exists:indicators,id'],
            'title' => ['required', 'string', 'max:255'],
            'action_steps' => ['required', 'string', 'max:5000'],
        ];
    }
}
