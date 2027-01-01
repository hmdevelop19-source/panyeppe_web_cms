<?php

namespace App\Http\Requests;

use App\Models\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StorePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Menempatkan laman di navigasi butuh izin modul menu
        return ! $this->has('menu') || Permission::allows($this->user(), 'menus');
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('slug')) {
            $this->merge(['slug' => Str::slug($this->input('slug'))]);
        }
    }

    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255',
            'content' => $this->input('status') === 'published' ? 'required|string' : 'nullable|string',
            'status' => 'required|in:published,draft',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'image_id' => 'nullable|exists:media,id',
            'image_url' => 'nullable|string',
            'menu' => 'sometimes|array:show,label,parent_id',
            'menu.show' => 'required_with:menu|boolean',
            'menu.label' => 'nullable|string|max:255',
            'menu.parent_id' => 'nullable|integer|exists:menus,id',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul laman wajib diisi.',
            'content.required' => 'Konten laman wajib diisi sebelum diterbitkan.',
        ];
    }
}
