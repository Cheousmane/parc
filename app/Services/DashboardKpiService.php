<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Calcule les indicateurs instantanés du parc à partir des quantités réelles.
 *
 * Règles métier (source : Item, ItemAssignment, StockMovement) :
 * - Une ligne Item porte `quantity` = unités physiquement disponibles en stock.
 * - Une affectation active (returned_at = NULL) porte `quantity` = unités affectées.
 * - Une réparation en cours est suivie par les mouvements :
 *   somme(reparation) - somme(retour_reparation) par item.
 * - Les lignes au statut `reforme` ou `perdu` sont exclues du parc actif.
 * - Différents cas de lignes avec quantité 0 : disponibilité partielle, etc.
 *
 * Parc actif = unités disponibles + unités affectées + unités en maintenance.
 */
class DashboardKpiService
{
    /**
     * Expression SQL des unités disponibles pour une ligne active.
     */
    private function availableExpr(): string
    {
        return 'COALESCE(items.quantity, 1)';
    }

    private function assignedExpr(): string
    {
        return 'COALESCE(a.assigned_qty, 0)';
    }

    private function maintenanceExpr(): string
    {
        return "CASE
            WHEN COALESCE(r.repair_qty, 0) > 0 THEN COALESCE(r.repair_qty, 0)
            WHEN items.status = 'en_reparation' THEN 1
            ELSE 0
        END";
    }

    /**
     * Base SQL des lignes actives enrichies des quantités affectées / en réparation.
     */
    private function itemBaseQuery(array $filters)
    {
        $assignSub = DB::table('item_assignments')
            ->select('item_id', DB::raw('SUM(COALESCE(quantity, 1)) as assigned_qty'))
            ->whereNull('returned_at')
            ->groupBy('item_id');

        $repairSub = DB::table('stock_movements')
            ->select('item_id', DB::raw("SUM(CASE
                WHEN movement_type = 'reparation' THEN quantity
                WHEN movement_type = 'retour_reparation' THEN -quantity
                ELSE 0
            END) as repair_qty"))
            ->whereIn('movement_type', ['reparation', 'retour_reparation'])
            ->groupBy('item_id');

        $query = DB::table('items')
            ->leftJoinSub($assignSub, 'a', fn ($join) => $join->on('a.item_id', '=', 'items.id'))
            ->leftJoinSub($repairSub, 'r', fn ($join) => $join->on('r.item_id', '=', 'items.id'))
            ->whereNotIn('items.status', ['reforme', 'perdu']);

        if (!empty($filters['department_id'])) {
            $query->where('items.location_id', $filters['department_id']);
        }
        if (!empty($filters['category_id'])) {
            $query->where('items.category_id', $filters['category_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('items.status', $filters['status']);
        }

        return $query;
    }

    public function kpis(array $filters): array
    {
        $available = $this->availableExpr();
        $assigned = $this->assignedExpr();
        $maintenance = $this->maintenanceExpr();

        $row = $this->itemBaseQuery($filters)->selectRaw("
            COALESCE(SUM({$available}), 0) as available,
            COALESCE(SUM({$assigned}), 0) as assigned,
            COALESCE(SUM({$maintenance}), 0) as maintenance
        ")->first();

        $availableQty = (int) ($row->available ?? 0);
        $assignedQty = (int) ($row->assigned ?? 0);
        $maintenanceQty = (int) ($row->maintenance ?? 0);
        $total = $availableQty + $assignedQty + $maintenanceQty;

        return [
            'total' => $total,
            'available' => $availableQty,
            'assigned' => $assignedQty,
            'maintenance' => $maintenanceQty,
            'availability_rate' => $total > 0 ? round(($availableQty / $total) * 100, 1) : 0.0,
            'assignment_rate' => $total > 0 ? round(($assignedQty / $total) * 100, 1) : 0.0,
            'maintenance_rate' => $total > 0 ? round(($maintenanceQty / $total) * 100, 1) : 0.0,
            'source' => 'Parc actif · temps réel',
        ];
    }

    public function assetDistribution(array $kpis): array
    {
        return [
            ['key' => 'available', 'label' => 'Disponibles', 'value' => $kpis['available']],
            ['key' => 'assigned', 'label' => 'Affectés', 'value' => $kpis['assigned']],
            ['key' => 'maintenance', 'label' => 'En maintenance', 'value' => $kpis['maintenance']],
        ];
    }

    public function categoryDistribution(array $filters): array
    {
        $available = $this->availableExpr();
        $assigned = $this->assignedExpr();
        $maintenance = $this->maintenanceExpr();

        $rows = $this->itemBaseQuery($filters)
            ->join('categories', 'categories.id', '=', 'items.category_id')
            ->groupBy('categories.id', 'categories.name')
            ->selectRaw("
                categories.id as category_id,
                categories.name as name,
                SUM({$available}) + SUM({$assigned}) + SUM({$maintenance}) as value,
                SUM({$available}) as available,
                SUM({$assigned}) as assigned,
                SUM({$maintenance}) as maintenance
            ")
            ->orderByRaw('value DESC')
            ->get();

        return $rows->map(fn ($row) => [
            'category_id' => (int) $row->category_id,
            'name' => $row->name,
            'value' => (int) $row->value,
            'available' => (int) $row->available,
            'assigned' => (int) $row->assigned,
            'maintenance' => (int) $row->maintenance,
        ])->values()->all();
    }

    public function departmentDistribution(array $filters): array
    {
        $available = $this->availableExpr();
        $assigned = $this->assignedExpr();
        $maintenance = $this->maintenanceExpr();

        $rows = $this->itemBaseQuery($filters)
            ->leftJoin('locations', 'locations.id', '=', 'items.location_id')
            ->groupBy('locations.id', 'locations.name')
            ->selectRaw("
                locations.id as location_id,
                COALESCE(locations.name, 'Non localisé') as name,
                SUM({$available}) + SUM({$assigned}) + SUM({$maintenance}) as value,
                SUM({$available}) as available,
                SUM({$assigned}) as assigned,
                SUM({$maintenance}) as maintenance
            ")
            ->orderByRaw('value DESC')
            ->get();

        return $rows->map(fn ($row) => [
            'location_id' => $row->location_id !== null ? (int) $row->location_id : null,
            'name' => $row->name,
            'value' => (int) $row->value,
            'available' => (int) $row->available,
            'assigned' => (int) $row->assigned,
            'maintenance' => (int) $row->maintenance,
        ])->values()->all();
    }

    public function inactiveCounts(): array
    {
        $counts = DB::table('items')
            ->whereIn('status', ['reforme', 'perdu'])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'reforme' => (int) ($counts['reforme'] ?? 0),
            'perdu' => (int) ($counts['perdu'] ?? 0),
        ];
    }
}
