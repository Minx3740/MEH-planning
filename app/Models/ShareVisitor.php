<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShareVisitor extends Model
{
    protected $hidden = [
        'verification_token_hash',
    ];

    protected $fillable = [
        'share_id',
        'name',
        'pending_name',
        'email',
        'verification_token_hash',
        'verification_expires_at',
        'email_verified_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'verification_expires_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function share(): BelongsTo
    {
        return $this->belongsTo(ActivityShare::class, 'share_id');
    }

    public function accesses(): HasMany
    {
        return $this->hasMany(ShareVisitorAccess::class);
    }
}
