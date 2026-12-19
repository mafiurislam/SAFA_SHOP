<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\HomeSection;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function home(): View
    {
        $heroBanners = Banner::where('placement', 'hero')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $promoBanners = Banner::whereIn('placement', ['promo_1', 'promo_2', 'promo_3', 'promo_4', 'promo_5'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->keyBy('placement');

        $curatedCategories = Category::where('is_curated', true)
            ->where('is_active', true)
            ->orderBy('curated_sort')
            ->get();

        $shopCategories = Category::whereNull('parent_id')
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->get();

        $featuredBrands = Brand::where('is_featured', true)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $quenchProducts = Product::with(['variants', 'brand'])
            ->where('is_active', true)
            ->where('home_section', 'quench_thirst')
            ->orderBy('sort_order')
            ->take(12)
            ->get();

        if ($quenchProducts->isEmpty()) {
            $bevCat = Category::where('slug', 'beverages')->first();
            $quenchProducts = Product::with(['variants', 'brand'])
                ->where('is_active', true)
                ->when($bevCat, fn ($q) => $q->where('category_id', $bevCat->id))
                ->take(10)
                ->get();
        }

        $dairyProducts = Product::with(['variants', 'brand'])
            ->where('is_active', true)
            ->where('home_section', 'dairy_delights')
            ->orderBy('sort_order')
            ->take(12)
            ->get();

        if ($dairyProducts->isEmpty()) {
            $dairyCat = Category::where('slug', 'chilled-dairy-foods')->first();
            $dairyProducts = Product::with(['variants', 'brand'])
                ->where('is_active', true)
                ->when($dairyCat, fn ($q) => $q->where('category_id', $dairyCat->id))
                ->take(10)
                ->get();
        }

        $dailyTabs = Category::where('homepage_tab_group', 'daily_essentials')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Category $tab) {
                $tab->setRelation('tabProducts', Product::with(['variants', 'brand'])
                    ->where('is_active', true)
                    ->where(function ($q) use ($tab) {
                        $q->where('subcategory_id', $tab->id)
                            ->orWhere('category_id', $tab->id);
                    })
                    ->orderBy('sort_order')
                    ->take(10)
                    ->get());

                return $tab;
            });

        $exploreTabs = Category::where('homepage_tab_group', 'explore_new')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Category $tab) {
                $tab->setRelation('tabProducts', Product::with(['variants', 'brand'])
                    ->where('is_active', true)
                    ->where(function ($q) use ($tab) {
                        $q->where('subcategory_id', $tab->id)
                            ->orWhere('category_id', $tab->id);
                    })
                    ->orderBy('sort_order')
                    ->take(10)
                    ->get());

                return $tab;
            });

        $homeSections = HomeSection::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->keyBy('key');

        return view('storefront.home', compact(
            'heroBanners',
            'promoBanners',
            'curatedCategories',
            'shopCategories',
            'featuredBrands',
            'quenchProducts',
            'dairyProducts',
            'dailyTabs',
            'exploreTabs',
            'homeSections'
        ));
    }

    public function category(Request $request, string $slug, ?string $catid = null): View
    {
        $cleanSlug = ltrim($slug, '-');
        $category = null;
        if ($catid && is_numeric($catid)) {
            $category = Category::where('id', (int) $catid)->where('is_active', true)->first();
        }
        if (! $category) {
            $category = Category::whereIn('slug', [$slug, $cleanSlug])
                ->where('is_active', true)
                ->firstOrFail();
        }

        $activeParent = $category->parent_id ? $category->parent : $category;
        $activeSub = $category->parent_id ? $category : null;

        if ($request->filled('sub')) {
            $subParam = Category::where('id', (int) $request->input('sub'))->where('is_active', true)->first();
            if ($subParam) {
                $activeSub = $subParam;
            }
        }

        $baseQuery = Product::with(['variants', 'brand', 'category', 'subcategory'])
            ->where('is_active', true)
            ->where(function ($q) use ($activeParent, $activeSub) {
                if ($activeSub) {
                    $q->where('subcategory_id', $activeSub->id)
                        ->orWhere('category_id', $activeSub->id);
                } else {
                    $childIds = $activeParent->activeChildren->pluck('id')->all();
                    $q->where('category_id', $activeParent->id)
                        ->orWhereIn('subcategory_id', $childIds);
                }
            });

        $allMatchingIds = (clone $baseQuery)->pluck('brand_id')->filter()->unique()->values();
        $sidebarBrands = Brand::whereIn('id', $allMatchingIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($sidebarBrands->isEmpty()) {
            $sidebarBrands = Brand::where('is_active', true)->orderBy('name')->take(24)->get();
        }

        $selectedBrands = array_filter((array) $request->input('brands', []));
        if (! empty($selectedBrands)) {
            $baseQuery->whereIn('brand_id', $selectedBrands);
        }

        $sort = $request->input('sort', 'recommended');
        $products = $this->applyProductSort($baseQuery, $sort)
            ->paginate(24)
            ->withQueryString();

        $sidebarCategories = Category::with('activeChildren')
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $pageTitle = $activeSub ? $activeSub->name : $activeParent->name;
        $breadcrumbs = [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => $activeParent->name, 'url' => route('category.show', ['slug' => $activeParent->slug, 'catid' => $activeParent->id])],
            ['label' => $activeSub ? $activeSub->name : 'All', 'url' => null],
        ];

        return view('storefront.category', compact(
            'activeParent',
            'activeSub',
            'pageTitle',
            'breadcrumbs',
            'products',
            'sidebarCategories',
            'sidebarBrands',
            'selectedBrands',
            'sort'
        ));
    }

    public function collection(Request $request): View
    {
        $collections = Category::where('is_curated', true)
            ->where('is_active', true)
            ->orderBy('curated_sort')
            ->get();

        $activeCollection = null;
        if ($request->filled('slug')) {
            $activeCollection = $collections->firstWhere('slug', $request->input('slug'));
        }
        if (! $activeCollection) {
            $activeCollection = $collections->firstWhere('slug', 'breakfast-cereals') ?? $collections->firstOrFail();
        }

        $products = Product::with(['variants', 'brand', 'category', 'subcategory'])
            ->where('is_active', true)
            ->where(function ($q) use ($activeCollection) {
                $q->where('subcategory_id', $activeCollection->id)
                    ->orWhere('category_id', $activeCollection->id);
            })
            ->orderBy('sort_order')
            ->paginate(24)
            ->withQueryString();

        return view('storefront.collection', compact('collections', 'activeCollection', 'products'));
    }

    public function deals(Request $request): View
    {
        return $this->specialListing($request, 'Best Deals & Offers', 'deals', fn ($q) => $q->where('is_deal', true));
    }

    public function newArrivals(Request $request): View
    {
        return $this->specialListing($request, 'New Arrivals', 'new-arrivals', fn ($q) => $q->where('is_new_arrival', true));
    }

    public function brand(Request $request, string $slug): View
    {
        $brand = Brand::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return $this->specialListing($request, $brand->name.' Products', 'brand', fn ($q) => $q->where('brand_id', $brand->id), $brand);
    }

    public function search(Request $request): View
    {
        $term = trim((string) $request->input('q', ''));

        return $this->specialListing($request, $term ? 'Search: "'.$term.'"' : 'All Products', 'search', function ($q) use ($term) {
            if ($term !== '') {
                $q->where(function ($inner) use ($term) {
                    $inner->where('name', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%')
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', '%'.$term.'%'))
                        ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%'.$term.'%'));
                });
            }
        });
    }

    public function searchSuggestions(Request $request): JsonResponse
    {
        $term = trim((string) $request->input('q', ''));
        if (mb_strlen($term) < 1) {
            return response()->json([]);
        }

        $items = Product::with('variants')
            ->where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', '%'.$term.'%')
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', '%'.$term.'%'));
            })
            ->take(8)
            ->get()
            ->map(function (Product $p) {
                $v = $p->default_variant;

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'thumbnail' => $p->thumbnail,
                    'price' => $v ? format_inr($v->selling_price) : '0',
                    'mrp' => $v ? format_inr($v->mrp) : '0',
                    'url' => route('product.show', ['slug' => $p->slug, 'pid' => $p->id]),
                ];
            });

        return response()->json($items);
    }

    public function product(string $slug, ?string $pid = null): View
    {
        $cleanSlug = ltrim($slug, '-');
        $product = null;
        if ($pid && is_numeric($pid)) {
            $product = Product::with(['variants', 'brand', 'category', 'subcategory'])
                ->where('id', (int) $pid)
                ->where('is_active', true)
                ->first();
        }
        if (! $product) {
            $product = Product::with(['variants', 'brand', 'category', 'subcategory'])
                ->whereIn('slug', [$slug, $cleanSlug])
                ->where('is_active', true)
                ->firstOrFail();
        }

        $relatedProducts = Product::with(['variants', 'brand'])
            ->where('is_active', true)
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->take(6)
            ->get();

        return view('storefront.product', compact('product', 'relatedProducts'));
    }

    public function page(string $slug): View
    {
        $pages = [
            'privacy-policy' => ['title' => 'Privacy Policy', 'key' => 'policy_privacy'],
            'refund-policy' => ['title' => 'Refund Policy', 'key' => 'policy_refund'],
            'shipping-policy' => ['title' => 'Shipping Policy', 'key' => 'policy_shipping'],
            'terms-and-conditions' => ['title' => 'Terms & Conditions', 'key' => 'policy_terms'],
        ];

        $meta = $pages[$slug] ?? abort(404);
        $title = $meta['title'];
        $content = store_setting($meta['key'], '');

        return view('storefront.page', compact('title', 'content'));
    }

    public function setLocation(Request $request): JsonResponse
    {
        $data = $request->validate([
            'area_name' => 'required|string|max:120',
            'pincode' => 'nullable|string|max:15',
            'delivery_type' => 'nullable|in:delivery,pickup',
        ]);

        $pincode = trim((string) ($data['pincode'] ?? '600027'));
        $label = strtoupper(trim($data['area_name'])).($pincode ? ' - '.$pincode : '');

        session([
            'delivery_location' => $label,
            'delivery_pincode' => $pincode,
            'delivery_type' => $data['delivery_type'] ?? 'delivery',
        ]);

        return response()->json([
            'ok' => true,
            'location' => $label,
            'pincode' => $pincode,
            'delivery_type' => session('delivery_type'),
        ]);
    }

    private function specialListing(Request $request, string $title, string $mode, callable $filter, ?Brand $brand = null): View
    {
        $baseQuery = Product::with(['variants', 'brand', 'category', 'subcategory'])
            ->where('is_active', true);

        $filter($baseQuery);

        $selectedBrands = array_filter((array) $request->input('brands', []));
        if (! empty($selectedBrands)) {
            $baseQuery->whereIn('brand_id', $selectedBrands);
        }

        $sort = $request->input('sort', 'recommended');
        $products = $this->applyProductSort($baseQuery, $sort)
            ->paginate(24)
            ->withQueryString();

        $sidebarCategories = Category::with('activeChildren')
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $sidebarBrands = Brand::where('is_active', true)->orderBy('name')->get();

        $breadcrumbs = [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => $title, 'url' => null],
        ];

        return view('storefront.category', [
            'activeParent' => null,
            'activeSub' => null,
            'pageTitle' => $title,
            'breadcrumbs' => $breadcrumbs,
            'products' => $products,
            'sidebarCategories' => $sidebarCategories,
            'sidebarBrands' => $sidebarBrands,
            'selectedBrands' => $selectedBrands,
            'sort' => $sort,
            'listingMode' => $mode,
            'activeBrand' => $brand,
        ]);
    }

    private function applyProductSort($query, string $sort)
    {
        return match ($sort) {
            'price_asc' => $query->orderByRaw('(SELECT MIN(selling_price) FROM product_variants WHERE product_variants.product_id = products.id) ASC'),
            'price_desc' => $query->orderByRaw('(SELECT MIN(selling_price) FROM product_variants WHERE product_variants.product_id = products.id) DESC'),
            'new' => $query->orderByDesc('is_new_arrival')->orderByDesc('id'),
            'offer' => $query->orderByRaw('(SELECT MAX(CASE WHEN mrp > 0 THEN ((mrp - selling_price) / mrp) ELSE 0 END) FROM product_variants WHERE product_variants.product_id = products.id) DESC'),
            default => $query->orderBy('sort_order')->orderByDesc('id'),
        };
    }
}
