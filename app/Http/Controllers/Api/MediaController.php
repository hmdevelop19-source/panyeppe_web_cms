<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Banner;
use App\Models\Facility;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Recognition;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Observers\CacheObserver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $query = Media::latest();

        if ($request->filled('search')) {
            $query->where('file_name', 'like', '%'.$request->search.'%');
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $media = $query->paginate($request->per_page ?? 24);

        return MediaResource::collection($media);
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $fileName = time().'_'.$file->getClientOriginalName();
            $path = $file->storeAs('uploads', $fileName, 'public');

            $media = Media::create([
                'file_name' => $file->getClientOriginalName(),
                'file_path' => 'storage/'.$path, // HANYA SIMPAN PATH RELATIF
                'file_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);

            return (new MediaResource($media))
                ->additional(['message' => 'Media berhasil diunggah.']);
        }

        return response()->json(['message' => 'Gagal mengunggah file.'], 400);
    }

    public function update(Request $request, Media $medium)
    {
        $validated = $request->validate([
            'show_in_gallery' => 'sometimes|boolean',
            'category' => 'sometimes|nullable|string',
        ]);

        $medium->update($validated);

        return (new MediaResource($medium))
            ->additional(['message' => 'Status galeri media berhasil diperbarui.']);
    }

    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:media,id',
            'show_in_gallery' => 'sometimes|boolean',
            'category' => 'sometimes|nullable|string',
        ]);

        $data = [];
        if ($request->has('show_in_gallery')) {
            $data['show_in_gallery'] = $request->show_in_gallery;
        }
        if ($request->has('category')) {
            $data['category'] = $request->category;
        }

        Media::whereIn('id', $request->ids)->update($data);
        (new CacheObserver)->handle(); // update massal tidak memicu event model

        return response()->json(['message' => 'Status media berhasil diperbarui secara massal.']);
    }

    public function destroy(Media $medium)
    {
        $usedBy = array_keys(array_filter([
            'Berita' => Post::where('cover_image_id', $medium->id)->exists(),
            'Laman' => Page::where('image_id', $medium->id)->exists(),
            'Fasilitas' => Facility::where('image_id', $medium->id)->exists(),
            'Recognition' => Recognition::where('image_id', $medium->id)->orWhere('logo_path', $medium->file_path)->exists(),
            'Slider Beranda' => Banner::where('image_path', $medium->file_path)->exists(),
            'Testimoni' => Testimonial::where('avatar', $medium->file_path)->exists(),
            'Pengaturan' => Setting::where('value', $medium->file_path)->exists(),
        ]));

        if ($usedBy) {
            return response()->json(['message' => 'Gagal: Media ini sedang digunakan oleh '.implode(', ', $usedBy).'.'], 400);
        }

        // Delete the physical file - removing leading storage/ prefix to get the relative path on public disk
        $relativePath = preg_replace('#^/?storage/#', '', $medium->file_path);
        Storage::disk('public')->delete($relativePath);

        $medium->delete();

        return response()->json([
            'message' => 'Media berhasil dihapus.',
        ]);
    }
}
