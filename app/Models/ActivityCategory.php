<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivityCategory extends Model
{
    protected $fillable = [
        'direction_id',
        'name',
        'description',
        'color',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Direction propriétaire de la catégorie.
     * NULL signifie que la catégorie est globale.
     */
    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    /**
     * Activités associées à cette catégorie.
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class, 'category_id');
    }

    /**
     * Vérifie si la catégorie est globale.
     */
    public function isGlobal(): bool
    {
        return $this->direction_id === null;
    }
}
