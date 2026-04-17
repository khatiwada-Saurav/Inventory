<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Supplier::withCount('products')->orderBy('name');

        // ?paginate=1&per_page=N — opt-in pagination (default: return all, good for dropdowns)
        if ($request->boolean('paginate')) {
            $perPage = min($request->integer('per_page', 15), 100);
            return response()->json($query->paginate($perPage)->withQueryString());
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'           => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_number' => 'nullable|string|max:20',
            'address'        => 'nullable|string',
            'email'          => 'nullable|email|max:255',
        ]);

        $supplier = Supplier::create($request->only('name', 'contact_person', 'contact_number', 'address', 'email'));

        return response()->json($supplier, 201);
    }

    public function show(Supplier $supplier): JsonResponse
    {
        // Load the supplier's linked products
        return response()->json($supplier->load('products'));
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $request->validate([
            'name'           => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_number' => 'nullable|string|max:20',
            'address'        => 'nullable|string',
            'email'          => 'nullable|email|max:255',
        ]);

        $supplier->update($request->only('name', 'contact_person', 'contact_number', 'address', 'email'));

        return response()->json($supplier);
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        $supplier->delete();

        return response()->json(['message' => 'Supplier deleted successfully']);
    }
}
