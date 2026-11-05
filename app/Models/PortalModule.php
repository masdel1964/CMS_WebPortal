<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PortalModule extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean', 'installed_at' => 'datetime'];

    public static function available(string $code): bool
    {
        try { app(\App\Services\Modules\ModuleCatalog::class)->get($code); } catch (\Throwable) { return false; }
        return Schema::hasTable('portal_modules') && self::where('code', $code)->where('status', 'installed')->where('is_active', true)->exists();
    }
}
