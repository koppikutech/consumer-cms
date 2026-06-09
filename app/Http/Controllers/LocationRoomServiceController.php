<?php
// app/Http/Controllers/LocationRoomServiceController.php
namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\RoomServiceSpot;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LocationRoomServiceController extends Controller
{
    public function show(int $id): View
    {
        if (!auth()->user()->hasPermissionTo('View Location')) {
            abort('401', '401');
        }

        $location = Location::with(['serviceHours', 'roomServiceSpots' => function ($q) {
            $q->withTrashed()->orderBy('sort_order');
        }])->findOrFail($id);

        return view('admin.pages.location.room-service', compact('location'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        if (!auth()->user()->hasPermissionTo('Update Location')) {
            abort('401', '401');
        }

        $location = Location::findOrFail($id);

        $validated = $request->validate([
            'room_service_enabled' => 'sometimes|boolean',
            'room_service_hours'   => 'sometimes|array',
            'room_service_hours.*' => 'boolean',
        ]);

        $location->update([
            'room_service_enabled' => $request->boolean('room_service_enabled'),
            'room_service_hours'   => $validated['room_service_hours'] ?? [],
        ]);

        return redirect()
            ->route('admin.locations.room-service.show', $id)
            ->with('success', 'Room service settings saved.');
    }

    public function storeSpot(Request $request, int $id): JsonResponse
    {
        if (!auth()->user()->hasPermissionTo('Update Location')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $location = Location::findOrFail($id);

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
        ]);

        $sortOrder = $location->roomServiceSpots()->withTrashed()->max('sort_order') + 1;

        $spot = $location->roomServiceSpots()->create([
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? null,
            'sort_order'  => $sortOrder,
            'is_active'   => true,
        ]);

        return response()->json(['success' => true, 'spot' => $spot]);
    }

    public function updateSpot(Request $request, int $id, int $spotId): JsonResponse
    {
        if (!auth()->user()->hasPermissionTo('Update Location')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $spot = RoomServiceSpot::where('location_id', $id)->findOrFail($spotId);

        $validated = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'sometimes|nullable|string|max:255',
            'is_active'   => 'sometimes|boolean',
        ]);

        $spot->update($validated);

        return response()->json(['success' => true, 'spot' => $spot->fresh()]);
    }

    public function destroySpot(int $id, int $spotId): JsonResponse
    {
        if (!auth()->user()->hasPermissionTo('Update Location')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $spot = RoomServiceSpot::where('location_id', $id)->findOrFail($spotId);
        $spot->delete();

        return response()->json(['success' => true]);
    }

    public function reorderSpots(Request $request, int $id): JsonResponse
    {
        if (!auth()->user()->hasPermissionTo('Update Location')) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer',
        ]);

        // Verify all spot IDs belong to this location
        $locationSpotIds = RoomServiceSpot::where('location_id', $id)
            ->pluck('id')
            ->toArray();

        foreach ($validated['order'] as $spotId) {
            if (!in_array($spotId, $locationSpotIds)) {
                return response()->json(['success' => false, 'message' => 'Invalid spot IDs'], 422);
            }
        }

        foreach ($validated['order'] as $index => $spotId) {
            RoomServiceSpot::where('location_id', $id)
                ->where('id', $spotId)
                ->update(['sort_order' => $index]);
        }

        return response()->json(['success' => true]);
    }
}
