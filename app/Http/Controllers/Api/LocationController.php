<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $query = Location::query();
        if ($request->boolean('active_only')) {
            $query->active();
        }
        return response()->json([
            'data' => $query->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:' . implode(',', Location::types()),
            'building' => 'nullable|string|max:255',
            'floor' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $location = Location::create($validator->validated());

        return response()->json([
            'message' => 'Lieu créé avec succès.',
            'data' => $location,
        ], 201);
    }

    public function show($id)
    {
        $location = Location::find($id);
        if (!$location) {
            return response()->json(['message' => 'Lieu non trouvé.'], 404);
        }
        return response()->json(['data' => $location]);
    }

    public function update(Request $request, $id)
    {
        $location = Location::find($id);
        if (!$location) {
            return response()->json(['message' => 'Lieu non trouvé.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'type' => 'sometimes|string|in:' . implode(',', Location::types()),
            'building' => 'nullable|string|max:255',
            'floor' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $location->update($validator->validated());

        return response()->json([
            'message' => 'Lieu mis à jour avec succès.',
            'data' => $location,
        ]);
    }

    public function destroy($id)
    {
        $location = Location::find($id);
        if (!$location) {
            return response()->json(['message' => 'Lieu non trouvé.'], 404);
        }
        if ($location->items()->exists()) {
            return response()->json(['message' => 'Impossible de supprimer : des équipements sont liés à ce lieu.'], 409);
        }
        $location->delete();
        return response()->json(['message' => 'Lieu supprimé avec succès.']);
    }
}
