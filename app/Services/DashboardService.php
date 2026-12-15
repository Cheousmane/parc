<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Support\DashboardCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    public function __construct(
        private readonly DashboardKpiService $kpiService,
        private readonly DashboardChartService $chartService,
        private readonly DashboardAlertService $alertService,
    ) {
    }

    /**
     * Normalise et complète les filtres validés (période + périmètre).
     */
    public function resolveFilters(array $input): array
    {
        $from = !empty($input['from_date'])
            ? Carbon::parse($input['from_date'])->startOfDay()
            : Carbon::now()->startOfMonth();
        $to = !empty($input['to_date'])
            ? Carbon::parse($input['to_date'])->endOfDay()
            : Carbon::now()->endOfMonth();

        if ($to->lt($from)) {
            $fromStart = $to->copy()->startOfDay();
            $toEnd = $from->copy()->endOfDay();
            $from = $fromStart;
            $to = $toEnd;
        }

        if (!empty($input['prev_from_date'])) {
            $prevFrom = Carbon::parse($input['prev_from_date'])->startOfDay();
        } else {
            $days = $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1;
            $prevFrom = $from->copy()->subDays($days)->startOfDay();
        }

        if (!empty($input['prev_to_date'])) {
            $prevTo = Carbon::parse($input['prev_to_date'])->endOfDay();
        } else {
            $prevTo = $from->copy()->subDay()->endOfDay();
        }

        return [
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'prev_from_date' => $prevFrom->toDateString(),
            'prev_to_date' => $prevTo->toDateString(),
            'department_id' => !empty($input['department_id']) ? (int) $input['department_id'] : null,
            'category_id' => !empty($input['category_id']) ? (int) $input['category_id'] : null,
            'status' => !empty($input['status']) ? (string) $input['status'] : null,
            'from' => $from,
            'to' => $to,
            'prev_from' => $prevFrom,
            'prev_to' => $prevTo,
        ];
    }

    public function stats(array $input): array
    {
        $filters = $this->resolveFilters($input);

        $cachePayload = [
            'from' => $filters['from_date'],
            'to' => $filters['to_date'],
            'prev_from' => $filters['prev_from_date'],
            'prev_to' => $filters['prev_to_date'],
            'department_id' => $filters['department_id'],
            'category_id' => $filters['category_id'],
            'status' => $filters['status'],
        ];

        $cacheKey = DashboardCache::key(md5(json_encode($cachePayload)));

        return Cache::remember($cacheKey, 120, function () use ($filters) {
            $kpis = $this->kpiService->kpis($filters);
            $categories = $this->kpiService->categoryDistribution($filters);
            $departments = $this->kpiService->departmentDistribution($filters);
            $inactive = $this->kpiService->inactiveCounts();

            $movementEvolution = $this->chartService->movementEvolution(
                $filters,
                $filters['from'],
                $filters['to']
            );

            $changeActivity = $this->chartService->changeActivity(
                $filters,
                $filters['from'],
                $filters['to'],
                $filters['prev_from'],
                $filters['prev_to']
            );

            $alertsData = $this->alertService->build();
            $alerts = $alertsData['alerts'];

            $filterOptions = [
                'departments' => Location::query()
                    ->orderBy('name')
                    ->get(['id', 'name', 'type'])
                    ->map(fn ($location) => [
                        'value' => $location->id,
                        'label' => $location->name,
                        'type' => $location->type,
                    ])->all(),
                'categories' => Category::query()
                    ->orderBy('name')
                    ->get(['id', 'name'])
                    ->map(fn ($category) => [
                        'value' => $category->id,
                        'label' => $category->name,
                    ])->all(),
                'statuses' => collect(Item::statuses())
                    ->only(['en_stock', 'affecte', 'en_reparation'])
                    ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                    ->values()->all(),
            ];

            return [
                'meta' => [
                    'generated_at' => Carbon::now()->toIso8601String(),
                    'cache_version' => DashboardCache::version(),
                    'period' => [
                        'from_date' => $filters['from_date'],
                        'to_date' => $filters['to_date'],
                        'prev_from_date' => $filters['prev_from_date'],
                        'prev_to_date' => $filters['prev_to_date'],
                    ],
                    'note' => 'Les KPI de parc sont instantanés ; les séries historiques respectent la période.',
                ],
                'filters' => [
                    'applied' => [
                        'from_date' => $filters['from_date'],
                        'to_date' => $filters['to_date'],
                        'department_id' => $filters['department_id'],
                        'category_id' => $filters['category_id'],
                        'status' => $filters['status'],
                    ],
                    'options' => $filterOptions,
                ],
                'kpis' => $kpis,
                'asset_distribution' => $this->kpiService->assetDistribution($kpis),
                'category_distribution' => $categories,
                'department_distribution' => $departments,
                'movement_evolution' => $movementEvolution,
                'change_activity' => $changeActivity,
                'alerts' => $alerts,
                'pending_approvals' => $alertsData['pending_approvals'],
                'recent_movements' => $alertsData['recent_movements'],
                'recent_activities' => $alertsData['recent_activities'],

                // --- Alias de compatibilité (ancien contrat /api/dashboard/stats) ---
                'total' => $changeActivity['total'],
                'approved' => $changeActivity['approved'],
                'pending' => $changeActivity['pending_total'],
                'prev_total' => $changeActivity['prev_total'],
                'chart_labels' => $changeActivity['labels'],
                'chart_values' => $changeActivity['values'],
                'most_replaced' => $changeActivity['most_replaced'],
                'recent_changes' => $changeActivity['recent_changes'],
                'stock' => [
                    'total' => $kpis['total'],
                    'en_stock' => $kpis['available'],
                    'affecte' => $kpis['assigned'],
                    'en_reparation' => $kpis['maintenance'],
                    'reforme' => $inactive['reforme'],
                    'perdu' => $inactive['perdu'],
                ],
            ];
        });
    }
}
