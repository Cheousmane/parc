<?php

namespace App\Models;

use App\Support\DashboardCache;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => DashboardCache::invalidate());
        static::deleted(fn () => DashboardCache::invalidate());
    }

    protected $fillable = [
        'auditable_type',
        'auditable_id',
        'event',
        'old_values',
        'new_values',
        'performed_by',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'json',
            'new_values' => 'json',
        ];
    }

    public function auditable()
    {
        return $this->morphTo();
    }

    public static function log(
        Model $auditable,
        string $event,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $performedBy = null,
    ): self {
        return static::create([
            'auditable_type' => get_class($auditable),
            'auditable_id' => $auditable->getKey(),
            'event' => $event,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'performed_by' => $performedBy ?? (request()->hasSession() ? request()->session()->get('auth_user', 'Système') : 'Système'),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    public static function events(): array
    {
        return [
            'created',
            'updated',
            'deleted',
            'assigned',
            'unassigned',
            'status_changed',
            'movement',
        ];
    }
}
