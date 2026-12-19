<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $catId = $request->input('category_id');

        $query = Product::with(['category', 'subcategory', 'brand', 'variants'])->orderByDesc('id');

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }
        if ($catId) {
            $query->where('category_id', (int) $catId);
        }

        $products = $query->paginate(15)->withQueryString();
        $categories = Category::whereNull('parent_id')->orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories', 'search', 'catId'));
    }

    public function create(): View
    {
        $categories = Category::with('children')->whereNull('parent_id')->orderBy('sort_order')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.products.form', [
            'product' => new Product(['is_active' => true]),
            'categories' => $categories,
            'brands' => $brands,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->saveProduct($request, new Product);
    }

    public function edit(Product $product): View
    {
        $product->load('variants');
        $categories = Category::with('children')->whereNull('parent_id')->orderBy('sort_order')->get();
        $brands = Brand::orderBy('name')->get();

        return view('admin.products.form', compact('product', 'categories', 'brands'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        return $this->saveProduct($request, $product);
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }

    private function saveProduct(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'category_id' => 'required|exists:categories,id',
            'subcategory_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'description' => 'nullable|string',
            'disclaimer' => 'nullable|string',
            'thumbnail_url' => 'nullable|string|max:500',
            'thumbnail_file' => 'nullable|image|max:4096',
            'existing_gallery' => 'nullable|array',
            'existing_gallery.*' => 'nullable|string|max:500',
            'gallery_urls' => 'nullable|array',
            'gallery_urls.*' => 'nullable|string|max:500',
            'gallery_files' => 'nullable|array',
            'gallery_files.*' => 'nullable|image|max:4096',
            'home_section' => 'nullable|string|max:60',
            'sort_order' => 'nullable|integer',
            'variants' => 'required|array|min:1',
            'variants.*.label' => 'required|string|max:80',
            'variants.*.mrp' => 'required|numeric|min:0',
            'variants.*.selling_price' => 'required|numeric|min:0',
            'variants.*.stock' => 'required|integer|min:0',
        ]);

        $thumb = $product->thumbnail ?: '/images/store/product-placeholder.svg';
        if ($request->hasFile('thumbnail_file')) {
            $thumb = store_upload_public_file($request->file('thumbnail_file'), 'products');
        } elseif (! empty($data['thumbnail_url'])) {
            $thumb = $data['thumbnail_url'];
        }

        // Build gallery array: kept existing images + new uploaded gallery files + new URLs
        $gallery = [];
        foreach ((array) $request->input('existing_gallery', []) as $kept) {
            $kept = trim((string) $kept);
            if ($kept !== '' && ! in_array($kept, $gallery, true)) {
                $gallery[] = $kept;
            }
        }
        if ($request->hasFile('gallery_files')) {
            foreach ($request->file('gallery_files') as $gFile) {
                if ($gFile && $gFile->isValid()) {
                    $gallery[] = store_upload_public_file($gFile, 'products');
                }
            }
        }
        foreach ((array) $request->input('gallery_urls', []) as $gUrl) {
            $gUrl = trim((string) $gUrl);
            if ($gUrl !== '' && ! in_array($gUrl, $gallery, true)) {
                $gallery[] = $gUrl;
            }
        }
        if (empty($gallery)) {
            $gallery = [$thumb];
        } elseif (! in_array($thumb, $gallery, true)) {
            array_unshift($gallery, $thumb);
        }

        $baseSlug = Str::slug($data['name']) ?: 'product';
        $slug = $product->exists ? $product->slug : $baseSlug;
        if (! $product->exists && Product::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.uniqid();
        }

        $product->fill([
            'name' => $data['name'],
            'slug' => $slug,
            'category_id' => $data['category_id'],
            'subcategory_id' => $data['subcategory_id'] ?? null,
            'brand_id' => $data['brand_id'] ?? null,
            'description' => $data['description'] ?? '',
            'disclaimer' => $data['disclaimer'] ?? 'Every effort is made to maintain accuracy of all information.',
            'thumbnail' => $thumb,
            'gallery' => $gallery,
            'is_deal' => $request->boolean('is_deal'),
            'is_new_arrival' => $request->boolean('is_new_arrival'),
            'is_featured' => $request->boolean('is_featured'),
            'home_section' => $data['home_section'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        $product->save();

        $product->variants()->delete();
        $defaultIndex = (int) $request->input('default_variant_index', 0);
        foreach (array_values($data['variants']) as $idx => $v) {
            ProductVariant::create([
                'product_id' => $product->id,
                'label' => $v['label'],
                'sku' => strtoupper(Str::limit($product->slug, 8, '')).'-'.($idx + 1),
                'mrp' => (float) $v['mrp'],
                'selling_price' => (float) $v['selling_price'],
                'stock' => (int) $v['stock'],
                'is_default' => $idx === $defaultIndex,
                'sort_order' => $idx + 1,
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', 'Product saved successfully!');
    }
}
