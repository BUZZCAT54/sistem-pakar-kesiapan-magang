<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpertValidation extends Model
{
    use HasFactory;

    public const STATUS_PENDING_NOTES = 'pending_discrepancy_notes';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'evaluation_id',
        'expert_id',
        'expert_category',
        'is_expert_locked',
        'discrepancy_notes',
        'validation_status',
    ];

    protected function casts(): array
    {
        return [
            'is_expert_locked' => 'boolean',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function expert(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expert_id');
    }
}
