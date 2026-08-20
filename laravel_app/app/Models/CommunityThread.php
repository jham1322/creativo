<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'category_id',
    'user_id',
    'author_name',
    'is_admin',
    'title',
    'slug',
    'body',
    'is_pinned',
    'is_locked',
    'accepted_reply_id',
    'last_activity_at',
])]
class CommunityThread extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'is_pinned' => 'boolean',
            'is_locked' => 'boolean',
            'last_activity_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CommunityCategory::class, 'category_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(CommunityReply::class, 'thread_id');
    }

    public function acceptedReply(): BelongsTo
    {
        return $this->belongsTo(CommunityReply::class, 'accepted_reply_id');
    }

    public function images(): MorphMany
    {
        return $this->morphMany(CommunityImage::class, 'imageable');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(CommunityReport::class, 'reportable');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function authorLabel(): string
    {
        return $this->author_name ?: $this->user?->username ?: $this->user?->name ?: 'CreativeQuad Student';
    }
}
