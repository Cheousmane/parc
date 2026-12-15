<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\DashboardCache;
use App\Models\EquipmentChange;
use App\Models\Item;
use App\Models\ItemAssignment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        $from = $request->from_date;
        $to = $request->to_date;

        $prevFrom = $request->prev_from_date;
        $prevTo = $request->prev_to_date;

        $cacheKey = DashboardCache::key(md5(implode('|', [$from, $to, $prevFrom, $prevTo])));

        $data = Cache::remember($cacheKey, 120, function () use ($from, $to, $prevFrom, $prevTo) {
            $currentTotal = EquipmentChange::when($from, fn($q) => $q->where('change_date', '>=', $from))
                ->when($to, fn($q) => $q->where('change_date', '<=', $to . ' 23:59:59'))
                ->count();

            $currentApproved = EquipmentChange::when($from, fn($q) => $q->where('change_date', '>=', $from))
                ->when($to, fn($q) => $q->where('change_date', '<=', $to . ' 23:59:59'))
                ->where('status', 'approved')
                ->count();

            $pendingTotal = EquipmentChange::where('status', 'pending')->count();

            $prevTotal = EquipmentChange::when($prevFrom, fn($q) => $q->where('change_date', '>=', $prevFrom))
                ->when($prevTo, fn($q) => $q->where('change_date', '<=', $prevTo . ' 23:59:59'))
                ->count();

            $chartData = EquipmentChange::when($from, fn($q) => $q->where('change_date', '>=', $from))
                ->when($to, fn($q) => $q->where('change_date', '<=', $to . ' 23:59:59'))
                ->selectRaw('equipment_type, COUNT(*) as count')
                ->groupBy('equipment_type')
                ->orderByDesc('count')
                ->pluck('count', 'equipment_type');

            $mostReplaced = $chartData->isNotEmpty()
                ? ['type' => $chartData->keys()->first(), 'count' => $chartData->first()]
                : ['type' => null, 'count' => 0];

            $recentChanges = EquipmentChange::orderByDesc('change_date')
                ->limit(5)
                ->get(['id', 'equipment_type', 'equipment_name', 'changed_by', 'change_date', 'status']);

            // --- Parc stock (unifié) ---
            $today = Carbon::today();
            $in30 = $today->copy()->addDays(30);

            $warrantyExpiring = Item::whereNotNull('warranty_expiry')
                ->whereDate('warranty_expiry', '>', $today)
                ->whereDate('warranty_expiry', '<=', $in30)
                ->count();

            $warrantyExpired = Item::whereNotNull('warranty_expiry')
                ->whereDate('warranty_expiry', '<', $today)
                ->whereNotIn('status', ['reforme', 'perdu'])
                ->count();

            $lowStock = Item::where('status', 'en_stock')
                ->where(function ($q) {
                    $q->where('quantity', '<=', 1)->orWhereNull('quantity');
                })
                ->count();

            $recentMovements = StockMovement::with('item:id,name,item_code')
                ->latest('movement_date')
                ->limit(5)
                ->get(['id', 'item_id', 'movement_type', 'quantity', 'movement_date', 'performed_by']);

            return [
                'total' => $currentTotal,
                'approved' => $currentApproved,
                'pending' => $pendingTotal,
                'prev_total' => $prevTotal,
                'chart_labels' => $chartData->keys()->toArray(),
                'chart_values' => $chartData->values()->toArray(),
                'most_replaced' => $mostReplaced,
                'recent_changes' => $recentChanges,
                // Stock unifié pour le dashboard pro
                'stock' => [
                    'total' => Item::count(),
                    'en_stock' => Item::where('status', 'en_stock')->count(),
                    'affecte' => ItemAssignment::whereNull('returned_at')->distinct()->count('item_id'),
                    'en_reparation' => Item::where('status', 'en_reparation')->count(),
                    'reforme' => Item::where('status', 'reforme')->count(),
                    'perdu' => Item::where('status', 'perdu')->count(),
                ],
                'alerts' => [
                    'warranty_expiring' => $warrantyExpiring,
                    'warranty_expired' => $warrantyExpired,
                    'low_stock' => $lowStock,
                ],
                'recent_movements' => $recentMovements,
            ];
        });

        return response()->json(['data' => $data]);
    }
}
