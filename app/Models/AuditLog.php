<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AuditLog extends Model
{
    public const CLASSIFICATION_ACCOUNTS = 'accounts';

    public const CLASSIFICATION_ROLES_ACCESS = 'roles_access';

    public const CLASSIFICATION_DIRECTIONS = 'directions';

    public const CLASSIFICATION_CATEGORIES = 'categories';

    public const CLASSIFICATIONS = [
        self::CLASSIFICATION_ACCOUNTS => 'Comptes',
        self::CLASSIFICATION_ROLES_ACCESS => 'Rôles et accès',
        self::CLASSIFICATION_DIRECTIONS => 'Directions',
        self::CLASSIFICATION_CATEGORIES => 'Catégories',
    ];

    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'classification',
        'action',
        'entity_type',
        'entity_id',
        'description',
        'reason',
        'ip_address',
        'device_type',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (AuditLog $auditLog): void {
            throw new \LogicException('Les entrées du journal ne peuvent pas être modifiées.');
        });

        static::deleting(static function (AuditLog $auditLog): void {
            throw new \LogicException('Les entrées du journal ne peuvent pas être supprimées.');
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function securityReports(): HasMany
    {
        return $this->hasMany(SecurityReport::class);
    }
}
