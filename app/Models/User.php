<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    // 'role' sengaja TIDAK dimasukkan ke $fillable agar tidak bisa diisi lewat request.
    protected $fillable = ['name', 'email', 'password', 'id_sekolah'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function hasRole(Role|string ...$roles): bool
    {
        $values = array_map(fn($r) => $r instanceof Role ? $r->value : $r, $roles);

        return in_array($this->role?->value, $values, true);
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            Role::SuperAdmin => 'superadmin.dashboard',
            Role::Admin => 'admin.dashboard',
            default => 'beranda',
        };
    }
    public function sekolah(): BelongsTo
    {
        return $this->belongsTo(Sekolah::class, 'id_sekolah', 'id_sekolah');
    }
}
