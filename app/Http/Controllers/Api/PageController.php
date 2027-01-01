<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePageRequest;
use App\Http\Requests\UpdatePageRequest;
use App\Http\Resources\PageResource;
use App\Models\Menu;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PageController extends Controller
{
    public function index(Request $request)
    {
        $pages = Page::with(['imageRelation'])
            ->when($request->search, function ($query, $search) {
                $query->where('title', 'like', "%{$search}%");
            })
            ->when($request->trashed === 'true', function ($query) {
                $query->onlyTrashed();
            })
            ->latest()
            ->paginate($request->per_page ?? 10);

        $this->attachMenus($pages->items());

        return PageResource::collection($pages);
    }

    /** Memuat menu navigasi yang menuju tiap laman (yang aktif didahulukan). */
    private function attachMenus(array $pages): void
    {
        $pages = collect($pages);
        $menus = Menu::with('parent:id,label')
            ->forPageSlug($pages->pluck('slug')->all())
            ->orderBy('is_active')->orderByDesc('id')
            ->get()->keyBy('url');

        $pages->each(fn (Page $page) => $page->setRelation('menu', $menus->get(Page::pathFor($page->slug))));
    }

    private function resource(Page $page): PageResource
    {
        $this->attachMenus([$page]);

        return new PageResource($page->load('imageRelation'));
    }

    /** Menampilkan atau menyembunyikan laman di navigasi sesuai isian formulir laman. */
    private function syncMenu(Page $page, ?array $data): void
    {
        if ($data === null) {
            return;
        }

        $linked = Menu::forPageSlug($page->slug);

        if (! $data['show']) {
            // Dinonaktifkan, bukan dihapus, agar submenu dan urutannya tidak hilang
            $linked->update(['is_active' => false]);

            return;
        }

        $menu = $linked->orderByDesc('is_active')->orderBy('id')->first()
            ?? new Menu(['url' => Page::pathFor($page->slug)]);
        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;
        $menu->ensureValidParent($parentId);
        $menu->fill([
            'label' => ($data['label'] ?? null) ?: $page->title,
            'parent_id' => $parentId,
            'is_active' => true,
        ])->save();
    }

    public function store(StorePageRequest $request)
    {
        $validated = $request->validated();
        $validated['content'] = $validated['content'] ?? '';
        $menu = Arr::pull($validated, 'menu');

        $page = DB::transaction(function () use ($validated, $menu) {
            $page = Page::create($validated);
            $this->syncMenu($page, $menu);

            return $page;
        });

        return $this->resource($page)
            ->additional(['message' => 'Halaman berhasil dibuat.']);
    }

    public function show(Page $page)
    {
        return $this->resource($page);
    }

    public function update(UpdatePageRequest $request, Page $page)
    {
        $validated = $request->validated();
        $validated['content'] = $validated['content'] ?? '';

        if ($request->hasFile('image')) {
            if ($page->image) {
                Storage::disk('public')->delete($page->image);
            }
            $path = $request->file('image')->store('pages', 'public');
            $validated['image'] = $path;
        }

        $menu = Arr::pull($validated, 'menu');

        DB::transaction(function () use ($page, $validated, $menu) {
            $page->update($validated);
            $this->syncMenu($page, $menu);
        });

        return $this->resource($page)
            ->additional(['message' => 'Halaman berhasil diperbarui.']);
    }

    public function destroy(Page $page)
    {
        $page->delete();

        return response()->json([
            'message' => 'Halaman berhasil dihapus.',
        ]);
    }

    public function getBySlug($slug)
    {
        $page = Page::where('slug', $slug)->with('imageRelation')->firstOrFail();

        return new PageResource($page);
    }

    public function restore($id)
    {
        $page = Page::onlyTrashed()->findOrFail($id);
        $page->restore();

        return response()->json([
            'message' => 'Halaman berhasil direstore.',
        ]);
    }

    public function forceDelete($id)
    {
        $page = Page::onlyTrashed()->findOrFail($id);
        
        // Hapus file gambar jika ada
        if ($page->image) {
            Storage::disk('public')->delete($page->image);
        }

        $page->forceDelete();

        return response()->json([
            'message' => 'Halaman berhasil dihapus permanen.',
        ]);
    }
}
