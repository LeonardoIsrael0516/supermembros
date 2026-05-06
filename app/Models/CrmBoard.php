<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmBoard extends Model
{
    protected $fillable = ['tenant_id', 'name', 'position', 'product_id'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function stages(): HasMany
    {
        return $this->hasMany(CrmStage::class, 'board_id')->orderBy('position');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(CrmCard::class, 'board_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
