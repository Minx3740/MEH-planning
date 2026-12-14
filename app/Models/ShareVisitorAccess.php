<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShareVisitorAccess extends Model
{
    protected $hidden = [
        'token_hash',
    ];

    protected $fillable = [
        'share_visitor_id',
        'token_hash',
        'expires_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(ShareVisitor::class, 'share_visitor_id');
    }
}
