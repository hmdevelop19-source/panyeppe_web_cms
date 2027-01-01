<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Page;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        return response()->json(Menu::attachPages(
            Menu::with('children')
                ->whereNull('parent_id')
                ->orderBy('order')
                ->get()
        ));
    }

    /** Daftar ringkas laman statis untuk pemilih tautan. */
    public function pages()
    {
        return response()->json(Page::orderBy('title')->get(['id', 'title', 'slug', 'status']));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'url' => 'required|string',
            'order' => 'integer',
            'is_active' => 'boolean',
            'parent_id' => 'nullable|exists:menus,id',
        ]);

        $menu = new Menu($validated);
        $menu->ensureValidParent($validated['parent_id'] ?? null);
        $menu->save();

        return response()->json($menu, 201);
    }

    public function show(Menu $menu)
    {
        return response()->json($menu->load('children'));
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'label' => 'string|max:255',
            'url' => 'string',
            'order' => 'integer',
            'is_active' => 'boolean',
            'parent_id' => 'nullable|exists:menus,id',
        ]);

        $menu->ensureValidParent($validated['parent_id'] ?? null);
        $menu->update($validated);

        return response()->json($menu);
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();

        return response()->json(null, 204);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'menus' => 'required|array',
            'menus.*.id' => 'required|exists:menus,id',
            'menus.*.order' => 'required|integer',
        ]);

        foreach ($request->menus as $item) {
            Menu::where('id', $item['id'])->update(['order' => $item['order']]);
        }

        return response()->json(['message' => 'Menu reordered successfully']);
    }
}
