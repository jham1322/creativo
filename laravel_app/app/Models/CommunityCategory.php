<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'description',
    'display_order',
    'is_active',
    'admin_only_posting',
])]
class CommunityCategory extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'admin_only_posting' => 'boolean',
        ];
    }

    public function threads(): HasMany
    {
        return $this->hasMany(CommunityThread::class, 'category_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
