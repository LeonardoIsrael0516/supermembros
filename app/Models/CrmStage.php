<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmStage extends Model
{
    protected $fillable = ['board_id', 'name', 'color', 'position', 'auto_event'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function board(): BelongsTo
    {
        return $this->belongsTo(CrmBoard::class, 'board_id');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(CrmCard::class, 'stage_id')->orderBy('position');
    }
}
