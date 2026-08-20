<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'disk',
    'path',
    'original_name',
    'mime_type',
    'file_size',
    'width',
    'height',
])]
class CommunityImage extends Model
{
    public function imageable(): MorphTo
    {
        return $this->morphTo();
    }
}
