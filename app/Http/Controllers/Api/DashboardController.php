<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DashboardStatsRequest;
use App\Services\DashboardService;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function stats(DashboardStatsRequest $request)
    {
        $data = $this->dashboardService->stats($request->validated());

        return response()->json(['data' => $data]);
    }
}
