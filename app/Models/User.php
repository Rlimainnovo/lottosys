<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Spatie\Permission\Traits\HasRoles;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\HasMedia;

// Evita typo usando alias
use Laravel\Fortify\TwoFactorAuthenticatable as Fortify2FA;

class User extends Authenticatable implements MustVerifyEmail, HasMedia
{
    use HasFactory, SoftDeletes, Notifiable;
    use Fortify2FA;                 // << correto
    use InteractsWithMedia, HasRoles;

    // Spatie Permission
    protected $guard_name = 'web';

    protected $fillable = [
        'email',
        'username',       // login por username
        'password',
        'phone',
        'dob',
        'gender',
        'status',
        'first_name',
        'last_name',
        'postal_code',
        'country_id',
        'state_id',
        'location',
        'about_me',
        'bio',
        'skills',
        'country_code',
        'created_by_id',
        'system_reserve',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'         => 'datetime',
            'two_factor_confirmed_at'   => 'datetime',            
            'password'                  => 'hashed',
            'phone'                     => 'string',
            'status'                    => 'integer',
            'created_by_id'             => 'integer',
        ];
    }

    protected $appends = ['role'];
    protected $with = ['media'];

    protected static function booted()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->created_by_id)) {
                $model->created_by_id = \App\Helpers\Helpers::isUserLogin()
                    ? \App\Helpers\Helpers::getCurrentUserId()
                    : $model->id;
            }
        });
    }

    // --- Mutators ---
    public function setEmailAttribute($value): void
    {
        $this->attributes['email'] = mb_strtolower(trim((string) $value));
    }

    public function setUsernameAttribute($value): void
    {
        $this->attributes['username'] = mb_strtolower(trim((string) $value));
    }

    // --- Accessors ---
    public function getRoleAttribute()
    {
        return $this->roles->first()?->makeHidden(['created_at', 'updated_at', 'pivot']);
    }

    public function getPermissionAttribute()
    {
        return $this->getAllPermissions();
    }

    public function getNameAttribute(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? '')) ?: ($this->email ?? '');
    }

    // --- Relacionamentos ---
    public function country()
    {
        return $this->belongsTo(Country::class,'country_id');
    }
}
