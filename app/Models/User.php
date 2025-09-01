<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    // use HasFactory, Notifiable;
        use HasApiTokens, HasFactory, Notifiable, HasRoles;


    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    // protected $fillable = [
    //     'name',
    //     'email',
    //     'password',
    // ];


      protected $fillable = [
        'first_name', 'last_name', 'email', 'phone', 'password', 
        'avatar_url', 'status', 'preferences' ,'location','avatar' ,'name'
    ];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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



       // Relationships
    public function cook()
    {
        return $this->hasOne(Cook::class);
    }

    public function clientBookings()
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    public function cookBookings()
    {
        return $this->hasManyThrough(Booking::class, Cook::class, 'user_id', 'cook_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function receivedReviews()
    {
        return $this->hasMany(Review::class, 'reviewee_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeVerified($query)
    {
        return $query->whereNotNull('email_verified_at');
    }

    // Accessors
    public function getFullNameAttribute()
    {
        return "{$this->first_name} {$this->last_name}";
    }

    // // Methods
    // public function isCook(): bool
    // {
    //     return $this->cook()->exists();
    // }

    public function markAsActive(): void
    {
        $this->update(['last_active_at' => now()]);
    }



      // Role helper methods (using Spatie)
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isCook(): bool
    {
        return $this->hasRole('cook');
    }

    public function isCustomer(): bool
    {
        return $this->hasRole('customer');
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }

    // Permission helper methods
    public function canManageUsers(): bool
    {
        return $this->hasPermissionTo('manage users');
    }

    public function canManageBookings(): bool
    {
        return $this->hasPermissionTo('manage bookings');
    }

    public function canViewAnalytics(): bool
    {
        return $this->hasPermissionTo('view analytics');
    }

    // Accessors
    // public function getFullNameAttribute(): string
    // {
    //     return $this->name;
    // }

    public function getAvatarUrlAttribute(): string
    {
        return $this->avatar ?: 'https://ui-avatars.com/api/?name=' . urlencode($this->name);
    }

    // Boot method for automatic role assignment
    protected static function boot()
    {
        parent::boot();

        static::created(function ($user) {
            // Assign default customer role if no role is assigned
            if (!$user->roles()->exists()) {
                $user->assignRole('customer');
            }
        });
    }
}
