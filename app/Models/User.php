<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Pengguna dengan deleted = true otomatis tidak bisa login (lihat HasDeletedFlag). */
#[Fillable(['username', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasDeletedFlag, HasFactory, Notifiable;

    public $timestamps = false;

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    public function hasAccess(string $access): bool
    {
        $this->loadMissing('roles.accesses');

        return $this->roles->contains(fn (Role $role) => $role->accesses->contains('access', $access));
    }

    public function roleLabel(): string
    {
        return $this->roles->pluck('nama')->implode(', ') ?: 'Tanpa role';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
