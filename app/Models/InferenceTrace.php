<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InferenceTrace extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'evaluation_id',
        'rule_id',
        'matched_facts_json',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'matched_facts_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }
}
