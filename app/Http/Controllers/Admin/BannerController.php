<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\HomeSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(): View
    {
        $banners = Banner::orderBy('placement')->orderBy('sort_order')->get();
        $sections = HomeSection::orderBy('sort_order')->get();

        return view('admin.banners.index', compact('banners', 'sections'));
    }

    public function heroIndex(): View
    {
        $heroBanners = Banner::where('placement', 'hero')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('admin.banners.hero', compact('heroBanners'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:200',
            'subtitle' => 'nullable|string|max:300',
            'placement' => 'required|in:hero,promo_1,promo_2,promo_3,promo_4,promo_5',
            'link_url' => 'nullable|string|max:300',
            'button_text' => 'nullable|string|max:60',
            'image_file' => 'nullable|image|max:4096',
            'image_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
        ]);

        $image = '/images/banners/hero_veg.png';
        if ($request->hasFile('image_file')) {
            $image = store_upload_public_file($request->file('image_file'), 'banners');
        } elseif (! empty($data['image_url'])) {
            $image = $data['image_url'];
        }

        Banner::create([
            'title' => $data['title'] ?? '',
            'subtitle' => $data['subtitle'] ?? '',
            'placement' => $data['placement'],
            'link_url' => $data['link_url'] ?? '/deals',
            'button_text' => $data['button_text'] ?? 'Shop Now',
            'image' => $image,
            'sort_order' => (int) ($data['sort_order'] ?? 1),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Banner created successfully!');
    }

    public function update(Request $request, Banner $banner): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:200',
            'subtitle' => 'nullable|string|max:300',
            'placement' => 'required|in:hero,promo_1,promo_2,promo_3,promo_4,promo_5',
            'link_url' => 'nullable|string|max:300',
            'button_text' => 'nullable|string|max:60',
            'image_file' => 'nullable|image|max:4096',
            'image_url' => 'nullable|string|max:500',
            'sort_order' => 'nullable|integer',
        ]);

        $image = $banner->image;
        if ($request->hasFile('image_file')) {
            $image = store_upload_public_file($request->file('image_file'), 'banners');
        } elseif (! empty($data['image_url'])) {
            $image = $data['image_url'];
        }

        $banner->update([
            'title' => $data['title'] ?? '',
            'subtitle' => $data['subtitle'] ?? '',
            'placement' => $data['placement'],
            'link_url' => $data['link_url'] ?? '',
            'button_text' => $data['button_text'] ?? 'Shop Now',
            'image' => $image,
            'sort_order' => (int) ($data['sort_order'] ?? 1),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Banner updated successfully!');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $banner->delete();

        return back()->with('success', 'Banner removed.');
    }

    public function updateSections(Request $request): RedirectResponse
    {
        $sections = $request->input('sections', []);
        foreach ($sections as $id => $row) {
            HomeSection::where('id', (int) $id)->update([
                'title' => $row['title'] ?? '',
                'sort_order' => (int) ($row['sort_order'] ?? 0),
                'is_active' => isset($row['is_active']),
            ]);
        }

        return back()->with('success', 'Homepage sections updated!');
    }
}
