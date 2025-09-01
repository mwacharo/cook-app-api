<?php

namespace App\Http\Controllers;

use App\Models\ServiceType;
use App\Http\Requests\StoreServiceTypeRequest;
use App\Http\Requests\UpdateServiceTypeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ServiceType::query();

        // Filter by active status
        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Order results
        $query->ordered();

        // Pagination
        $perPage = $request->get('per_page', 15);
        $serviceTypes = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $serviceTypes,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreServiceTypeRequest $request): JsonResponse
    {
        $serviceType = ServiceType::create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Service type created successfully',
            'data' => $serviceType,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ServiceType $serviceType): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $serviceType,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateServiceTypeRequest $request, ServiceType $serviceType): JsonResponse
    {
        $serviceType->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Service type updated successfully',
            'data' => $serviceType->fresh(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ServiceType $serviceType): JsonResponse
    {
        // Check if service type has associated services
        if ($serviceType->services()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete service type with associated services',
            ], 422);
        }

        $serviceType->delete();

        return response()->json([
            'success' => true,
            'message' => 'Service type deleted successfully',
        ]);
    }

    /**
     * Get active service types for public listing.
     */
    public function active(): JsonResponse
    {
        $serviceTypes = ServiceType::active()->ordered()->get();

        return response()->json([
            'success' => true,
            'data' => $serviceTypes,
        ]);
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus(ServiceType $serviceType): JsonResponse
    {
        $serviceType->update([
            'is_active' => !$serviceType->is_active
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Service type status updated successfully',
            'data' => $serviceType->fresh(),
        ]);
    }
}