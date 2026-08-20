<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnalyticsVisitor extends Model
{
    use HasFactory;

    public const COOKIE_NAME = 'creativequad_visitor';

    protected $fillable = [
        'visitor_key',
        'session_id',
        'user_id',
        'landing_path',
        'landing_route_name',
        'last_path',
        'last_route_name',
        'ip_hash',
        'user_agent',
        'referrer',
        'page_views',
        'first_seen_at',
        'last_seen_at',
        'first_source',
        'first_medium',
        'first_campaign',
        'first_content',
        'first_term',
        'first_click_id',
        'first_referrer',
        'first_landing_url',
        'last_source',
        'last_medium',
        'last_campaign',
        'last_content',
        'last_term',
        'last_click_id',
        'last_referrer',
        'last_landing_url',
    ];

    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'page_views' => 'integer',
            'user_id' => 'integer',
        ];
    }
}
