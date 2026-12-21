<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        return view('categories.index', [
            'categories' => $request->user()->categories()->withCount('transactions')->get(),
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

        $request->user()->categories()->create([
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?: $data['name_ar'],
            'type' => $data['type'],
            'color' => $data['color'] ?: '#2DD4BF',
            'icon' => $data['icon'] ?: 'tag',
            'is_default' => false,
            'sort_order' => (int) $request->user()->categories()->max('sort_order') + 1,
        ]);

        return redirect()->route('categories.index')->with('status', __('categories.saved'));
    }

    public function update(Request $request, int $id)
    {
        $category = Category::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:64'],
            'name_en' => ['nullable', 'string', 'max:64'],
            'color' => ['nullable', 'string', 'max:16'],
            'icon' => ['nullable', 'string', 'max:24'],
        ]);

        $category->update([
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?: $data['name_ar'],
            'color' => $data['color'] ?: $category->color,
            'icon' => $data['icon'] ?: $category->icon,
        ]);

        return redirect()->route('categories.index')->with('status', __('categories.updated'));
    }

    public function destroy(Request $request, int $id)
    {
        $category = Category::query()->where('user_id', $request->user()->id)->findOrFail($id);

        if ($category->transactions()->exists() || \App\Models\Budget::query()->where('category_id', $category->id)->exists()) {
            return back()->withErrors(['category' => __('categories.in_use')]);
        }

        $category->delete();

        return redirect()->route('categories.index')->with('status', __('categories.deleted'));
    }
}
