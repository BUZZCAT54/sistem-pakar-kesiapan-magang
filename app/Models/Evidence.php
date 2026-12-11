<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evidence extends Model
{
    use HasFactory;

    protected $table = 'evidences';

    public const STATUS_BELUM_TERSEDIA = 'belum_tersedia';

    public const STATUS_BELUM_DIVERIFIKASI = 'belum_diverifikasi';

    public const STATUS_TERVERIFIKASI = 'terverifikasi';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_BELUM_TERSEDIA,
        self::STATUS_BELUM_DIVERIFIKASI,
        self::STATUS_TERVERIFIKASI,
    ];

    protected $fillable = [
        'user_id',
        'indicator_id',
        'file_path',
        'file_url',
        'original_filename',
        'mime_type',
        'file_size',
        'student_notes',
        'notes',
        'status',
        'score',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'score' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_TERVERIFIKASI => 'Terverifikasi',
            self::STATUS_BELUM_DIVERIFIKASI => 'Belum Diverifikasi',
            default => 'Belum Tersedia',
        };
    }
}
