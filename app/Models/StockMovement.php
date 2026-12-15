<?php

namespace App\Models;

use App\Support\DashboardCache;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected static function booted(): void
    {
        // Les mouvements alimentent les compteurs du dashboard : invalider
        // uniquement le cache du dashboard.
        static::saved(fn () => DashboardCache::invalidate());
        static::deleted(fn () => DashboardCache::invalidate());
    }
    protected $fillable = [
        'item_id',
        'movement_type',
        'quantity',
        'reason',
        'reference_type',
        'reference_number',
        'from_location_id',
        'to_location_id',
        'from_assignee',
        'to_assignee',
        'performed_by',
        'movement_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'movement_date' => 'datetime',
        ];
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function fromLocation()
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation()
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function scopeByType($query, $type)
    {
        return $type ? $query->where('movement_type', $type) : $query;
    }

    public function scopeByDateRange($query, $from, $to)
    {
        if ($from) $query->where('movement_date', '>=', $from);
        if ($to) $query->where('movement_date', '<=', $to . ' 23:59:59');
        return $query;
    }

    public static function movementTypes(): array
    {
        return [
            'entree' => 'Entrée en stock',
            'sortie' => 'Sortie de stock',
            'retour' => 'Retour en stock',
            'transfert' => 'Transfert',
            'reparation' => 'Envoi en réparation',
            'retour_reparation' => 'Retour de réparation',
            'reforme' => 'Réforme',
        ];
    }
}
