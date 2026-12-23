<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['activo' => true];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function permite(string $clave): bool
    {
        if (! $this->activo || ! $this->role) {
            return false;
        }
        if ($this->role->administrador) {
            return true;
        }
        if (! isset(Role::PERMISOS[$clave])) {
            return false;
        }
        if (in_array($clave, $this->role->permisos, true)) {
            return true;
        }
        if (str_ends_with($clave, '.ver')) {
            foreach ($this->role->permisos as $p) {
                if (isset(Role::PERMISOS[$p]) && str_starts_with($p, explode('.', $clave)[0].'.')) {
                    return true;
                }
            }
        }

        return false;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return app()->environment(['local', 'testing', 'production']) && $this->activo && $this->role !== null;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'activo', 'role_id', 'name',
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
