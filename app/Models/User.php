<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable {
        hasPermissionTo as private permisoSpatie;
    }

    protected $attributes = ['activo' => true];

    public function hasPermissionTo($permission, $guardName = null): bool
    {
        return $this->activo && $this->permisoSpatie($permission, $guardName);
    }

    public function permite(string $clave): bool
    {
        return $this->activo && $this->can($clave);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return app()->environment(['local', 'testing', 'production']) && $this->activo && $this->roles->isNotEmpty();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'activo', 'name',
        'email',
        'password',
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
            'activo' => 'boolean', 'password' => 'hashed',
        ];
    }
}
