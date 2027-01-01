<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'google_id',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * With verification switched off (auth.verification_required) everyone counts as
     * verified, so the `verified` middleware lets them through and no email is sent.
     * isAdmin() reads email_verified_at itself and is not affected.
     */
    public function hasVerifiedEmail(): bool
    {
        return ! config('auth.verification_required') || $this->email_verified_at !== null;
    }

    /**
     * Matching the email isn't enough on its own: the account must also have signed in
     * with Google and have a verified email, so a password sign-up can't claim it.
     */
    public function isAdmin(): bool
    {
        return $this->google_id !== null
            && $this->email_verified_at !== null
            && in_array(strtolower($this->email), config('app.admin_emails'), true);
    }

    public function userPage()
    {
        return $this->hasOne(UserPage::class);
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function revenues()
    {
        return $this->hasMany(Revenue::class);
    }
}
