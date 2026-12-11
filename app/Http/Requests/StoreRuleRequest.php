<?php

namespace App\Http\Requests;

use App\Models\Rule as RuleModel;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRuleRequest extends FormRequest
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
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'version' => [$isUpdate ? 'nullable' : 'required', 'string', 'max:32'],
            'rule_code' => [$isUpdate ? 'nullable' : 'required', 'string', 'max:32'],
            'rule_type' => [$isUpdate ? 'nullable' : 'required', Rule::in(RuleModel::TYPES)],
            'priority' => ['required', 'integer', 'min:1', 'max:999'],
            'conclusion_category' => ['required', 'string', 'max:255'],
            'conclusion_detail' => ['nullable', 'string', 'max:255'],
            'teknis_op' => ['nullable', Rule::in(['eq', 'gte', 'lte'])],
            'teknis_val' => ['nullable', 'integer', 'min:0', 'max:10'],
            'nonteknis_op' => ['nullable', Rule::in(['eq', 'gte', 'lte'])],
            'nonteknis_val' => ['nullable', 'integer', 'min:0', 'max:10'],
            'indicator_code' => ['nullable', Rule::in(['K1', 'K2', 'K3', 'K4', 'K5'])],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildConditionJson(string $ruleType): array
    {
        return match ($ruleType) {
            RuleModel::TYPE_GATE => [
                'any_status_in' => ['belum_tersedia', 'belum_diverifikasi'],
            ],
            RuleModel::TYPE_RECOMMENDATION => [
                'all_verified' => true,
                'indicator_code' => (string) ($this->input('indicator_code') ?: 'K1'),
                'score_lt_min' => true,
            ],
            default => [
                'all_verified' => true,
                'teknis_failed' => [
                    'op' => (string) ($this->input('teknis_op') ?: 'eq'),
                    'value' => (int) ($this->input('teknis_val') ?? 0),
                ],
                'nonteknis_failed' => [
                    'op' => (string) ($this->input('nonteknis_op') ?: 'eq'),
                    'value' => (int) ($this->input('nonteknis_val') ?? 0),
                ],
            ],
        };
    }
}
