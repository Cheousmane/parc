<?php

namespace App\Models;

use App\Support\DashboardCache;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected static function booted(): void
    {
        // Invalide uniquement le cache des stats dashboard après chaque mutation.
        static::saved(fn () => DashboardCache::invalidate());
        static::deleted(fn () => DashboardCache::invalidate());
    }
    protected $fillable = [
        'item_code',
        'serial_number',
        'name',
        'brand',
        'model',
        'category_id',
        'supplier_id',
        'location_id',
        'purchase_price',
        'purchase_date',
        'warranty_expiry',
        'quantity',
        'status',
        'notes',
        'photo',
    ];

    // `current_assignment` n'est plus ajouté systématiquement : il est
    // sérialisé uniquement lorsque la relation est eager-loadée, ce qui évite
    // une requête par équipement (N+1) sur les listes paginées.
    protected $appends = ['photo_url'];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'purchase_date' => 'date:Y-m-d',
            'warranty_expiry' => 'date:Y-m-d',
            'quantity' => 'integer',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function assignments()
    {
        return $this->hasMany(ItemAssignment::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function currentAssignment()
    {
        return $this->hasOne(ItemAssignment::class)->whereNull('returned_at')->latest('assigned_at');
    }

    /**
     * Toutes les affectations actives (une ligne peut être affectée en
     * plusieurs fois lors d'un transfert partiel).
     */
    public function activeAssignments()
    {
        return $this->hasMany(ItemAssignment::class)->whereNull('returned_at');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo) {
            return null;
        }
        return '/media/' . $this->photo;
    }

    public function getCurrentAssignmentAttribute()
    {
        if ($this->relationLoaded('currentAssignment')) {
            return $this->getRelation('currentAssignment');
        }

        return $this->currentAssignment()->first();
    }

    public function isAssigned(): bool
    {
        return $this->activeAssignments()->exists();
    }

    public function scopeByStatus($query, $status)
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $categoryId ? $query->where('category_id', $categoryId) : $query;
    }

    public function scopeSearch($query, $search)
    {
        if (empty($search)) return $query;
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('serial_number', 'like', "%{$search}%")
              ->orWhere('brand', 'like', "%{$search}%")
              ->orWhere('model', 'like', "%{$search}%")
              ->orWhere('item_code', 'like', "%{$search}%");
        });
    }

    public static function statuses(): array
    {
        return [
            'en_stock' => 'En stock',
            'affecte' => 'Affecté',
            'en_reparation' => 'En réparation',
            'reforme' => 'Réformé',
            'perdu' => 'Perdu',
        ];
    }
}
