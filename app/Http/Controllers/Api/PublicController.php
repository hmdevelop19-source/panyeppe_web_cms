<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AgendaResource;
use App\Http\Resources\AnnouncementResource;
use App\Http\Resources\FacilityResource;
use App\Http\Resources\MediaResource;
use App\Http\Resources\PageResource;
use App\Http\Resources\PostResource;
use App\Http\Resources\RecognitionResource;
use App\Http\Resources\VideoResource;
use App\Models\Agenda;
use App\Models\Announcement;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Facility;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Models\Recognition;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PublicController extends Controller
{
    public function getSettings()
    {
        $settings = Setting::pluck('value', 'key');

        return response()->json($settings);
    }

    public function getHomeData()
    {
        return Cache::remember('home_data', 3600, function () {
            $statsKeys = ['stats_santri', 'stats_asatidz', 'stats_alumni', 'stats_institusi'];
            $statsSettings = Setting::whereIn('key', $statsKeys)->pluck('value', 'key');

            return [
                'banners' => Banner::where('is_active', true)->orderBy('order', 'asc')->get(),
                'latest_posts' => PostResource::collection(
                    Post::with(['user', 'category', 'coverImage'])
                        ->where('status', 'published')
                        ->where('published_at', '<=', now())
                        ->latest()
                        ->take(4)
                        ->get()
                ),
                'agendas' => AgendaResource::collection(
                    Agenda::where('status', 'published')
                        ->whereDate('event_date', '>=', now('Asia/Jakarta')->toDateString())
                        ->orderBy('event_date', 'asc')
                        ->take(3)
                        ->get()
                ),
                'announcements' => AnnouncementResource::collection(
                    Announcement::where('status', 'published')
                        ->where('created_at', '<=', now())
                        ->latest()
                        ->take(8)
                        ->get()
                ),
                'featured_video' => ($featuredVideo = Video::where('is_featured', true)->first())
                    ? new VideoResource($featuredVideo)
                    : null,
                'gallery' => MediaResource::collection(Media::where('show_in_gallery', true)->latest()->take(8)->get()),
                'stats' => [
                    'santri' => $statsSettings['stats_santri'] ?? '3.275',
                    'asatidz' => $statsSettings['stats_asatidz'] ?? '214',
                    'alumni' => $statsSettings['stats_alumni'] ?? '12.4k',
                    'institusi' => $statsSettings['stats_institusi'] ?? '6',
                ],
                'facilities' => FacilityResource::collection(
                    Facility::with('image')
                        ->where('is_active', true)
                        ->orderBy('order')
                        ->take(6)
                        ->get()
                ),
                'recognitions' => RecognitionResource::collection(
                    Recognition::with('image')
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->get()
                ),
            ];
        });
    }

    public function getPosts(Request $request)
    {
        $page = $request->page ?? 1;
        $search = $request->search ?? '';
        $category = $request->category ?? '';
        $v = Cache::get('cache_v_posts', 1);

        return Cache::remember("v2_posts_v{$v}_page_{$page}_{$search}_{$category}", 86400, function () use ($request) {
            $query = Post::with(['user', 'category', 'coverImage'])
                ->where('status', 'published')
                ->where('published_at', '<=', now());

            if ($request->search) {
                $query->where('title', 'like', '%'.$request->search.'%');
            }

            if ($request->category) {
                $query->whereHas('category', function ($q) use ($request) {
                    $q->where('slug', $request->category)
                        ->orWhere('name', $request->category);
                });
            }

            return PostResource::collection($query->latest()->paginate(9));
        });
    }

    public function getPostBySlug($slug)
    {
        $post = Post::with(['user', 'category', 'coverImage'])
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return new PostResource($post);
    }

    public function getPageBySlug($slug)
    {
        $page = Page::with('imageRelation')->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        // Path dari pustaka media sudah diawali "storage/", unggahan lama belum
        if ($path = $page->imageRelation?->file_path ?? $page->image) {
            $page->image_url = str_starts_with($path, 'http') ? $path : url('storage/'.preg_replace('#^/?storage/#', '', $path));
        }

        return new PageResource($page);
    }

    public function getAgendas(Request $request)
    {
        $search = $request->search ?? '';
        $page = $request->page ?? 1;
        $v = Cache::get('cache_v_agendas', 1);

        return Cache::remember("v2_agendas_v{$v}_page_{$page}_{$search}", 86400, function () use ($request) {
            $query = Agenda::where('status', 'published');

            if ($request->search) {
                $query->where('title', 'like', '%'.$request->search.'%');
            }

            return AgendaResource::collection($query->orderBy('event_date', 'desc')->paginate(12));
        });
    }

    public function getAgendaBySlug($slug)
    {
        $agenda = Agenda::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return new AgendaResource($agenda);
    }

    public function getAnnouncements(Request $request)
    {
        $search = $request->search ?? '';
        $page = $request->page ?? 1;
        $v = Cache::get('cache_v_announcements', 1);

        return Cache::remember("v2_announcements_v{$v}_page_{$page}_{$search}", 86400, function () use ($request) {
            $query = Announcement::where('status', 'published')
                ->where('created_at', '<=', now());

            if ($request->search) {
                $query->where('title', 'like', '%'.$request->search.'%');
            }

            return AnnouncementResource::collection($query->latest()->paginate(10));
        });
    }

    public function getAnnouncementBySlug($slug)
    {
        $announcement = Announcement::where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();

        return new AnnouncementResource($announcement);
    }

    public function getCategories()
    {
        return response()->json(Category::orderBy('name', 'asc')->get());
    }

    public function getGallery(Request $request)
    {
        $gallery = Media::where('show_in_gallery', true)
            ->when($request->category, fn ($query, $category) => $query->where('category', $category))
            ->latest()
            ->paginate(24);

        return MediaResource::collection($gallery);
    }

    public function getVideos(Request $request)
    {
        $videos = Video::latest()->paginate(12);

        return VideoResource::collection($videos);
    }

    public function globalSearch(Request $request)
    {
        $q = $request->query('q');
        if (! $q) {
            return response()->json(['posts' => [], 'agendas' => [], 'announcements' => []]);
        }

        $posts = Post::where('status', 'published')
            ->where('published_at', '<=', now())
            ->where(function ($query) use ($q) {
                $query->where('title', 'like', "%$q%")
                    ->orWhere('content', 'like', "%$q%");
            })
            ->latest()
            ->take(5)
            ->get();

        $agendas = Agenda::where('status', 'published')
            ->where(function ($query) use ($q) {
                $query->where('title', 'like', "%$q%")
                    ->orWhere('content', 'like', "%$q%")
                    ->orWhere('location', 'like', "%$q%");
            })
            ->latest()
            ->take(5)
            ->get();

        $announcements = Announcement::where('status', 'published')
            ->where(function ($query) use ($q) {
                $query->where('title', 'like', "%$q%")
                    ->orWhere('content', 'like', "%$q%");
            })
            ->latest()
            ->take(5)
            ->get();

        return response()->json([
            'posts' => $posts,
            'agendas' => $agendas,
            'announcements' => $announcements,
        ]);
    }

    public function getMenus()
    {
        $menus = Menu::attachPages(
            Menu::with(['children' => fn ($q) => $q->where('is_active', true)])
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->orderBy('order')
                ->get()
        );

        // Menu ke laman yang draf, terhapus, atau tidak ada disembunyikan agar tidak berujung 404
        $isLive = fn (Menu $menu) => ! $menu->page || $menu->page['status'] === 'published';

        return response()->json($menus->map(function (Menu $menu) use ($isLive) {
            $children = $menu->children->filter($isLive)->values();
            $menu->setRelation('children', $children);

            if ($isLive($menu)) {
                return $menu;
            }

            // Submenu yang masih aktif tetap bisa dijangkau
            return $children->isEmpty() ? null : $menu->setAttribute('url', $children->first()->url);
        })->filter()->values());
    }

    public function getTestimonials()
    {
        return response()->json(Testimonial::where('status', 'published')->latest()->get());
    }

    public function getFacilities()
    {
        return Cache::remember('site_facilities', 3600, function () {
            $facilities = Facility::with('image')
                ->where('is_active', true)
                ->orderBy('order')
                ->get();

            return FacilityResource::collection($facilities);
        });
    }

    /**
     * Indonesian Hijri calendar data synced with Kemenag SIHAT & MABIMS.
     */
    public function getHijriCalendar()
    {
        $todayIso = now('Asia/Jakarta')->toDateString();

        $sihatData = Cache::remember('kemenag_sihat_hijri_db', 21600, function () {
            $fallbackTaqwim = [
                '1447-1' => '2025-06-27',
                '1447-2' => '2025-07-26',
                '1447-3' => '2025-08-25',
                '1447-4' => '2025-09-23',
                '1447-5' => '2025-10-23',
                '1447-6' => '2025-11-22',
                '1447-7' => '2025-12-21',
                '1447-8' => '2026-01-20',
                '1447-9' => '2026-02-19',
                '1447-10' => '2026-03-21',
                '1447-11' => '2026-04-19',
                '1447-12' => '2026-05-18',
                '1448-1' => '2026-06-16',
                '1448-2' => '2026-07-16',
                '1448-3' => '2026-08-14',
                '1448-4' => '2026-09-13',
                '1448-5' => '2026-10-12',
                '1448-6' => '2026-11-11',
                '1448-7' => '2026-12-10',
                '1448-8' => '2027-01-09',
                '1448-9' => '2027-02-08',
                '1448-10' => '2027-03-10',
            ];

            $fallbackHariBesar = [
                ['bulan' => 1, 'hari' => 1, 'nama' => 'Tahun Baru Hijriah', 'libur' => true],
                ['bulan' => 1, 'hari' => 10, 'nama' => 'Hari Asyura', 'libur' => false],
                ['bulan' => 3, 'hari' => 12, 'nama' => 'Maulid Nabi Muhammad SAW', 'libur' => true],
                ['bulan' => 7, 'hari' => 27, 'nama' => 'Isra Mikraj', 'libur' => true],
                ['bulan' => 8, 'hari' => 15, 'nama' => 'Nisfu Syakban', 'libur' => false],
                ['bulan' => 9, 'hari' => 1, 'nama' => 'Awal Ramadan', 'catatan' => 'ditetapkan melalui sidang isbat', 'libur' => false],
                ['bulan' => 9, 'hari' => 17, 'nama' => 'Nuzulul Quran', 'libur' => false],
                ['bulan' => 10, 'hari' => 1, 'nama' => 'Idulfitri', 'catatan' => 'ditetapkan melalui sidang isbat', 'libur' => true],
                ['bulan' => 12, 'hari' => 9, 'nama' => 'Hari Arafah', 'libur' => false],
                ['bulan' => 12, 'hari' => 10, 'nama' => 'Iduladha', 'catatan' => 'ditetapkan melalui sidang isbat', 'libur' => true],
            ];

            try {
                $response = Http::timeout(6)
                    ->withHeaders(['Accept-Language' => 'id-ID,id;q=0.9'])
                    ->get('https://sihat.kemenag.go.id/kalender-hijriah');

                if ($response->successful()) {
                    $clean = str_replace('\"', '"', $response->body());
                    $taqwim = null;
                    $hariBesar = null;

                    if (preg_match('/"taqwimDb":(\{[^}]+\})/', $clean, $m1)) {
                        $decoded = json_decode($m1[1], true);
                        if (is_array($decoded) && count($decoded) > 0) {
                            $taqwim = $decoded;
                        }
                    }

                    if (preg_match('/"hariBesarDb":(\[[^\]]+\])/', $clean, $m2)) {
                        $decoded = json_decode($m2[1], true);
                        if (is_array($decoded) && count($decoded) > 0) {
                            $hariBesar = array_map(function ($item) {
                                if (($item['catatan'] ?? null) === '$undefined') {
                                    unset($item['catatan']);
                                }
                                return $item;
                            }, $decoded);
                        }
                    }

                    if ($taqwim) {
                        return [
                            'source' => 'sihat.kemenag.go.id',
                            'taqwim' => $taqwim,
                            'hari_besar' => $hariBesar ?? $fallbackHariBesar,
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // Fall back to cached/built-in Kemenag MABIMS seed
            }

            return [
                'source' => 'kemenag-mabims-seed',
                'taqwim' => $fallbackTaqwim,
                'hari_besar' => $fallbackHariBesar,
            ];
        });

        $todayHijri = Cache::remember("mabims_today_{$todayIso}", 3600, function () use ($todayIso, $sihatData) {
            try {
                $res = Http::timeout(5)->get('https://api.mabims.dev/api/v1/today', [
                    'tz' => 'Asia/Jakarta',
                ]);
                if ($res->successful()) {
                    $json = $res->json();
                    if (! empty($json['output'])) {
                        return $json['output'];
                    }
                }
            } catch (\Throwable $e) {
                // Compute from taqwimDb below
            }

            return $this->computeHijriFromTaqwim($todayIso, $sihatData['taqwim'] ?? []);
        });

        return response()->json([
            'source' => $sihatData['source'],
            'today_gregorian' => $todayIso,
            'today_hijri' => $todayHijri,
            'taqwim' => $sihatData['taqwim'],
            'hari_besar' => $sihatData['hari_besar'],
        ]);
    }

    /**
     * Convert date between Gregorian and Indonesian Hijri via api.mabims.dev.
     */
    public function convertHijriDate(Request $request)
    {
        $date = $request->query('date', now('Asia/Jakarta')->toDateString());
        $calendar = $request->query('calendar', 'gregorian');

        if (! in_array($calendar, ['gregorian', 'hijri'], true) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return response()->json(['message' => 'Parameter tanggal atau kalender tidak valid.'], 422);
        }

        $cacheKey = "mabims_convert_{$calendar}_{$date}";

        $result = Cache::remember($cacheKey, 86400, function () use ($date, $calendar) {
            try {
                $res = Http::timeout(5)->get('https://api.mabims.dev/api/v1/convert', [
                    'date' => $date,
                    'calendar' => $calendar,
                ]);
                if ($res->successful()) {
                    return $res->json();
                }
            } catch (\Throwable $e) {
                // Handled below
            }

            return null;
        });

        if (! $result) {
            return response()->json(['message' => 'Layanan konversi kalender tidak tersedia.'], 503);
        }

        return response()->json($result);
    }

    private function computeHijriFromTaqwim(string $isoDate, array $taqwim): ?array
    {
        $hijriMonths = [
            1 => 'Muharram', 2 => 'Safar', 3 => 'Rabiulawal', 4 => 'Rabiulakhir',
            5 => 'Jumadilawal', 6 => 'Jumadilakhir', 7 => 'Rajab', 8 => 'Syakban',
            9 => 'Ramadan', 10 => 'Syawal', 11 => 'Zulkaidah', 12 => 'Zulhijah',
        ];
        $weekdays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        $matchedKey = null;
        $matchedStart = null;
        foreach ($taqwim as $key => $startIso) {
            if ($startIso <= $isoDate && ($matchedStart === null || $startIso > $matchedStart)) {
                $matchedStart = $startIso;
                $matchedKey = $key;
            }
        }

        if (! $matchedKey || ! $matchedStart) {
            return null;
        }

        [$hYear, $hMonth] = array_map('intval', explode('-', $matchedKey));
        $diffDays = (int) ((strtotime($isoDate) - strtotime($matchedStart)) / 86400);
        $hDay = $diffDays + 1;
        $wIdx = (int) date('w', strtotime($isoDate));

        return [
            'date' => sprintf('%04d-%02d-%02d', $hYear, $hMonth, $hDay),
            'calendar' => 'hijri',
            'day' => $hDay,
            'month' => $hMonth,
            'month_name' => $hijriMonths[$hMonth] ?? '',
            'year' => $hYear,
            'weekday' => $weekdays[$wIdx] ?? '',
        ];
    }
}
