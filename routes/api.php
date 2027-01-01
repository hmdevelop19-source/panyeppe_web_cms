<?php

use App\Http\Controllers\Api\AgendaController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FacilityController;
use App\Http\Controllers\Api\LeaderController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\PublicController;
use App\Http\Controllers\Api\RecognitionController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SitemapController;
use App\Http\Controllers\Api\TestimonialController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VideoController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/sitemap.xml', [SitemapController::class, 'index']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login');
Route::get('/public/settings', [PublicController::class, 'getSettings']);
Route::get('/public/home', [PublicController::class, 'getHomeData']);
Route::get('/public/posts', [PublicController::class, 'getPosts']);
Route::get('/public/posts/{slug}', [PublicController::class, 'getPostBySlug']);
Route::get('/public/pages/{slug}', [PublicController::class, 'getPageBySlug']);
Route::get('/public/agendas', [PublicController::class, 'getAgendas']);
Route::get('/public/agendas/{slug}', [PublicController::class, 'getAgendaBySlug']);
Route::get('/public/announcements', [PublicController::class, 'getAnnouncements']);
Route::get('/public/announcements/{slug}', [PublicController::class, 'getAnnouncementBySlug']);
Route::get('/public/categories', [PublicController::class, 'getCategories']);
Route::get('/public/gallery', [PublicController::class, 'getGallery']);
Route::get('/public/videos', [PublicController::class, 'getVideos']);
Route::get('/public/search', [PublicController::class, 'globalSearch'])->middleware('throttle:30,1');
Route::get('/public/menus', [PublicController::class, 'getMenus']);
Route::get('/public/leaders', [LeaderController::class, 'publicIndex']);
Route::get('/public/testimonials', [PublicController::class, 'getTestimonials']);
Route::get('/public/facilities', [PublicController::class, 'getFacilities']);
Route::get('/public/recognitions', [RecognitionController::class, 'publicIndex']);
Route::get('/public/hijri-calendar', [PublicController::class, 'getHijriCalendar']);
Route::get('/public/hijri-convert', [PublicController::class, 'convertHijriDate']);

// Public Contact Form (no auth needed, with rate limiting)
Route::middleware('throttle:5,1')->post('/public/contact', [ContactMessageController::class, 'store']);

// Protected routes
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
    Route::put('/profile', [UserController::class, 'updateProfile']);

    // Dibaca semua pengguna panel agar menu mengikuti matriks izin
    Route::get('/permissions', [PermissionController::class, 'index']);
    Route::get('/admin/stats', [DashboardController::class, 'stats']);

    // Khusus super admin
    Route::middleware('admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/settings', [SettingController::class, 'index']);
        Route::post('/settings', [SettingController::class, 'update']);
        Route::post('/settings/upload-logo', [SettingController::class, 'uploadLogo']);
        Route::apiResource('users', UserController::class);
        Route::post('/permissions', [PermissionController::class, 'update']);
    });

    // Modul di bawah ini mengikuti matriks izin yang diatur super admin
    Route::middleware('module:posts')->group(function () {
        Route::post('/posts/{id}/restore', [PostController::class, 'restore']);
        Route::delete('/posts/{id}/force', [PostController::class, 'forceDelete']);
        Route::apiResource('posts', PostController::class);
    });

    Route::get('/categories', [CategoryController::class, 'index'])->middleware('module:categories,posts');
    Route::apiResource('categories', CategoryController::class)
        ->only(['store', 'update', 'destroy'])
        ->middleware('module:categories');

    Route::middleware('module:pages')->group(function () {
        Route::post('/pages/{id}/restore', [PageController::class, 'restore']);
        Route::delete('/pages/{id}/force', [PageController::class, 'forceDelete']);
        Route::get('/pages/slug/{slug}', [PageController::class, 'getBySlug']);
        Route::apiResource('pages', PageController::class);
    });

    // Pustaka media dibaca oleh pemilih gambar di semua formulir konten
    Route::get('/media', [MediaController::class, 'index'])
        ->middleware('module:media,posts,pages,facilities,recognitions,testimonials,hero');
    Route::middleware('module:media')->group(function () {
        Route::post('/media/bulk-update', [MediaController::class, 'bulkUpdate']);
        Route::apiResource('media', MediaController::class)->only(['store', 'update', 'destroy']);
    });

    Route::middleware('module:agendas')->group(function () {
        Route::post('/agendas/{id}/restore', [AgendaController::class, 'restore']);
        Route::delete('/agendas/{id}/force', [AgendaController::class, 'forceDelete']);
        Route::apiResource('agendas', AgendaController::class);
    });

    Route::middleware('module:pengumumans')->group(function () {
        Route::post('/announcements/{id}/restore', [AnnouncementController::class, 'restore']);
        Route::delete('/announcements/{id}/force', [AnnouncementController::class, 'forceDelete']);
        Route::apiResource('announcements', AnnouncementController::class);
    });

    Route::apiResource('videos', VideoController::class)->middleware('module:videos');
    Route::apiResource('banners', BannerController::class)->middleware('module:hero');
    Route::apiResource('leaders', LeaderController::class)->except('show')->middleware('module:leaders');
    Route::apiResource('testimonials', TestimonialController::class)->middleware('module:testimonials');
    Route::apiResource('facilities', FacilityController::class)->middleware('module:facilities');
    Route::apiResource('recognitions', RecognitionController::class)->middleware('module:recognitions');

    Route::middleware('module:menus')->group(function () {
        Route::post('/menus/reorder', [MenuController::class, 'reorder']);
        Route::get('/menus/pages', [MenuController::class, 'pages']);
        Route::apiResource('menus', MenuController::class);
    });

    Route::middleware('module:contact-messages')->group(function () {
        Route::get('/contact-messages', [ContactMessageController::class, 'index']);
        Route::get('/contact-messages/unread-count', [ContactMessageController::class, 'unreadCount']);
        Route::get('/contact-messages/{contactMessage}', [ContactMessageController::class, 'show']);
        Route::patch('/contact-messages/{contactMessage}/status', [ContactMessageController::class, 'updateStatus']);
        Route::delete('/contact-messages/{contactMessage}', [ContactMessageController::class, 'destroy']);
    });
});
