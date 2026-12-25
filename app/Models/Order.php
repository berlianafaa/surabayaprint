<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'partner_profile_id',
    'partner_slug',
    'partner_name',
    'customer_name',
    'customer_address',
    'items',
    'additional_note',
    'subtotal',
    'delivery_fee',
    'delivery_person_name',
    'delivery_person_phone',
    'total',
    'status',
    'payment_status',
    'payment_method',
    'approved_at',
    'paid_at',
    'completed_at',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'items' => 'array',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function partnerProfile(): BelongsTo
    {
        return $this->belongsTo(PartnerProfile::class);
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->latest();
    }
}
