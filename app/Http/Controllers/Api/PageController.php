<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePageRequest;
use App\Http\Requests\UpdatePageRequest;
use App\Http\Resources\PageResource;
use App\Models\Page;
use Illuminate\Http\Request;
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

        return PageResource::collection($pages);
    }

    public function store(StorePageRequest $request)
    {
        $validated = $request->validated();
        $validated['content'] = $validated['content'] ?? '';
        $page = Page::create($validated);

        return (new PageResource($page->load('imageRelation')))
            ->additional(['message' => 'Halaman berhasil dibuat.']);
    }

    public function show(Page $page)
    {
        return new PageResource($page->load('imageRelation'));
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

        // If slug is provided and different
        if ($request->has('slug')) {
            $validated['slug'] = $request->slug;
        }

        $page->update($validated);

        return (new PageResource($page->load('imageRelation')))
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
