<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Category::withCount('products')->orderBy('name');

        if ($request->boolean('paginate')) {
            $perPage = min($request->integer('per_page', 15), 100);
            return response()->json($query->paginate($perPage)->withQueryString());
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            // Rule::unique(Category::class) uses the Category model's 'tenant' connection,
            // so uniqueness is checked within this tenant's own isolated database only.
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique(Category::class, 'name'),
            ],
            'description' => 'nullable|string',
        ]);

        $category = Category::create($request->only('name', 'description'));

        return response()->json($category, 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json($category->load('products'));
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique(Category::class, 'name')->ignore($category->id),
            ],
            'description' => 'nullable|string',
        ]);

        $category->update($request->only('name', 'description'));

        return response()->json($category);
    }

    public function destroy(Category $category): JsonResponse
    {
        $category->delete();

        return response()->json(['message' => 'Category deleted successfully']);
    }
}
