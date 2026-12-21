<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'categories' => CategoryResource::collection($request->user()->categories()->get()),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:64'],
            'name_en' => ['nullable', 'string', 'max:64'],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'color' => ['nullable', 'string', 'max:16'],
            'icon' => ['nullable', 'string', 'max:24'],
        ]);

        $category = $request->user()->categories()->create([
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?: $data['name_ar'],
            'type' => $data['type'],
            'color' => $data['color'] ?: '#2DD4BF',
            'icon' => $data['icon'] ?: 'tag',
            'sort_order' => (int) $request->user()->categories()->max('sort_order') + 1,
        ]);

        return response()->json(['category' => new CategoryResource($category)], 201);
    }

    public function update(Request $request, Category $category)
    {
        abort_if($category->user_id !== $request->user()->id, 404);

        $data = $request->validate([
            'name_ar' => ['sometimes', 'string', 'max:64'],
            'name_en' => ['sometimes', 'string', 'max:64'],
            'color' => ['sometimes', 'string', 'max:16'],
            'icon' => ['sometimes', 'string', 'max:24'],
        ]);

        $category->update($data);

        return response()->json(['category' => new CategoryResource($category->refresh())]);
    }

    public function destroy(Request $request, Category $category)
    {
        abort_if($category->user_id !== $request->user()->id, 404);

        if ($category->transactions()->exists()) {
            return response()->json(['message' => __('categories.in_use')], 422);
        }

        $category->delete();

        return response()->json(['message' => 'deleted']);
    }
}
