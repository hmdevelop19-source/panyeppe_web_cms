<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $pageId = $this->route('page')?->id;

        return [
            'title' => 'required|string|max:255',
            'content' => $this->input('status') === 'published' ? 'required|string' : 'nullable|string',
            'status' => 'required|in:published,draft',
            'slug' => 'nullable|string|max:255|unique:pages,slug,'.$pageId,
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'image' => 'nullable|image|max:2048',
            'image_id' => 'nullable|exists:media,id',
            'image_url' => 'nullable|string',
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
