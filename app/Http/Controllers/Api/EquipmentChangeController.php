<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EquipmentChange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class EquipmentChangeController extends Controller
{
    public function index(Request $request)
    {
        $query = EquipmentChange::query();

        if ($request->filled('equipment_type')) {
            $query->whereRaw('LOWER(equipment_type) = ?', [mb_strtolower($request->equipment_type)]);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from_date')) {
            $query->where('change_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->where('change_date', '<=', $request->to_date . ' 23:59:59');
        }
        if ($request->filled('search')) {
            $search = '%' . mb_strtolower($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(equipment_name) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(changed_by) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(serial_number) LIKE ?', [$search])
                  ->orWhereRaw('LOWER(location) LIKE ?', [$search]);
            });
        }

        $perPage = (int) $request->input('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 20;

        return response()->json([
            'data' => $query->orderBy('created_at', 'desc')->paginate($perPage)->through(function ($item) {
                return $item->append('photo_url');
            }),
        ]);
    }

    public function stats()
    {
        return response()->json([
            'data' => [
                'total' => EquipmentChange::count(),
                'pending' => EquipmentChange::where('status', 'pending')->count(),
                'approved' => EquipmentChange::where('status', 'approved')->count(),
                'rejected' => EquipmentChange::where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'equipment_type' => 'required|string|max:255',
            'equipment_name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'quantity' => 'nullable|integer|min:1',
            'previous_equipment_name' => 'nullable|string|max:255',
            'previous_serial_number' => 'nullable|string|max:255',
            'replacement_reason' => 'required|string',
            'change_date' => 'required|date',
            'changed_by' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('changements', 'public');
        }

        $change = EquipmentChange::create($data);

        return response()->json([
            'message' => 'Changement enregistré avec succès.',
            'data' => $change->append('photo_url'),
        ], 201);
    }

    public function show($id)
    {
        $change = EquipmentChange::find($id);

        if (!$change) {
            return response()->json(['message' => 'Changement non trouvé.'], 404);
        }

        return response()->json(['data' => $change->append('photo_url')]);
    }

    public function update(Request $request, $id)
    {
        $change = EquipmentChange::find($id);

        if (!$change) {
            return response()->json(['message' => 'Changement non trouvé.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'equipment_type' => 'sometimes|string|max:255',
            'equipment_name' => 'sometimes|string|max:255',
            'brand' => 'nullable|string|max:255',
            'model' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'quantity' => 'nullable|integer|min:1',
            'previous_equipment_name' => 'nullable|string|max:255',
            'previous_serial_number' => 'nullable|string|max:255',
            'replacement_reason' => 'sometimes|string',
            'change_date' => 'sometimes|date',
            'changed_by' => 'sometimes|string|max:255',
            'location' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();

        if ($request->hasFile('photo')) {
            if ($change->photo) {
                Storage::disk('public')->delete($change->photo);
            }
            $data['photo'] = $request->file('photo')->store('changements', 'public');
        }

        $change->update($data);

        return response()->json([
            'message' => 'Changement mis à jour avec succès.',
            'data' => $change->append('photo_url'),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $change = EquipmentChange::find($id);

        if (!$change) {
            return response()->json(['message' => 'Changement non trouvé.'], 404);
        }

        if ($change->photo) {
            Storage::disk('public')->delete($change->photo);
        }

        $change->delete();

        return response()->json(['message' => 'Changement supprimé avec succès.']);
    }

    public function validateChange(Request $request, $id)
    {
        $change = EquipmentChange::find($id);

        if (!$change) {
            return response()->json(['message' => 'Changement non trouvé.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:approved,rejected',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Ne jamais faire confiance au champ `user` envoyé par le client :
        // le validateur est toujours l'utilisateur authentifié en session.
        $change->update([
            'status' => $request->status,
            'validated_by' => $request->session()->get('auth_user', 'Système'),
            'validated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Changement ' . ($request->status === 'approved' ? 'approuvé' : 'rejeté') . ' avec succès.',
            'data' => $change->append('photo_url'),
        ]);
    }
}
