<?php

namespace App\Services;

use App\Models\EquipmentChange;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Séries historiques du dashboard : évolution des mouvements et activité
 * des changements matériels. Les requêtes respectent la période demandée.
 */
class DashboardChartService
{
    private const MOVEMENT_TYPES = ['entree', 'sortie', 'retour', 'transfert'];

    private const MONTH_LABELS = [
        1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin',
        7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.',
    ];

    /**
     * Évolution des entrées, sorties, retours et transferts sur la période.
     * Granularité journalière pour une période <= 31 jours, mensuelle sinon.
     */
    public function movementEvolution(array $filters, Carbon $from, Carbon $to): array
    {
        $days = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay());
        $granularity = $days <= 31 ? 'day' : 'month';

        $keys = [];
        $labels = [];

        $cursor = $granularity === 'day' ? $from->copy()->startOfDay() : $from->copy()->startOfMonth();
        $end = $to->copy()->startOfDay();

        if ($granularity === 'day') {
            while ($cursor->lte($end)) {
                $keys[] = $cursor->format('Y-m-d');
                $labels[] = $cursor->format('d/m');
                $cursor->addDay();
            }
        } else {
            $monthEnd = $to->copy()->startOfMonth();
            while ($cursor->lte($monthEnd)) {
                $keys[] = $cursor->format('Y-m');
                $labels[] = self::MONTH_LABELS[(int) $cursor->format('n')] . ' ' . $cursor->format('Y');
                $cursor->addMonth();
            }
        }

        $indexByKey = array_flip($keys);
        $datasets = [];
        foreach (self::MOVEMENT_TYPES as $type) {
            $datasets[$type] = array_fill(0, count($keys), 0);
        }

        $driver = DB::connection()->getDriverName();
        if ($granularity === 'day') {
            $expr = $driver === 'pgsql'
                ? "to_char(sm.movement_date, 'YYYY-MM-DD')"
                : "strftime('%Y-%m-%d', sm.movement_date)";
        } else {
            $expr = $driver === 'pgsql'
                ? "to_char(sm.movement_date, 'YYYY-MM')"
                : "strftime('%Y-%m', sm.movement_date)";
        }

        $rows = DB::table('stock_movements as sm')
            ->join('items', 'items.id', '=', 'sm.item_id')
            ->whereIn('sm.movement_type', self::MOVEMENT_TYPES)
            ->where('sm.movement_date', '>=', $from->copy()->startOfDay())
            ->where('sm.movement_date', '<=', $to->copy()->endOfDay())
            ->when(!empty($filters['department_id']), fn ($q) => $q->where('items.location_id', $filters['department_id']))
            ->when(!empty($filters['category_id']), fn ($q) => $q->where('items.category_id', $filters['category_id']))
            ->when(!empty($filters['status']), fn ($q) => $q->where('items.status', $filters['status']))
            ->selectRaw("{$expr} as bucket, sm.movement_type, SUM(sm.quantity) as total")
            ->groupByRaw("{$expr}, sm.movement_type")
            ->get();

        foreach ($rows as $row) {
            $index = $indexByKey[$row->bucket] ?? null;
            if ($index !== null && isset($datasets[$row->movement_type])) {
                $datasets[$row->movement_type][$index] = (int) $row->total;
            }
        }

        $totals = [];
        foreach (self::MOVEMENT_TYPES as $type) {
            $totals[$type] = array_sum($datasets[$type]);
        }

        return [
            'granularity' => $granularity,
            'labels' => $labels,
            'keys' => $keys,
            'datasets' => $datasets,
            'totals' => $totals,
        ];
    }

    /**
     * Statistiques des changements matériels sur la période et la période précédente.
     */
    public function changeActivity(array $filters, Carbon $from, Carbon $to, Carbon $prevFrom, Carbon $prevTo): array
    {
        $period = fn () => EquipmentChange::query()
            ->where('change_date', '>=', $from)
            ->where('change_date', '<=', $to);

        $total = $period()->count();
        $approved = $period()->where('status', 'approved')->count();
        $rejected = $period()->where('status', 'rejected')->count();
        $pendingInPeriod = $period()->where('status', 'pending')->count();
        $pendingTotal = EquipmentChange::where('status', 'pending')->count();

        $prevTotal = EquipmentChange::query()
            ->where('change_date', '>=', $prevFrom)
            ->where('change_date', '<=', $prevTo)
            ->count();

        $byType = $period()
            ->selectRaw('equipment_type, COUNT(*) as count')
            ->groupBy('equipment_type')
            ->orderByDesc('count')
            ->pluck('count', 'equipment_type');

        $mostReplaced = $byType->isNotEmpty()
            ? ['type' => $byType->keys()->first(), 'count' => (int) $byType->first()]
            : ['type' => null, 'count' => 0];

        $recentChanges = EquipmentChange::orderByDesc('change_date')
            ->limit(5)
            ->get(['id', 'equipment_type', 'equipment_name', 'changed_by', 'change_date', 'status']);

        return [
            'total' => $total,
            'approved' => $approved,
            'rejected' => $rejected,
            'pending_in_period' => $pendingInPeriod,
            'pending_total' => $pendingTotal,
            'prev_total' => $prevTotal,
            'labels' => $byType->keys()->map(fn ($v) => (string) $v)->values()->all(),
            'values' => $byType->values()->map(fn ($v) => (int) $v)->values()->all(),
            'by_status' => [
                'pending' => $pendingInPeriod,
                'approved' => $approved,
                'rejected' => $rejected,
            ],
            'most_replaced' => $mostReplaced,
            'recent_changes' => $recentChanges,
        ];
    }
}
