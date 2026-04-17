<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    // All data models use the 'tenant' connection, which is pointed at the
    // current tenant's isolated database by EnsureUserHasTenant middleware.
    // No tenant_id needed — isolation is at the database level.
    use HasUuids;

    protected $connection = 'tenant';

    protected $fillable = ['name', 'description'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
