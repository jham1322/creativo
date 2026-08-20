<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'thread_id',
    'user_id',
    'author_name',
    'is_admin',
    'body',
    'edited_at',
])]
class CommunityReply extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(CommunityThread::class, 'thread_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function images(): MorphMany
    {
        return $this->morphMany(CommunityImage::class, 'imageable');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(CommunityReport::class, 'reportable');
    }

    public function authorLabel(): string
    {
        return $this->author_name ?: $this->user?->username ?: $this->user?->name ?: 'CreativeQuad Student';
    }
}
