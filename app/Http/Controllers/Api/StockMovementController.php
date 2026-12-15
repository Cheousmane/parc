<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Spatie\SimpleExcel\SimpleExcelWriter;

class StockMovementController extends Controller
{
    public function index(Request $request)
    {
        $query = StockMovement::with(['item:id,name,serial_number', 'fromLocation', 'toLocation']);

        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }
        if ($request->filled('item_id')) {
            $query->where('item_id', $request->item_id);
        }
        if ($request->filled('from_date')) {
            $query->where('movement_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->where('movement_date', '<=', $request->to_date . ' 23:59:59');
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('performed_by', 'like', "%{$search}%");
            });
        }

        $movements = $query->orderBy('movement_date', 'desc')->paginate(20);

        return response()->json(['data' => $movements]);
    }

    public function exportCsv(Request $request)
    {
        if (!class_exists(\ZipArchive::class)) {
            return response()->json([
                'message' => "L'export Excel est indisponible : l'extension PHP « zip » (ZipArchive) n'est pas activée sur le serveur.",
            ], 503);
        }

        $query = StockMovement::with(['item:id,name,serial_number', 'fromLocation', 'toLocation']);

        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }
        if ($request->filled('from_date')) {
            $query->where('movement_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->where('movement_date', '<=', $request->to_date . ' 23:59:59');
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('performed_by', 'like', "%{$search}%");
            });
        }

        $movements = $query->orderBy('movement_date', 'desc')->get();

        $path = storage_path('app/exports/mouvements-' . now()->format('Y-m-d') . '-' . uniqid() . '.xlsx');

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $rows = $movements->map(function ($m) {
            return [
                'Date' => $m->movement_date,
                'Type' => $m->movement_type,
                'Équipement' => $m->item?->name,
                'Quantité' => $m->quantity ?? 1,
                'Motif' => $m->reason,
                'Référence' => $m->reference_number,
                'De' => $m->fromLocation?->name ?? $m->from_assignee,
                'Vers' => $m->toLocation?->name ?? $m->to_assignee,
                'Par' => $m->performed_by,
                'Notes' => $m->notes,
            ];
        })->toArray();

        $writer = SimpleExcelWriter::create($path);
        $writer->addRows($rows);
        $writer->close();

        return response()->download($path)->deleteFileAfterSend(true);
    }

    public function show($id)
    {
        $movement = StockMovement::with(['item', 'fromLocation', 'toLocation'])->find($id);
        if (!$movement) {
            return response()->json(['message' => 'Mouvement non trouvé.'], 404);
        }
        return response()->json(['data' => $movement]);
    }
}
