<?php

namespace App\Models;

use App\Exceptions\FrozenRuleVersionException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rule extends Model
{
    use HasFactory;

    public const TYPE_GATE = 'gate';

    public const TYPE_CATEGORY = 'category';

    public const TYPE_RECOMMENDATION = 'recommendation';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_GATE,
        self::TYPE_CATEGORY,
        self::TYPE_RECOMMENDATION,
    ];

    protected $fillable = [
        'rule_code',
        'version',
        'rule_type',
        'priority',
        'condition_json',
        'conclusion_category',
        'conclusion_detail',
        'is_active',
        'is_frozen',
        'frozen_at',
        'approved_by_expert_id',
        'expert_approval_notes',
        'expert_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'condition_json' => 'array',
            'is_active' => 'boolean',
            'is_frozen' => 'boolean',
            'frozen_at' => 'datetime',
            'expert_approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Rule $rule): void {
            if ((bool) $rule->getOriginal('is_frozen')) {
                throw new FrozenRuleVersionException($rule->version, $rule->rule_code);
            }
        });

        static::deleting(function (Rule $rule): void {
            if ((bool) $rule->getOriginal('is_frozen') || $rule->is_frozen) {
                throw new FrozenRuleVersionException($rule->version, $rule->rule_code);
            }
        });
    }

    public function approvedByExpert(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_expert_id');
    }

    public function inferenceTraces(): HasMany
    {
        return $this->hasMany(InferenceTrace::class);
    }
}
