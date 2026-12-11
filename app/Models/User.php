<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_MAHASISWA = 'mahasiswa';

    public const ROLE_PENILAI = 'penilai';

    public const ROLE_PAKAR = 'pakar';

    public const ROLE_ADMIN = 'admin';

    /** @var list<string> */
    public const ROLES = [
        self::ROLE_MAHASISWA,
        self::ROLE_PENILAI,
        self::ROLE_PAKAR,
        self::ROLE_ADMIN,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'nim_nidn',
        'email',
        'password',
        'role',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function dashboardPath(): string
    {
        return match ($this->role) {
            self::ROLE_PENILAI => '/penilai/dashboard',
            self::ROLE_PAKAR => '/pakar/dashboard',
            self::ROLE_ADMIN => '/admin/dashboard',
            default => '/mahasiswa/dashboard',
        };
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_PENILAI => 'Penilai',
            self::ROLE_PAKAR => 'Pakar',
            self::ROLE_ADMIN => 'Admin',
            default => 'Mahasiswa',
        };
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(Evidence::class, 'user_id');
    }

    public function verifiedEvidences(): HasMany
    {
        return $this->hasMany(Evidence::class, 'verified_by');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'user_id');
    }

    public function expertValidations(): HasMany
    {
        return $this->hasMany(ExpertValidation::class, 'expert_id');
    }

    public function approvedRules(): HasMany
    {
        return $this->hasMany(Rule::class, 'approved_by_expert_id');
    }

    public function susResponse(): HasOne
    {
        return $this->hasOne(SusResponse::class, 'user_id');
    }

    public function hasResearchRecords(): bool
    {
        return $this->evidences()->exists()
            || $this->verifiedEvidences()->exists()
            || $this->evaluations()->exists()
            || $this->expertValidations()->exists()
            || $this->approvedRules()->exists()
            || $this->susResponse()->exists();
    }
}
