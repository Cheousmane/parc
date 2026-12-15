<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport de Changement de Matériel Informatique Callme Mali</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #333;
            margin: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #2563eb;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 18px;
            color: #1e40af;
            margin: 0 0 5px 0;
            text-align: center;
        }
        .header p {
            font-size: 11px;
            color: #666;
            margin: 0;
            text-align: center;
        }
        .info-section {
            margin-bottom: 15px;
            font-size: 10px;
        }
        .info-section strong {
            color: #555;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        thead th {
            background-color: #2563eb;
            color: white;
            padding: 8px 6px;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
        }
        tbody td {
            padding: 6px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9px;
        }
        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }
        .status-pending {
            color: #d97706;
            font-weight: bold;
        }
        .status-approved {
            color: #059669;
            font-weight: bold;
        }
        .status-rejected {
            color: #dc2626;
            font-weight: bold;
        }
        .footer {
            position: fixed;
            bottom: 15px;
            left: 20px;
            right: 20px;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
            font-size: 9px;
            color: #999;
        }
        .footer .left {
            float: left;
        }
        .footer .right {
            float: right;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: bold;
        }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Rapport de Changement de Matériel Informatique Callme Mali</h1>
        <p>Généré le {{ now()->format('d/m/Y à H:i') }}</p>
    </div>

    <div class="info-section">
        <strong>Période :</strong>
        @if($fromDate && $toDate)
            Du {{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }} au {{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}
        @elseif($fromDate)
            À partir du {{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }}
        @elseif($toDate)
            Jusqu'au {{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}
        @else
            Toutes les dates
        @endif
        &nbsp;|&nbsp; <strong>Total lignes :</strong> {{ count($changes) }}
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Type</th>
                <th>Nom</th>
                <th style="text-align: center;">Nombre</th>
                <th>Motif</th>
                <th>Date</th>
                <th>Technicien</th>
                <th>Lieu</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            @forelse($changes as $item)
            <tr>
                <td>{{ $item->id }}</td>
                <td>{{ $item->equipment_type }}</td>
                <td>{{ $item->equipment_name }}</td>
                <td style="text-align: center;">{{ $item->quantity ?? 1 }}</td>
                <td>{{ $item->replacement_reason }}</td>
                <td>{{ $item->change_date->format('d/m/Y H:i') }}</td>
                <td>{{ $item->changed_by }}</td>
                <td>{{ $item->location ?? '-' }}</td>
                <td>
                    @if($item->status === 'pending')
                        <span class="status-pending">En attente</span>
                    @elseif($item->status === 'approved')
                        <span class="status-approved">Approuvé</span>
                    @else
                        <span class="status-rejected">Rejeté</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align: center; color: #999; padding: 20px;">
                    Aucun changement trouvé pour cette période.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <span class="left">Rapport de Changement de Matériel Informatique Callme Mali — {{ now()->format('d/m/Y') }}</span>
        <span class="right">Page {PAGE_NUM} / {PAGE_COUNT}</span>
    </div>
</body>
</html>
