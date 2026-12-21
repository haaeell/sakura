<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, \Spatie\Permission\Traits\HasRoles;

    public function activeRoles()
    {
        $this->loadMissing('roles.permissions');

        return $this->roles->where('active', true);
    }

    public function abilities()
    {
        return $this->activeRoles()->flatMap(fn ($role) => $role->permissions->pluck('name'))->unique()->values();
    }

    public function hasPermissionTo($permission, $guardName = null): bool
    {
        return $this->active && ! $this->must_change_password && $this->abilities()->contains($permission->name ?? $permission);
    }

    public function accessStamp(): string
    {
        return hash('sha256', json_encode([$this->id, $this->activeRoles()->sortBy('id')->pluck('name', 'id'), $this->abilities()->sort()->values()]));
    }

    public function isRoot(): bool
    {
        return $this->activeRoles()->contains('legacy_key', 'superadmin');
    }

    public function roleLabel(): string
    {
        return $this->activeRoles()->pluck('name')->join(', ') ?: 'Tanpa role aktif';
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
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
            'password' => 'hashed', 'active' => 'boolean', 'must_change_password' => 'boolean', 'last_login_at' => 'datetime',
        ];
    }
}
