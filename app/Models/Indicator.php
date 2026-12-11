<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indicator extends Model
{
    use HasFactory;

    public const CATEGORY_TEKNIS = 'teknis';

    public const CATEGORY_NONTEKNIS = 'nonteknis';

    protected $fillable = [
        'code',
        'name',
        'category',
        'min_score',
        'description',
        'accepted_evidence',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_score' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(Evidence::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }
}
