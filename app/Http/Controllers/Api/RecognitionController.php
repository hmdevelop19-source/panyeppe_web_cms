<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RecognitionResource;
use App\Models\Recognition;
use Illuminate\Http\Request;

class RecognitionController extends Controller
{
    public function index()
    {
        $items = Recognition::with('image')
            ->orderBy('sort_order')
            ->latest()
            ->get();

        return RecognitionResource::collection($items);
    }

    public function publicIndex()
    {
        $items = Recognition::with('image')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->latest()
            ->get();

        return RecognitionResource::collection($items);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'logo_path' => 'nullable|string|max:500',
            'image_id' => 'nullable|exists:media,id',
            'link_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $recognition = Recognition::create($validated);

        return (new RecognitionResource($recognition->load('image')))
            ->additional(['message' => 'Pengakuan / akreditasi berhasil ditambahkan.']);
    }

    public function show(Recognition $recognition)
    {
        return new RecognitionResource($recognition->load('image'));
    }

    public function update(Request $request, Recognition $recognition)
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'logo_path' => 'nullable|string|max:500',
            'image_id' => 'nullable|exists:media,id',
            'link_url' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $recognition->update($validated);

        return (new RecognitionResource($recognition->load('image')))
            ->additional(['message' => 'Pengakuan / akreditasi berhasil diperbarui.']);
    }

    public function destroy(Recognition $recognition)
    {
        $recognition->delete();

        return response()->json([
            'message' => 'Pengakuan / akreditasi berhasil dihapus.',
        ]);
    }
}
