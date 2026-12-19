<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::with(['parent', 'children'])
            ->withCount('products')
            ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $parents = Category::whereNull('parent_id')->orderBy('sort_order')->get();

        return view('admin.categories.index', compact('categories', 'parents'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'parent_id' => 'nullable|exists:categories,id',
            'image_file' => 'nullable|image|max:3072',
            'image_url' => 'nullable|string|max:500',
            'homepage_tab_group' => 'nullable|in:daily_essentials,explore_new',
            'sort_order' => 'nullable|integer',
        ]);

        $image = '/images/store/product-placeholder.svg';
        if ($request->hasFile('image_file')) {
            $image = store_upload_public_file($request->file('image_file'), 'categories');
        } elseif (! empty($data['image_url'])) {
            $image = $data['image_url'];
        }

        $baseSlug = Str::slug($data['name']) ?: 'category';
        $slug = Category::where('slug', $baseSlug)->exists() ? $baseSlug.'-'.uniqid() : $baseSlug;

        Category::create([
            'name' => $data['name'],
            'slug' => $slug,
            'parent_id' => $data['parent_id'] ?: null,
            'image' => $image,
            'is_curated' => $request->boolean('is_curated'),
            'curated_sort' => (int) $request->input('curated_sort', 0),
            'homepage_tab_group' => $data['homepage_tab_group'] ?: null,
            'is_featured' => $request->boolean('is_featured', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Category created successfully!');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'parent_id' => 'nullable|exists:categories,id',
            'image_file' => 'nullable|image|max:3072',
            'image_url' => 'nullable|string|max:500',
            'homepage_tab_group' => 'nullable|in:daily_essentials,explore_new',
            'sort_order' => 'nullable|integer',
        ]);

        $image = $category->image;
        if ($request->hasFile('image_file')) {
            $image = store_upload_public_file($request->file('image_file'), 'categories');
        } elseif (! empty($data['image_url'])) {
            $image = $data['image_url'];
        }

        $category->update([
            'name' => $data['name'],
            'parent_id' => ($data['parent_id'] && (int) $data['parent_id'] !== $category->id) ? $data['parent_id'] : null,
            'image' => $image,
            'is_curated' => $request->boolean('is_curated'),
            'curated_sort' => (int) $request->input('curated_sort', 0),
            'homepage_tab_group' => $data['homepage_tab_group'] ?: null,
            'is_featured' => $request->boolean('is_featured'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Category updated successfully!');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }
}
