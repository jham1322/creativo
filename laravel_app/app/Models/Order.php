<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'coupon_id',
        'course_slug',
        'course_name',
        'amount',
        'coupon_code',
        'discount_amount',
        'currency',
        'status',
        'payment_method',
        'xendit_reference',
        'invoice_url',
        'first_name',
        'last_name',
        'email',
        'username',
        'paid_at',
        'approved_at',
        'deleted_at',
        'source',
        'notes',
        'visitor_key',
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
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'approved_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }
}
