<?php

namespace App\Http\Requests;

use App\Models\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdatePageRequest extends FormRequest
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
        $page = $this->route('page');

        return [
            'title' => 'required|string|max:255',
            'content' => $this->input('status') === 'published' ? 'required|string' : 'nullable|string',
            'status' => 'required|in:published,draft',
            'slug' => [
                'nullable', 'string', 'max:255', Rule::unique('pages', 'slug')->ignore($page),
                function ($attribute, $value, $fail) use ($page) {
                    if ($page->hasLockedSlug() && $value !== $page->slug) {
                        $fail('Alamat laman ini dipakai halaman Profil dan tidak bisa diubah.');
                    }
                },
            ],
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'image' => 'nullable|image|max:2048',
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
            'slug.unique' => 'Alamat laman sudah dipakai laman lain (termasuk yang ada di tong sampah).',
            'title.required' => 'Judul laman wajib diisi.',
            'content.required' => 'Konten laman wajib diisi sebelum diterbitkan.',
        ];
    }
}
