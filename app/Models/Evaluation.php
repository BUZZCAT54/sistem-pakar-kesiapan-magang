<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    use HasFactory;

    public const CATEGORY_BELUM_DAPAT_DINILAI = 'Belum Dapat Dinilai';

    public const CATEGORY_SIAP_MAGANG = 'Siap Magang';

    public const CATEGORY_SIAP_BERSYARAT = 'Siap Bersyarat';

    public const CATEGORY_BELUM_SIAP_MAGANG = 'Belum Siap Magang';

    /** @var list<string> */
    public const EXPERT_CATEGORIES = [
        self::CATEGORY_SIAP_MAGANG,
        self::CATEGORY_SIAP_BERSYARAT,
        self::CATEGORY_BELUM_SIAP_MAGANG,
    ];

    public $timestamps = false;

    protected $fillable = [
        'case_id',
        'user_id',
        'rule_version',
        'final_category',
        'final_detail',
        'evidence_snapshot_json',
        'is_latest',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'evidence_snapshot_json' => 'array',
            'is_latest' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function traces(): HasMany
    {
        return $this->hasMany(InferenceTrace::class);
    }

    public function expertValidations(): HasMany
    {
        return $this->hasMany(ExpertValidation::class);
    }
}
