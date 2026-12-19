<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'business_name',
        'owner_name',
        'phone',
        'business_address',
        'district',
        'operating_hours',
        'approval_status',
        'latitude',
        'longitude',
        'available_services',
        'service_prices',
        'product_prices',
        'shipping_rate_per_km',
        'courier_name',
        'courier_phone',
        'setup_completed_at',
    ];

    protected $attributes = [
        'approval_status' => 'pending',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    #[Scope]
    protected function availableForOrders(Builder $query): void
    {
        $query->where('approval_status', 'approved')
            ->whereNotNull('setup_completed_at')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude');
    }

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'available_services' => 'array',
            'service_prices' => 'array',
            'product_prices' => 'array',
            'shipping_rate_per_km' => 'integer',
            'setup_completed_at' => 'datetime',
        ];
    }
}
