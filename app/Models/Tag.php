<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = ['tenant_id', 'name', 'slug', 'color', 'is_auto'];

    protected function casts(): array
    {
        return ['is_auto' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Tag $t): void {
            if (empty($t->slug)) {
                $t->slug = Str::slug($t->name);
            }
        });
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'customer_tags')->withTimestamps();
    }
}
