<?php

namespace App\Models;

use App\Support\DashboardCache;
use Illuminate\Database\Eloquent\Model;

class EquipmentChange extends Model
{
    protected $table = 'equipment_changes';

    protected static function booted(): void
    {
        // Le dashboard met ses stats en cache : toute mutation doit l'invalider
        // sinon les compteurs (dont "en attente") restent figés jusqu'à expiration.
        static::saved(fn () => DashboardCache::invalidate());
        static::deleted(fn () => DashboardCache::invalidate());
    }

    protected $fillable = [
        'equipment_type',
        'equipment_name',
        'brand',
        'model',
        'serial_number',
        'quantity',
        'previous_equipment_name',
        'previous_serial_number',
        'replacement_reason',
        'change_date',
        'changed_by',
        'location',
        'notes',
        'photo',
        'status',
        'validated_by',
        'validated_at',
    ];

    protected $appends = ['photo_url'];

    protected $casts = [
        'change_date' => 'datetime',
        'validated_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo) {
            return null;
        }
        return '/media/' . $this->photo;
    }

    public function scopeFilterByType($query, $type)
    {
        return $type ? $query->where('equipment_type', $type) : $query;
    }

    public function scopeFilterByStatus($query, $status)
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeFilterByDateRange($query, $from, $to)
    {
        if ($from) $query->where('change_date', '>=', $from);
        if ($to) $query->where('change_date', '<=', $to);
        return $query;
    }

    public static function types(): array
    {
        return ['clavier', 'souris', 'écran', 'imprimante', 'connecteurs', 'casque', 'autre'];
    }

    public static function reasons(): array
    {
        return ['défaut', 'usure', 'besoin nouveau', 'autre'];
    }

    public static function statuses(): array
    {
        return ['pending', 'approved', 'rejected'];
    }
}
