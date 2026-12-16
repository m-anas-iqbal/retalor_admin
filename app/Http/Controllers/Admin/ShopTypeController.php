<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShopType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShopTypeController extends Controller
{
    public function index(): View
    {
        $shopTypes = ShopType::query()
            ->withCount(['globalCategories', 'globalProducts', 'shops'])
            ->latest('id')
            ->paginate(15);

        return view('admin.shop-types.index', compact('shopTypes'));
    }

    public function create(): View
    {
        return view('admin.shop-types.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('shop_types', 'slug')],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['slug'] = filled($data['slug'] ?? null)
            ? $data['slug']
            : $this->uniqueSlug($data['name']);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        ShopType::create($data);

        return redirect()->route('admin.shop-types.index')->with('status', 'Shop type created.');
    }

    public function edit(ShopType $shopType): View
    {
        return view('admin.shop-types.edit', compact('shopType'));
    }

    public function update(Request $request, ShopType $shopType): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('shop_types', 'slug')->ignore($shopType->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['slug'] = filled($data['slug'] ?? null)
            ? $data['slug']
            : $this->uniqueSlug($data['name'], $shopType);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        $shopType->update($data);

        return redirect()->route('admin.shop-types.index')->with('status', 'Shop type updated.');
    }

    public function destroy(ShopType $shopType): RedirectResponse
    {
        $shopType->delete();

        return redirect()->route('admin.shop-types.index')->with('status', 'Shop type deleted.');
    }

    private function uniqueSlug(string $name, ?ShopType $ignore = null): string
    {
        $base = Str::slug($name) ?: 'shop-type';
        $slug = $base;
        $counter = 2;

        $query = ShopType::query();
        if ($ignore !== null) {
            $query->whereKeyNot($ignore->id);
        }

        while ((clone $query)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
