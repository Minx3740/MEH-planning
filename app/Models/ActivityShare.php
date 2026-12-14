<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ActivityShare extends Model
{
    use SoftDeletes;

    protected $hidden = [
        'public_token_hash',
        'public_token_encrypted',
    ];

    protected $fillable = [
        'created_by',
        'direction_id',
        'title',
        'scope_type',
        'public_token_hash',
        'public_token_encrypted',
        'start_at',
        'end_at',
        'duration_hours',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'duration_hours' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(
            Activity::class,
            'activity_share_activities',
            'share_id',
            'activity_id'
        )->withPivot('created_at');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(ShareInvitation::class, 'share_id');
    }

    public function visitors(): HasMany
    {
        return $this->hasMany(ShareVisitor::class, 'share_id');
    }
}
