<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class TenantDomain extends Model
{
    protected $fillable = ['tenant_id', 'domain', 'status', 'verified_at'];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public static function normalize(?string $domain): ?string
    {
        if ($domain === null) {
            return null;
        }

        $host = strtolower(trim($domain));
        if ($host === '') {
            return null;
        }

        $host = (string) preg_replace('#^https?://#', '', $host);
        $host = explode('/', $host)[0] ?? '';
        $host = rtrim(trim($host), '.');

        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        return $host !== '' ? $host : null;
    }

    public static function findTenantIdByHost(string $host): ?int
    {
        $normalized = self::normalize($host);
        $candidates = array_values(array_unique(array_filter([$host, $normalized])));

        $cacheKey = 'tenant_domain:' . md5(implode('|', $candidates));

        return Cache::remember($cacheKey, 300, function () use ($candidates) {
            $record = self::whereIn('domain', $candidates)
                ->where('status', 'active')
                ->first();

            return $record ? (int) $record->tenant_id : null;
        });
    }

    public static function forgetCache(string $domain): void
    {
        Cache::forget('tenant_domain:' . md5($domain));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
