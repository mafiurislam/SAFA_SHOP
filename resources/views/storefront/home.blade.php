@extends('storefront.layouts.app')

@section('title', ($siteSettings['store_name'] ?? 'Safa Shop') . ' - Online Grocery & Supermarket')

@section('content')
<div class="container-fluid px-lg-4 pt-3">

    {{-- 1. Hero Banner Carousel (5+ Category Slides, Smooth Auto-Slide + Left/Right Buttons) --}}
    @if($heroBanners->isNotEmpty())
    <div id="pmHeroCarousel" class="carousel slide pm-hero-carousel mb-4" data-bs-ride="carousel" data-bs-interval="4800" data-bs-pause="hover">
        @if($heroBanners->count() > 1)
            <div class="carousel-indicators mb-2">
                @foreach($heroBanners as $idx => $banner)
                    <button type="button" data-bs-target="#pmHeroCarousel" data-bs-slide-to="{{ $idx }}" class="{{ $idx === 0 ? 'active' : '' }}" aria-label="Slide {{ $idx + 1 }}"></button>
                @endforeach
            </div>
        @endif
        <div class="carousel-inner rounded-3 shadow-sm">
            @foreach($heroBanners as $idx => $banner)
                <div class="carousel-item pm-hero-slide {{ $idx === 0 ? 'active' : '' }}">
                    <a href="{{ $banner->link_url ?: route('deals') }}">
                        <img src="{{ $banner->image }}" class="pm-hero-img d-block w-100" alt="{{ $banner->title }}">
                    </a>
                </div>
            @endforeach
        </div>
        @if($heroBanners->count() > 1)
            <button class="pm-hero-arrow prev" type="button" data-bs-target="#pmHeroCarousel" data-bs-slide="prev" aria-label="Previous banner">
                <span class="material-symbols-outlined">chevron_left</span>
            </button>
            <button class="pm-hero-arrow next" type="button" data-bs-target="#pmHeroCarousel" data-bs-slide="next" aria-label="Next banner">
                <span class="material-symbols-outlined">chevron_right</span>
            </button>
        @endif
    </div>
    @endif

    {{-- 2. Curated For You (10 items; 5 visible initially + Show more inline) --}}
    @if(($homeSections['curated']->is_active ?? true) && $curatedCategories->isNotEmpty())
    <section class="my-5">
        <h1 class="pm-section-title">{{ $homeSections['curated']->title ?? 'Curated For You' }}</h1>
        <div class="pm-curated-grid">
            @foreach($curatedCategories as $idx => $cat)
                <a href="{{ route('collection.show', ['slug' => $cat->slug]) }}"
                   class="pm-curated-item {{ $idx >= 6 ? 'd-none pm-curated-extra' : '' }}">
                    <div class="pm-curated-circle">
                        <img src="{{ $cat->image }}" alt="{{ $cat->name }}">
                    </div>
                    <h6 class="fw-semibold text-dark mb-0" style="font-size:14.5px;">{{ $cat->name }}</h6>
                </a>
            @endforeach

            @if($curatedCategories->count() > 6 || $shopCategories->count() > 0)
                <div class="pm-curated-item" id="pmCuratedShowMore" style="cursor:pointer;">
                    @if($curatedCategories->count() > 6)
                        <div class="pm-showmore-circle">
                            <span class="material-symbols-outlined" style="font-size:34px;">arrow_downward</span>
                        </div>
                        <h6 class="fw-semibold text-dark mb-0 pm-showmore-label" style="font-size:14.5px;">Show more</h6>
                    @else
                        <a href="#shop-by-category" class="d-block">
                            <div class="pm-showmore-circle">
                                <span class="material-symbols-outlined" style="font-size:34px;">arrow_downward</span>
                            </div>
                            <h6 class="fw-semibold text-dark mb-0" style="font-size:14.5px;">Show more</h6>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </section>
    @endif

    {{-- 3. Shop By Category --}}
    @if(($homeSections['shop_by_category']->is_active ?? true) && $shopCategories->isNotEmpty())
    <section class="my-5" id="shop-by-category">
        <h1 class="pm-section-title">{{ $homeSections['shop_by_category']->title ?? 'Shop By Category' }}</h1>
        <div class="pm-gray-panel">
            <div class="row g-3 row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-xl-6">
                @foreach($shopCategories as $cat)
                    <div class="col">
                        <a href="{{ route('category.show', ['slug' => $cat->slug, 'catid' => $cat->id]) }}" class="pm-cat-tile">
                            <img src="{{ $cat->image }}" alt="{{ $cat->name }}">
                            <span class="pm-cat-tile-title" title="{{ $cat->name }}">{{ $cat->name }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- 4. Promo Banner #1 --}}
    @if(isset($promoBanners['promo_1']))
    <section class="my-4">
        <a href="{{ $promoBanners['promo_1']->link_url ?: route('deals') }}" class="pm-promo-banner">
            <img src="{{ $promoBanners['promo_1']->image }}" alt="{{ $promoBanners['promo_1']->title }}">
        </a>
    </section>
    @endif

    {{-- 5. Brands You Love --}}
    @if(($homeSections['brands']->is_active ?? true) && $featuredBrands->isNotEmpty())
    <section class="my-5">
        <h1 class="pm-section-title">{{ $homeSections['brands']->title ?? 'Brands You Love' }}</h1>
        <div class="pm-carousel-wrap">
            <button type="button" class="pm-carousel-arrow pm-carousel-prev d-none d-md-flex" data-carousel-prev="pmBrandsTrack">
                <span class="material-symbols-outlined">chevron_left</span>
            </button>
            <div class="pm-brands-scroll" id="pmBrandsTrack">
                @foreach($featuredBrands as $brand)
                    <a href="{{ route('brand.show', $brand->slug) }}" class="pm-brand-item">
                        <div class="pm-brand-circle">
                            <img src="{{ $brand->logo }}" alt="{{ $brand->name }}">
                        </div>
                        <div class="fw-semibold text-dark" style="font-size:15px;">{{ $brand->name }}</div>
                    </a>
                @endforeach
            </div>
            <button type="button" class="pm-carousel-arrow pm-carousel-next d-none d-md-flex" data-carousel-next="pmBrandsTrack">
                <span class="material-symbols-outlined">chevron_right</span>
            </button>
        </div>
    </section>
    @endif

    {{-- 6. Promo Banner #2 --}}
    @if(isset($promoBanners['promo_2']))
    <section class="my-4">
        <a href="{{ $promoBanners['promo_2']->link_url ?: route('deals') }}" class="pm-promo-banner">
            <img src="{{ $promoBanners['promo_2']->image }}" alt="{{ $promoBanners['promo_2']->title }}">
        </a>
    </section>
    @endif

    {{-- 7. Quench Your Thirst --}}
    @if(($homeSections['quench_thirst']->is_active ?? true) && $quenchProducts->isNotEmpty())
    <section class="my-5">
        <h1 class="pm-section-title">{{ $homeSections['quench_thirst']->title ?? 'Quench Your Thirst' }}</h1>
        <div class="pm-carousel-wrap">
            <button type="button" class="pm-carousel-arrow pm-carousel-prev d-none d-md-flex" data-carousel-prev="pmQuenchTrack">
                <span class="material-symbols-outlined">chevron_left</span>
            </button>
            <div class="pm-product-track" id="pmQuenchTrack">
                @foreach($quenchProducts as $product)
                    @include('storefront.partials.product-card', ['product' => $product, 'hideBadge' => true])
                @endforeach
            </div>
            <button type="button" class="pm-carousel-arrow pm-carousel-next d-none d-md-flex" data-carousel-next="pmQuenchTrack">
                <span class="material-symbols-outlined">chevron_right</span>
            </button>
        </div>
        <div class="text-center mt-3">
            <a href="{{ $homeSections['quench_thirst']->show_all_url ?? route('deals') }}" class="pm-show-all-btn">
                <span>Show All</span>
                <span class="material-symbols-outlined" style="font-size:18px;">north_east</span>
            </a>
        </div>
    </section>
    @endif

    {{-- 8. Promo Banner #3 --}}
    @if(isset($promoBanners['promo_3']))
    <section class="my-4">
        <a href="{{ $promoBanners['promo_3']->link_url ?: route('deals') }}" class="pm-promo-banner">
            <img src="{{ $promoBanners['promo_3']->image }}" alt="{{ $promoBanners['promo_3']->title }}">
        </a>
    </section>
    @endif

    {{-- 9. Your Daily Essentials (Tabbed Category Strip) --}}
    @if(($homeSections['daily_essentials']->is_active ?? true) && $dailyTabs->isNotEmpty())
    <section class="my-5">
        <h1 class="pm-section-title">{{ $homeSections['daily_essentials']->title ?? 'Your Daily Essentials' }}</h1>
        <div class="pm-tab-nav">
            @foreach($dailyTabs as $idx => $tab)
                <button type="button"
                        class="pm-tab-btn {{ $idx === 0 ? 'active' : '' }}"
                        data-tab-group="daily"
                        data-tab-target="dailyPane{{ $tab->id }}">
                    {{ $tab->name }}
                </button>
            @endforeach
        </div>
        <div class="pm-tab-content-panel">
            @foreach($dailyTabs as $idx => $tab)
                <div id="dailyPane{{ $tab->id }}" class="{{ $idx === 0 ? '' : 'd-none' }}" data-tab-pane="daily">
                    <div class="pm-carousel-wrap">
                        <button type="button" class="pm-carousel-arrow pm-carousel-prev d-none d-md-flex" data-carousel-prev="dailyTrack{{ $tab->id }}">
                            <span class="material-symbols-outlined">chevron_left</span>
                        </button>
                        <div class="pm-product-track" id="dailyTrack{{ $tab->id }}">
                            @foreach($tab->tabProducts as $product)
                                @include('storefront.partials.product-card', ['product' => $product, 'hideBadge' => true])
                            @endforeach
                        </div>
                        <button type="button" class="pm-carousel-arrow pm-carousel-next d-none d-md-flex" data-carousel-next="dailyTrack{{ $tab->id }}">
                            <span class="material-symbols-outlined">chevron_right</span>
                        </button>
                    </div>
                    <div class="text-center mt-3">
                        <a href="{{ route('category.show', ['slug' => $tab->parent?->slug ?? $tab->slug, 'catid' => $tab->parent_id ?? $tab->id, 'sub' => $tab->id]) }}" class="pm-show-all-btn">
                            <span>Show All</span>
                            <span class="material-symbols-outlined" style="font-size:18px;">north_east</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    {{-- 10. Promo Banner #4 --}}
    @if(isset($promoBanners['promo_4']))
    <section class="my-4">
        <a href="{{ $promoBanners['promo_4']->link_url ?: route('deals') }}" class="pm-promo-banner">
            <img src="{{ $promoBanners['promo_4']->image }}" alt="{{ $promoBanners['promo_4']->title }}">
        </a>
    </section>
    @endif

    {{-- 11. Explore New Categories (Tabbed Category Strip) --}}
    @if(($homeSections['explore_new']->is_active ?? true) && $exploreTabs->isNotEmpty())
    <section class="my-5">
        <h1 class="pm-section-title">{{ $homeSections['explore_new']->title ?? 'Explore New Categories' }}</h1>
        <div class="pm-tab-nav">
            @foreach($exploreTabs as $idx => $tab)
                <button type="button"
                        class="pm-tab-btn {{ $idx === 0 ? 'active' : '' }}"
                        data-tab-group="explore"
                        data-tab-target="explorePane{{ $tab->id }}">
                    {{ $tab->name }}
                </button>
            @endforeach
        </div>
        <div class="pm-tab-content-panel">
            @foreach($exploreTabs as $idx => $tab)
                <div id="explorePane{{ $tab->id }}" class="{{ $idx === 0 ? '' : 'd-none' }}" data-tab-pane="explore">
                    <div class="pm-carousel-wrap">
                        <button type="button" class="pm-carousel-arrow pm-carousel-prev d-none d-md-flex" data-carousel-prev="exploreTrack{{ $tab->id }}">
                            <span class="material-symbols-outlined">chevron_left</span>
                        </button>
                        <div class="pm-product-track" id="exploreTrack{{ $tab->id }}">
                            @foreach($tab->tabProducts as $product)
                                @include('storefront.partials.product-card', ['product' => $product, 'hideBadge' => true])
                            @endforeach
                        </div>
                        <button type="button" class="pm-carousel-arrow pm-carousel-next d-none d-md-flex" data-carousel-next="exploreTrack{{ $tab->id }}">
                            <span class="material-symbols-outlined">chevron_right</span>
                        </button>
                    </div>
                    <div class="text-center mt-3">
                        <a href="{{ route('category.show', ['slug' => $tab->parent?->slug ?? $tab->slug, 'catid' => $tab->parent_id ?? $tab->id, 'sub' => $tab->id]) }}" class="pm-show-all-btn">
                            <span>Show All</span>
                            <span class="material-symbols-outlined" style="font-size:18px;">north_east</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    {{-- 12. Promo Banner #5 --}}
    @if(isset($promoBanners['promo_5']))
    <section class="my-4">
        <a href="{{ $promoBanners['promo_5']->link_url ?: route('deals') }}" class="pm-promo-banner">
            <img src="{{ $promoBanners['promo_5']->image }}" alt="{{ $promoBanners['promo_5']->title }}">
        </a>
    </section>
    @endif

    {{-- 13. Dairy Delights For You --}}
    @if(($homeSections['dairy_delights']->is_active ?? true) && $dairyProducts->isNotEmpty())
    <section class="my-5">
        <h1 class="pm-section-title">{{ $homeSections['dairy_delights']->title ?? 'Dairy Delights For You' }}</h1>
        <div class="pm-carousel-wrap">
            <button type="button" class="pm-carousel-arrow pm-carousel-prev d-none d-md-flex" data-carousel-prev="pmDairyTrack">
                <span class="material-symbols-outlined">chevron_left</span>
            </button>
            <div class="pm-product-track" id="pmDairyTrack">
                @foreach($dairyProducts as $product)
                    @include('storefront.partials.product-card', ['product' => $product, 'hideBadge' => true])
                @endforeach
            </div>
            <button type="button" class="pm-carousel-arrow pm-carousel-next d-none d-md-flex" data-carousel-next="pmDairyTrack">
                <span class="material-symbols-outlined">chevron_right</span>
            </button>
        </div>
        <div class="text-center mt-3">
            <a href="{{ $homeSections['dairy_delights']->show_all_url ?? route('deals') }}" class="pm-show-all-btn">
                <span>Show All</span>
                <span class="material-symbols-outlined" style="font-size:18px;">north_east</span>
            </a>
        </div>
    </section>
    @endif

</div>
@endsection
