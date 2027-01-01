<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    /** Modul yang aksesnya bisa diatur super admin untuk peran lain. */
    public const MODULES = [
        'posts', 'categories', 'pengumumans', 'agendas', 'pages', 'leaders', 'testimonials',
        'facilities', 'recognitions', 'media', 'videos', 'hero', 'menus', 'contact-messages',
    ];

    protected $fillable = ['role', 'menu', 'can_access'];

    protected $casts = [
        'can_access' => 'boolean',
    ];

    /** True bila pengguna adalah admin atau diberi akses ke salah satu modul. */
    public static function allows(User $user, string ...$modules): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return static::where('role', $user->role)
            ->whereIn('menu', array_intersect($modules, self::MODULES))
            ->where('can_access', true)
            ->exists();
    }
}
