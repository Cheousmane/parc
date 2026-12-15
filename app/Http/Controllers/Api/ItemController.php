<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\ItemAssignment;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ItemController extends Controller
{
    private function getUser(Request $request): string
    {
        if ($request->hasSession() && $request->session()->has('auth_user')) {
            return $request->session()->get('auth_user');
        }
        return 'Système';
    }

    public function index(Request $request)
    {
        $query = Item::with(['category', 'supplier', 'location', 'currentAssignment']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $items = $query->orderBy('created_at', 'desc')->paginate(20);

        return response()->json(['data' => $items]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'item_code' => 'nullable|string|max:255|unique:items',
            'serial_number' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'location_id' => 'nullable|exists:locations,id',
            'purchase_date' => 'nullable|date',
            'quantity' => 'nullable|integer|min:1',
            'status' => 'sometimes|string|in:' . implode(',', array_keys(Item::statuses())),
            'notes' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('items', 'public');
        }

        $item = DB::transaction(function () use ($data, $request) {
            $item = Item::create($data);

            // Audit log
            AuditLog::log($item, 'created', null, $data, $this->getUser($request));

            // Créer mouvement d'entrée
            StockMovement::create([
                'item_id' => $item->id,
                'movement_type' => 'entree',
                'quantity' => $data['quantity'] ?? 1,
                'reason' => 'Création de l\'équipement',
                'to_location_id' => $data['location_id'] ?? null,
                'performed_by' => $this->getUser($request),
                'movement_date' => now(),
            ]);

            return $item;
        });

        return response()->json([
            'message' => 'Équipement créé avec succès.',
            'data' => $item->load(['category', 'supplier', 'location', 'currentAssignment']),
        ], 201);
    }

    public function show($id)
    {
        $item = Item::with([
            'category',
            'supplier',
            'location',
            'currentAssignment',
            'assignments' => fn($q) => $q->latest()->limit(10),
            'movements' => fn($q) => $q->latest()->limit(20),
        ])->find($id);

        if (!$item) {
            return response()->json(['message' => 'Équipement non trouvé.'], 404);
        }

        return response()->json(['data' => $item]);
    }

    public function update(Request $request, $id)
    {
        $item = Item::find($id);
        if (!$item) {
            return response()->json(['message' => 'Équipement non trouvé.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'item_code' => 'nullable|string|max:255|unique:items,item_code,' . $id,
            'serial_number' => 'nullable|string|max:255',
            'name' => 'sometimes|string|max:255',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'category_id' => 'sometimes|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'location_id' => 'nullable|exists:locations,id',
            'purchase_date' => 'nullable|date',
            'quantity' => 'nullable|integer|min:1',
            'status' => 'sometimes|string|in:' . implode(',', array_keys(Item::statuses())),
            'notes' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $oldValues = $item->toArray();
        $data = $validator->validated();

        if ($request->hasFile('photo')) {
            if ($item->photo) {
                Storage::disk('public')->delete($item->photo);
            }
            $data['photo'] = $request->file('photo')->store('items', 'public');
        }

        $item->update($data);

        AuditLog::log($item, 'updated', $oldValues, $item->fresh()->toArray(), $this->getUser($request));

        return response()->json([
            'message' => 'Équipement mis à jour avec succès.',
            'data' => $item->load(['category', 'supplier', 'location', 'currentAssignment']),
        ]);
    }

    public function destroy($id)
    {
        $item = Item::find($id);
        if (!$item) {
            return response()->json(['message' => 'Équipement non trouvé.'], 404);
        }

        DB::transaction(function () use ($item) {
            if ($item->photo) {
                Storage::disk('public')->delete($item->photo);
            }
            AuditLog::log($item, 'deleted', $item->toArray(), null);
            $item->delete();
        });

        return response()->json(['message' => 'Équipement supprimé avec succès.']);
    }

    // --- Mouvements de stock ---

    public function movement(Request $request, $id)
    {
        $item = Item::find($id);
        if (!$item) {
            return response()->json(['message' => 'Équipement non trouvé.'], 404);
        }

        $requestOrigin = $request->input('origin', 'stock');
        $movementType = $request->input('movement_type');

        // Seuls les mouvements qui consomment du stock ou une affectation sont
        // plafonnés par la quantité disponible. Les entrées et retours de
        // réparation ajoutent des unités et ne doivent pas être bloqués
        // (notamment quand le stock de la ligne est à 0).
        $availableQty = match ($movementType) {
            'sortie', 'reparation', 'reforme' => $requestOrigin === 'assigned'
                ? (int) $item->activeAssignments()->sum('quantity')
                : (int) ($item->quantity ?? 1),
            'retour', 'transfert' => $requestOrigin === 'assigned'
                ? (int) $item->activeAssignments()->sum('quantity')
                : null,
            default => null,
        };

        if ($availableQty !== null && $availableQty < 1) {
            return response()->json([
                'message' => $requestOrigin === 'assigned'
                    ? 'Aucune quantité affectée disponible pour cet équipement.'
                    : 'Aucune quantité en stock disponible pour cet équipement.',
            ], 422);
        }

        $quantityRule = 'nullable|integer|min:1' . ($availableQty !== null ? "|max:{$availableQty}" : '');

        $validator = Validator::make($request->all(), [
            'movement_type' => 'required|string|in:' . implode(',', array_keys(StockMovement::movementTypes())),
            'reason' => 'required|string',
            'reference_type' => 'nullable|string|max:255',
            'reference_number' => 'nullable|string|max:255',
            'from_location_id' => 'nullable|exists:locations,id',
            'to_location_id' => 'nullable|exists:locations,id',
            'from_assignee' => 'nullable|string|max:255',
            'to_assignee' => 'nullable|string|max:255',
            'movement_date' => 'required|date',
            'notes' => 'nullable|string',
            'origin' => 'required|string|in:stock,assigned',
            'quantity' => $quantityRule,
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        try {
            $movement = DB::transaction(function () use ($item, $data, $request) {
                $data['item_id'] = $item->id;
                $data['performed_by'] = $data['performed_by'] ?? $this->getUser($request);
                $data['movement_date'] = $data['movement_date'] ?? now();

                // Appliquer les règles métier selon le type de mouvement
                $this->applyMovementRules($item, $data, $request);

                // `origin` pilote les règles mais n'est pas une colonne du mouvement.
                unset($data['origin']);

                $movement = StockMovement::create($data);

            AuditLog::log($item, 'movement', null, [
                'movement_type' => $data['movement_type'],
                'movement_id' => $movement->id,
                'reason' => $data['reason'],
            ], $this->getUser($request));

            return $movement;
            });
        } catch (HttpException $e) {
            return response()->json(['message' => $e->getMessage()], $e->getStatusCode());
        }

        return response()->json([
            'message' => 'Mouvement enregistré avec succès.',
            'data' => $movement->load(['item', 'fromLocation', 'toLocation']),
        ], 201);
    }

    private function deductFromAssignment(Item $item, int $qty, $returnedAt = null): void
    {
        $remaining = $qty;
        $assignments = $item->activeAssignments()->orderByDesc('assigned_at')->get();

        if ($assignments->isEmpty()) {
            abort(422, 'L\'équipement n\'est pas affecté.');
        }

        foreach ($assignments as $assignment) {
            if ($remaining <= 0) {
                break;
            }

            $assignedQty = (int) ($assignment->quantity ?? 1);
            $take = min($assignedQty, $remaining);
            $remaining -= $take;

            if ($take >= $assignedQty) {
                $assignment->update(['returned_at' => $returnedAt ?? now()]);
            } else {
                $assignment->decrement('quantity', $take);
            }
        }

        if ($remaining > 0) {
            abort(422, 'La quantité affectée est insuffisante pour ce mouvement.');
        }
    }

    private function applyMovementRules(Item $item, array &$data, Request $request): void
    {
        $qty = (int) ($data['quantity'] ?? 1);
        $data['quantity'] = $qty;
        $origin = $data['origin'] ?? 'stock';

        switch ($data['movement_type']) {
            case 'sortie':
                if ($origin === 'assigned') {
                    abort(422, 'Une sortie de stock ne peut pas provenir d\'un équipement déjà affecté.');
                }
                if ($item->status !== 'en_stock') {
                    abort(422, 'Seul un équipement en stock peut être sorti.');
                }
                $remaining = ($item->quantity ?? 1) - $qty;
                $item->update([
                    'quantity' => max($remaining, 0),
                    'status' => $remaining > 0 ? 'en_stock' : (!empty($data['to_assignee']) ? 'affecte' : 'en_stock'),
                    'location_id' => $data['to_location_id'] ?? $item->location_id,
                ]);
                if (!empty($data['to_assignee'])) {
                    ItemAssignment::create([
                        'item_id' => $item->id,
                        'assigned_to_type' => $request->input('assignee_type', 'user'),
                        'assigned_to_id' => $data['to_assignee'],
                        'assigned_to_name' => $request->input('assignee_name', $data['to_assignee']),
                        'location_id' => $data['to_location_id'],
                        'assigned_at' => $data['movement_date'],
                        'assigned_by' => $this->getUser($request),
                        'quantity' => $qty,
                    ]);
                }
                break;

            case 'retour':
                if ($origin === 'stock') {
                    abort(422, 'Un retour ne peut pas provenir d\'un équipement en stock.');
                }
                $this->deductFromAssignment($item, $qty, $data['movement_date']);
                $item->increment('quantity', $qty);
                $item->refresh();
                $item->update([
                    'status' => $item->activeAssignments()->exists() ? 'affecte' : 'en_stock',
                    'location_id' => $data['to_location_id'] ?? $item->location_id,
                ]);
                break;

            case 'transfert':
                if ($origin === 'stock') {
                    abort(422, 'Un transfert ne peut pas provenir d\'un équipement en stock.');
                }
                if ($item->status !== 'affecte') {
                    abort(422, 'Seul un équipement affecté peut être transféré.');
                }
                $this->deductFromAssignment($item, $qty, $data['movement_date']);
                if (!empty($data['to_assignee'])) {
                    ItemAssignment::create([
                        'item_id' => $item->id,
                        'assigned_to_type' => $request->input('assignee_type', 'user'),
                        'assigned_to_id' => $data['to_assignee'],
                        'assigned_to_name' => $request->input('assignee_name', $data['to_assignee']),
                        'location_id' => $data['to_location_id'],
                        'assigned_at' => $data['movement_date'],
                        'assigned_by' => $this->getUser($request),
                        'quantity' => $qty,
                    ]);
                }
                if ($data['to_location_id'] ?? null) {
                    $item->update(['location_id' => $data['to_location_id']]);
                }
                break;

            case 'reparation':
                if (!in_array($item->status, ['en_stock', 'affecte'])) {
                    abort(422, 'L\'équipement doit être en stock ou affecté pour être envoyé en réparation.');
                }
                if ($origin === 'assigned') {
                    $this->deductFromAssignment($item, $qty, $data['movement_date']);
                } else {
                    $remaining = ($item->quantity ?? 1) - $qty;
                    $item->update([
                        'quantity' => max($remaining, 0),
                        'location_id' => $data['to_location_id'] ?? $item->location_id,
                    ]);
                }
                $item->refresh();
                // Ne basculer toute la ligne en réparation que si plus aucune
                // unité ne reste en stock ou affectée.
                if (($item->quantity ?? 0) <= 0 && !$item->activeAssignments()->exists()) {
                    $item->update(['status' => 'en_reparation']);
                }
                break;

            case 'retour_reparation':
                // Quantité encore « en réparation » (entrées en réparation moins
                // retours déjà enregistrés). Permet de gérer les réparations
                // partielles d'une ligne contenant plusieurs unités, tout en
                // refusant un retour sans réparation correspondante.
                $inRepair = (int) StockMovement::where('item_id', $item->id)
                    ->where('movement_type', 'reparation')
                    ->sum('quantity')
                    - (int) StockMovement::where('item_id', $item->id)
                    ->where('movement_type', 'retour_reparation')
                    ->sum('quantity');

                if ($item->status !== 'en_reparation' && $inRepair < $qty) {
                    abort(422, 'Aucune réparation en cours ne correspond à cette quantité.');
                }
                $item->increment('quantity', $qty);
                $item->refresh();
                $item->update([
                    'status' => $item->activeAssignments()->exists() ? 'affecte' : 'en_stock',
                    'location_id' => $data['to_location_id'] ?? $item->location_id,
                ]);
                break;

            case 'reforme':
                if ($item->status === 'reforme') {
                    abort(422, 'L\'équipement est déjà réformé.');
                }
                if ($origin === 'assigned') {
                    $this->deductFromAssignment($item, $qty, $data['movement_date']);
                } else {
                    $remaining = ($item->quantity ?? 1) - $qty;
                    $item->update(['quantity' => max($remaining, 0)]);
                }
                $item->refresh();
                // Idem : une réforme partielle ne doit pas marquer toute la
                // ligne comme réformée s'il reste du stock ou des affectations.
                if (($item->quantity ?? 0) <= 0 && !$item->activeAssignments()->exists()) {
                    $item->update(['status' => 'reforme']);
                }
                break;

            case 'entree':
                if ($origin === 'assigned') {
                    abort(422, 'Une entrée ne peut pas provenir d\'un équipement déjà affecté.');
                }
                if (!in_array($item->status, ['en_stock', 'reforme'])) {
                    abort(422, 'L\'équipement ne peut pas être réintégré dans cet état.');
                }
                $item->increment('quantity', $qty);
                $item->update([
                    'status' => 'en_stock',
                    'location_id' => $data['to_location_id'] ?? $item->location_id,
                ]);
                break;
        }
    }

    // --- Affectations ---

    public function assign(Request $request, $id)
    {
        $item = Item::find($id);
        if (!$item) {
            return response()->json(['message' => 'Équipement non trouvé.'], 404);
        }

        // Une quantité NULL correspond historiquement à une unité.
        $availableQty = (int) ($item->quantity ?? 1);

        if (!in_array($item->status, ['en_stock', 'affecte'])) {
            return response()->json(['message' => 'Cet équipement ne peut pas être affecté dans son état actuel.'], 409);
        }

        if ($availableQty < 1) {
            return response()->json(['message' => 'Aucune quantité en stock disponible pour cet équipement.'], 409);
        }

        $validator = Validator::make($request->all(), [
            'assigned_to_type' => 'required|string|in:' . implode(',', ItemAssignment::assigneeTypes()),
            'assigned_to_name' => 'required|string|max:255',
            'location_id' => 'nullable|exists:locations,id',
            'notes' => 'nullable|string',
            'quantity' => "nullable|integer|min:1|max:{$availableQty}",
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $qty = (int) ($request->quantity ?: 1);

        $assignment = DB::transaction(function () use ($item, $validator, $request, $qty) {
            $assignment = ItemAssignment::create([
                'item_id' => $item->id,
                'assigned_to_type' => $request->assigned_to_type,
                'assigned_to_id' => $request->assigned_to_name,
                'assigned_to_name' => $request->assigned_to_name,
                'location_id' => $request->location_id,
                'assigned_at' => now(),
                'assigned_by' => $this->getUser($request),
                'notes' => $request->notes,
                'quantity' => $qty,
            ]);

            $remaining = ($item->quantity ?? 1) - $qty;

            $item->update([
                'quantity' => $remaining,
                'status' => $remaining > 0 ? 'en_stock' : 'affecte',
                'location_id' => $request->location_id ?? $item->location_id,
            ]);

            AuditLog::log($item, 'assigned', null, $assignment->toArray(), $this->getUser($request));

            StockMovement::create([
                'item_id' => $item->id,
                'movement_type' => 'sortie',
                'quantity' => $qty,
                'reason' => 'Affectation à ' . $request->assigned_to_name,
                'to_assignee' => $request->assigned_to_name,
                'to_location_id' => $request->location_id,
                'performed_by' => $this->getUser($request),
                'movement_date' => now(),
            ]);

            return $assignment;
        });

        return response()->json([
            'message' => 'Équipement affecté avec succès.',
            'data' => $assignment->load('location'),
        ], 201);
    }

    public function release(Request $request, $id)
    {
        $item = Item::find($id);
        if (!$item) {
            return response()->json(['message' => 'Équipement non trouvé.'], 404);
        }

        $assignments = $item->activeAssignments()->orderByDesc('assigned_at')->get();
        if ($assignments->isEmpty()) {
            return response()->json(['message' => 'L\'équipement n\'est pas affecté.'], 409);
        }

        $user = $this->getUser($request);

        DB::transaction(function () use ($item, $assignments, $user) {
            $old = $assignments->map(fn ($a) => $a->toArray())->all();
            $returnQty = $assignments->sum(fn ($a) => (int) ($a->quantity ?? 1));

            foreach ($assignments as $assignment) {
                $assignment->update(['returned_at' => now()]);
            }

            $item->increment('quantity', $returnQty);
            $item->update(['status' => 'en_stock']);
            $item->refresh();

            AuditLog::log($item, 'unassigned', ['assignments' => $old], [
                'returned_quantity' => $returnQty,
            ], $user);

            StockMovement::create([
                'item_id' => $item->id,
                'movement_type' => 'retour',
                'quantity' => $returnQty,
                'reason' => 'Libération de l\'affectation',
                'from_assignee' => $assignments->pluck('assigned_to_name')->unique()->implode(', '),
                'performed_by' => $user,
                'movement_date' => now(),
            ]);
        });

        return response()->json(['message' => 'Affectation libérée avec succès.']);
    }

    // --- Export Excel ---

    public function exportCsv(Request $request)
    {
        if (!class_exists(\ZipArchive::class)) {
            return response()->json([
                'message' => "L'export Excel est indisponible : l'extension PHP « zip » (ZipArchive) n'est pas activée sur le serveur.",
            ], 503);
        }

        $query = Item::with(['category', 'supplier', 'location', 'currentAssignment']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $items = $query->orderBy('created_at', 'desc')->get();

        $path = storage_path('app/exports/equipements-' . now()->format('Y-m-d') . '-' . uniqid() . '.xlsx');

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $rows = $items->map(function ($item) {
            return [
                'Code' => $item->item_code,
                'Nom' => $item->name,
                'Catégorie' => $item->category?->name,
                'Marque' => $item->brand,
                'Modèle' => $item->model,
                'N° Série' => $item->serial_number,
                'Quantité' => $item->quantity ?? 1,
                'Statut' => $item->status,
                'Fournisseur' => $item->supplier?->name,
                'Lieu' => $item->location?->name,
                'Affecté à' => $item->currentAssignment?->assigned_to_name,
                "Date d'entrée" => $item->purchase_date,
                'Notes' => $item->notes,
            ];
        })->toArray();

        $writer = SimpleExcelWriter::create($path);
        $writer->addRows($rows);
        $writer->close();

        return response()->download($path)->deleteFileAfterSend(true);
    }

    // --- Dashboard / Statistiques ---

    public function stats()
    {
        $today = now()->toDateString();
        $in30 = now()->addDays(30)->toDateString();

        return response()->json([
            'data' => [
                'total' => Item::count(),
                'en_stock' => Item::where('status', 'en_stock')->count(),
                'affecte' => ItemAssignment::whereNull('returned_at')->distinct()->count('item_id'),
                'en_reparation' => Item::where('status', 'en_reparation')->count(),
                'reforme' => Item::where('status', 'reforme')->count(),
                'perdu' => Item::where('status', 'perdu')->count(),
                'by_category' => Item::selectRaw('category_id, count(*) as total')
                    ->groupBy('category_id')
                    ->with('category:id,name')
                    ->get(),
                'recent_movements' => StockMovement::with('item:id,name')
                    ->latest()
                    ->limit(10)
                    ->get(),
                'alerts' => [
                    'warranty_expiring' => Item::whereNotNull('warranty_expiry')
                        ->whereDate('warranty_expiry', '>', $today)
                        ->whereDate('warranty_expiry', '<=', $in30)->count(),
                    'warranty_expired' => Item::whereNotNull('warranty_expiry')
                        ->whereDate('warranty_expiry', '<', $today)
                        ->whereNotIn('status', ['reforme', 'perdu'])->count(),
                    'low_stock' => Item::where('status', 'en_stock')
                        ->where(function ($q) {
                            $q->where('quantity', '<=', 1)->orWhereNull('quantity');
                        })->count(),
                    'long_repair' => StockMovement::where('movement_type', 'reparation')
                        ->whereDate('movement_date', '<=', now()->subDays(15)->toDateString())
                        ->whereIn('item_id', Item::where('status', 'en_reparation')->pluck('id'))
                        ->count(),
                ],
            ],
        ]);
    }
}
