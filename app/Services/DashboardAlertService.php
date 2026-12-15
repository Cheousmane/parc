<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\EquipmentChange;
use App\Models\Item;
use App\Models\StockMovement;
use Carbon\Carbon;

/**
 * Alertes et flux d'activité du dashboard.
 * Aucune donnée fictive : chaque alerte provient d'un enregistrement réel.
 */
class DashboardAlertService
{
    public function build(): array
    {
        $today = Carbon::today();
        $in30 = $today->copy()->addDays(30);

        $lowStockQuery = Item::query()
            ->where('status', 'en_stock')
            ->where(function ($q) {
                $q->where('quantity', '<=', 1)->orWhereNull('quantity');
            });

        $lowStockCount = (clone $lowStockQuery)->count();
        $lowStockItems = (clone $lowStockQuery)
            ->with('location:id,name')
            ->orderBy('quantity')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'item_code', 'name', 'quantity', 'location_id'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'item_code' => $item->item_code,
                'name' => $item->name,
                'quantity' => (int) ($item->quantity ?? 0),
                'location' => $item->location?->name,
            ])->all();

        $warrantyExpiringQuery = Item::query()
            ->whereNotNull('warranty_expiry')
            ->whereDate('warranty_expiry', '>', $today)
            ->whereDate('warranty_expiry', '<=', $in30)
            ->whereNotIn('status', ['reforme', 'perdu']);

        $warrantyExpiringCount = (clone $warrantyExpiringQuery)->count();
        $warrantyExpiringItems = (clone $warrantyExpiringQuery)
            ->with('location:id,name')
            ->orderBy('warranty_expiry')
            ->limit(10)
            ->get(['id', 'item_code', 'name', 'warranty_expiry', 'location_id'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'item_code' => $item->item_code,
                'name' => $item->name,
                'warranty_expiry' => optional($item->warranty_expiry)->toDateString(),
                'location' => $item->location?->name,
            ])->all();

        $warrantyExpiredQuery = Item::query()
            ->whereNotNull('warranty_expiry')
            ->whereDate('warranty_expiry', '<', $today)
            ->whereNotIn('status', ['reforme', 'perdu']);

        $warrantyExpiredCount = (clone $warrantyExpiredQuery)->count();
        $warrantyExpiredItems = (clone $warrantyExpiredQuery)
            ->with('location:id,name')
            ->orderByDesc('warranty_expiry')
            ->limit(10)
            ->get(['id', 'item_code', 'name', 'warranty_expiry', 'location_id'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'item_code' => $item->item_code,
                'name' => $item->name,
                'warranty_expiry' => optional($item->warranty_expiry)->toDateString(),
                'location' => $item->location?->name,
            ])->all();

        $inRepairQuery = Item::query()->where('status', 'en_reparation');
        $inRepairCount = (clone $inRepairQuery)->count();
        $inRepairItems = (clone $inRepairQuery)
            ->with('location:id,name')
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'item_code', 'name', 'location_id'])
            ->map(fn ($item) => [
                'id' => $item->id,
                'item_code' => $item->item_code,
                'name' => $item->name,
                'location' => $item->location?->name,
            ])->all();

        $pendingQuery = EquipmentChange::query()->where('status', 'pending');
        $pendingCount = (clone $pendingQuery)->count();
        $pendingChanges = (clone $pendingQuery)
            ->orderByDesc('change_date')
            ->limit(10)
            ->get(['id', 'equipment_type', 'equipment_name', 'changed_by', 'change_date', 'status'])
            ->map(fn ($change) => [
                'id' => $change->id,
                'equipment_type' => $change->equipment_type,
                'equipment_name' => $change->equipment_name,
                'changed_by' => $change->changed_by,
                'change_date' => optional($change->change_date)->toIso8601String(),
                'status' => $change->status,
            ])->all();

        // Aucun module maintenance n'existe encore dans le schéma actuel :
        // on ne fabrique aucune donnée, on expose un compteur nul explicite.
        $overdueCount = 0;
        $overdueItems = [];

        $recentMovements = StockMovement::with('item:id,name,item_code')
            ->latest('movement_date')
            ->limit(8)
            ->get(['id', 'item_id', 'movement_type', 'quantity', 'movement_date', 'performed_by'])
            ->map(fn ($movement) => [
                'id' => $movement->id,
                'item_id' => $movement->item_id,
                'item_name' => $movement->item?->name,
                'item_code' => $movement->item?->item_code,
                'movement_type' => $movement->movement_type,
                'quantity' => (int) ($movement->quantity ?? 1),
                'movement_date' => optional($movement->movement_date)->toIso8601String(),
                'performed_by' => $movement->performed_by,
                'target' => '/stock/mouvements',
            ])->all();

        $recentActivities = AuditLog::query()
            ->latest()
            ->limit(8)
            ->get(['id', 'auditable_type', 'auditable_id', 'event', 'performed_by', 'created_at'])
            ->map(function ($log) {
                $shortType = class_basename($log->auditable_type);
                $target = match ($shortType) {
                    'EquipmentChange' => '/changements',
                    'Item' => '/stock/items',
                    default => '/stock/audit',
                };

                return [
                    'id' => $log->id,
                    'auditable_type' => $shortType,
                    'auditable_id' => $log->auditable_id,
                    'event' => $log->event,
                    'performed_by' => $log->performed_by ?: 'Système',
                    'created_at' => optional($log->created_at)->toIso8601String(),
                    'target' => $target,
                ];
            })->all();

        return [
            'alerts' => [
                'warranty_expiring' => $warrantyExpiringCount,
                'warranty_expired' => $warrantyExpiredCount,
                'low_stock' => $lowStockCount,
                'in_repair' => $inRepairCount,
                'pending_changes' => $pendingCount,
                'overdue_interventions' => $overdueCount,
                'items' => [
                    'low_stock' => $lowStockItems,
                    'warranty_expiring' => $warrantyExpiringItems,
                    'warranty_expired' => $warrantyExpiredItems,
                    'in_repair' => $inRepairItems,
                    'pending_changes' => $pendingChanges,
                    'overdue_interventions' => $overdueItems,
                ],
            ],
            'pending_approvals' => $pendingChanges,
            'recent_movements' => $recentMovements,
            'recent_activities' => $recentActivities,
        ];
    }
}
