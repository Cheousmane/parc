<?php

namespace App\Http\Controllers;

use App\Models\EquipmentChange;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Spatie\SimpleExcel\SimpleExcelWriter;

class ReportController extends Controller
{
    private function getFilteredData(Request $request)
    {
        $query = EquipmentChange::query();

        if ($request->filled('from_date')) {
            $query->where('change_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->where('change_date', '<=', $request->to_date . ' 23:59:59');
        }
        if ($request->filled('equipment_type')) {
            // `ilike` est spécifique à PostgreSQL — `like` reste portable SQLite/MySQL/PgSQL
            // (recherche insensible à la casse via lower()).
            $query->whereRaw('LOWER(equipment_type) = ?', [mb_strtolower($request->equipment_type)]);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $query->orderBy('change_date', 'desc')->get();
    }

    public function exportPdf(Request $request)
    {
        $changes = $this->getFilteredData($request);
        $fromDate = $request->from_date;
        $toDate = $request->to_date;

        $pdf = Pdf::loadView('reports.equipment-pdf', compact('changes', 'fromDate', 'toDate'));
        $pdf->setPaper('A4', 'landscape');

        return $pdf->download('rapport-changements-' . now()->format('Y-m-d') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        if (!class_exists(\ZipArchive::class)) {
            return response()->json([
                'message' => "L'export Excel est indisponible : l'extension PHP « zip » (ZipArchive) n'est pas activée sur le serveur.",
            ], 503);
        }

        $changes = $this->getFilteredData($request);

        $rows = $changes->map(function ($item) {
            return [
                'ID' => $item->id,
                'Type' => $item->equipment_type,
                'Nom' => $item->equipment_name,
                'Nombre' => $item->quantity ?? 1,
                'Ancien N° Série' => $item->previous_serial_number,
                'Motif' => $item->replacement_reason,
                'Date Changement' => $item->change_date->format('d/m/Y H:i'),
                'Technicien' => $item->changed_by,
                'Lieu' => $item->location,
                'Statut' => $item->status,
                'Validé par' => $item->validated_by,
                'Validé le' => $item->validated_at ? $item->validated_at->format('d/m/Y H:i') : '',
            ];
        })->toArray();

        $path = storage_path('app/exports/rapport-changements-' . now()->format('Y-m-d') . '-' . uniqid() . '.xlsx');

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $writer = SimpleExcelWriter::create($path);
        $writer->addRows($rows);
        $writer->close();

        return response()->download($path)->deleteFileAfterSend(true);
    }

    public function exportCsv(Request $request)
    {
        $changes = $this->getFilteredData($request);

        $filename = 'rapport-changements-' . now()->format('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function () use ($changes) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF"); // BOM UTF-8

            // En-têtes
            fputcsv($handle, [
                'ID', 'Type', 'Nom',
                'Nombre', 'Ancien N° Série', 'Motif', 'Date Changement',
                'Technicien', 'Lieu', 'Notes', 'Statut', 'Validé par', 'Validé le',
            ], ';');

            foreach ($changes as $item) {
                fputcsv($handle, [
                    $item->id,
                    $item->equipment_type,
                    $item->equipment_name,
                    $item->quantity ?? 1,
                    $item->previous_serial_number,
                    $item->replacement_reason,
                    $item->change_date->format('d/m/Y H:i'),
                    $item->changed_by,
                    $item->location,
                    $item->notes,
                    $item->status,
                    $item->validated_by,
                    $item->validated_at ? $item->validated_at->format('d/m/Y H:i') : '',
                ], ';');
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
