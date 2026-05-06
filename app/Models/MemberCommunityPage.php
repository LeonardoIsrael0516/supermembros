<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MemberCommunityPage extends Model
{
    protected $fillable = ['product_id', 'title', 'icon', 'slug', 'banner', 'position', 'is_public_posting', 'is_default'];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_public_posting' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MemberCommunityPage $page): void {
            $base = $page->slug ?: Str::slug($page->title ?? '');
            if ($base === '') {
                $base = 'pagina';
            }
            $slug = $base;
            $i = 2;
            while (static::where('product_id', $page->product_id)->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$i;
                $i++;
            }
            $page->slug = $slug;
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(MemberCommunityPost::class, 'member_community_page_id')->latest();
    }
}
