<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');

        return response()->json($settings);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'site_name' => 'nullable|string|max:255',
            'site_tagline' => 'nullable|string|max:255',
            'primary_color' => 'nullable|string|max:20',
            'secondary_color' => 'nullable|string|max:20',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:50',
            'site_logo' => 'nullable|string',
            'site_address' => 'nullable|string',
            'facebook_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'twitter_url' => 'nullable|url|max:255',
            'stats_santri' => 'nullable|string|max:50',
            'stats_asatidz' => 'nullable|string|max:50',
            'stats_alumni' => 'nullable|string|max:50',
            'stats_institusi' => 'nullable|string|max:50',
            'site_full_name' => 'nullable|string',
            'header_right_text' => 'nullable|string|max:255',
            'hide_top_bar' => 'nullable|string|max:10',
            'site_description' => 'nullable|string',
            'site_google_maps' => 'nullable|string',
            'sidebar_banner_label' => 'nullable|string|max:255',
            'sidebar_banner_title' => 'nullable|string',
            'sidebar_banner_image' => 'nullable|string',
            'site_favicon' => 'nullable|string',
            'header_logo_style' => 'nullable|string|max:50',
            'site_logo_landscape' => 'nullable|string',
            'header_button_label' => 'nullable|string|max:100',
            'header_button_url' => 'nullable|string|max:255',
            'login_bg_image' => 'nullable|string',
            // Home sections customization
            'home_why_eyebrow' => 'nullable|string|max:255',
            'home_why_title' => 'nullable|string|max:255',
            'home_why_subtitle' => 'nullable|string|max:500',
            'home_stat_santri_desc' => 'nullable|string|max:255',
            'home_stat_asatidz_desc' => 'nullable|string|max:255',
            'home_stat_alumni_desc' => 'nullable|string|max:255',
            'home_stat_institusi_desc' => 'nullable|string|max:255',
            'home_philosophy_eyebrow' => 'nullable|string|max:255',
            'home_philosophy_title' => 'nullable|string|max:255',
            'home_philosophy_subtitle' => 'nullable|string|max:500',
            'home_philosophy_cards' => 'nullable|string',
            'home_quick_eyebrow' => 'nullable|string|max:255',
            'home_quick_title' => 'nullable|string|max:255',
            'home_quick_links' => 'nullable|string',
            'home_recognition_eyebrow' => 'nullable|string|max:255',
            'home_recognition_title' => 'nullable|string|max:255',
            'home_recognition_subtitle' => 'nullable|string|max:500',
            // Preloader & timing customization
            'preloader_enabled' => 'nullable|string|max:10',
            'preloader_min_ms' => 'nullable|integer|min:0|max:15000',
            'preloader_max_ms' => 'nullable|integer|min:500|max:30000',
            'preloader_text' => 'nullable|string|max:120',
            'hero_slide_interval_ms' => 'nullable|integer|min:1500|max:60000',
        ]);

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        return response()->json([
            'message' => 'Konfigurasi website berhasil diperbarui.',
            'settings' => $validated,
        ]);
    }

    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $fileName = 'logo_'.time().'.'.$file->getClientOriginalExtension();
            $path = $file->storeAs('logos', $fileName, 'public');
            $url = 'storage/'.$path; // HANYA SIMPAN PATH RELATIF

            return response()->json([
                'message' => 'Logo berhasil diunggah.',
                'path' => $url,
            ]);
        }

        return response()->json(['message' => 'Gagal mengunggah file.'], 400);
    }
}
