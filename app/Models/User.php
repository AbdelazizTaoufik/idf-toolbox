<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Notifications\VerifyEmailNotification;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Preset profile picture ids (see public/images/avatars/preset-{id}.svg),
     * mapped to their display label.
     *
     * @var array<int, string>
     */
    public const AVATAR_PRESETS = [
        1 => 'Standard',
        2 => 'Kopftuch',
        3 => 'Vollbart',
        4 => 'Schnurrbart',
        5 => 'Mütze',
        6 => 'Brille',
        7 => 'Sonnenbrille',
        8 => 'Neutral',
    ];

    /**
     * Selectable color themes, mapped to their display label. The key is
     * stored on the user and used as the `data-theme` attribute on <html>.
     *
     * @var array<string, string>
     */
    public const THEMES = [
        'red' => 'Rot',
        'green' => 'Grün',
        'purple' => 'Lila',
        'blue' => 'Blau',
        'yellow' => 'Gelb',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'avatar',
        'avatar_preset',
        'theme',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_admin' => 'boolean',
    ];

    /**
     * Send the email verification notification.
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function adminModules(): BelongsToMany
    {
        return $this->belongsToMany(AdminModule::class, 'admin_module_users')->withTimestamps();
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar_preset) {
            return asset("images/avatars/preset-{$this->avatar_preset}.svg");
        }

        return $this->avatar ? route('avatar', basename($this->avatar)) : null;
    }

    /**
     * Whether the user has been granted access to the given admin module (see AdminModule::LABELS keys).
     * Only meaningful for admins - non-admins never pass the "admin" middleware regardless.
     */
    public function hasModuleAccess(string $key): bool
    {
        return $this->is_admin && $this->adminModules->contains('key', $key);
    }
}
