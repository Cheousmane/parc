<?php

namespace App\Models;

use App\Support\DashboardCache;
use Illuminate\Database\Eloquent\Model;

class ItemAssignment extends Model
{
    protected static function booted(): void
    {
        // Les affectations alimentent les compteurs du dashboard : invalider
        // uniquement le cache du dashboard.
        static::saved(fn () => DashboardCache::invalidate());
        static::deleted(fn () => DashboardCache::invalidate());
    }
    protected $fillable = [
        'item_id',
        'assigned_to_type',
        'assigned_to_id',
        'assigned_to_name',
        'location_id',
        'assigned_at',
        'returned_at',
        'notes',
        'assigned_by',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'returned_at' => 'datetime',
            'quantity' => 'integer',
        ];
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('returned_at');
    }

    public static function assigneeTypes(): array
    {
        return ['user', 'service', 'external'];
    }
}
