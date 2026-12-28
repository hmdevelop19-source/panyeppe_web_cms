<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecognitionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $resolvedPath = $this->image?->file_path ?? $this->logo_path;

        if ($resolvedPath && ! preg_match('~^https?://~i', $resolvedPath)) {
            $encodedPath = implode('/', array_map('rawurlencode', explode('/', ltrim($resolvedPath, '/'))));
            $logoUrl = url($encodedPath);
        } else {
            $logoUrl = $resolvedPath;
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'logo_path' => $this->logo_path,
            'image_id' => $this->image_id,
            'logo_url' => $logoUrl,
            'link_url' => $this->link_url,
            'sort_order' => $this->sort_order,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
