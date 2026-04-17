<?php

namespace App\Models;

use App\Services\TenantDatabaseManager;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// The Tenant model lives in the central database (inventory_db).
// It tracks which database belongs to each shop.
// Data tables (categories, products, sales, etc.) live in the tenant's own database.

class Tenant extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'slug', 'database', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Users (admin + staff) stay in the central DB — required for Sanctum auth.
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    // Generate the database name for this tenant's slug.
    // e.g. "ramesh-store" → "inventory_tenant_ramesh_store"
    public function getDatabaseName(): string
    {
        return TenantDatabaseManager::databaseName($this->slug);
    }
}
