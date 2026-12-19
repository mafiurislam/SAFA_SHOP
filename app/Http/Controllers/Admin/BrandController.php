<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        $brands = Brand::withCount('products')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.brands.index', compact('brands'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'logo_file' => 'nullable|image|max:2048',
            'logo_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
        ]);

        $logo = '/images/store/product-placeholder.svg';
        if ($request->hasFile('logo_file')) {
            $logo = store_upload_public_file($request->file('logo_file'), 'brands');
        } elseif (! empty($data['logo_url'])) {
            $logo = $data['logo_url'];
        }

        $baseSlug = Str::slug($data['name']) ?: 'brand';
        $slug = Brand::where('slug', $baseSlug)->exists() ? $baseSlug.'-'.uniqid() : $baseSlug;

        Brand::create([
            'name' => $data['name'],
            'slug' => $slug,
            'logo' => $logo,
            'is_featured' => $request->boolean('is_featured', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Brand added successfully!');
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'logo_file' => 'nullable|image|max:2048',
            'logo_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
        ]);

        $logo = $brand->logo;
        if ($request->hasFile('logo_file')) {
            $logo = store_upload_public_file($request->file('logo_file'), 'brands');
        } elseif (! empty($data['logo_url'])) {
            $logo = $data['logo_url'];
        }

        $brand->update([
            'name' => $data['name'],
            'logo' => $logo,
            'is_featured' => $request->boolean('is_featured'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Brand updated!');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $brand->delete();

        return back()->with('success', 'Brand deleted.');
    }
}
