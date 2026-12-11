<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'name',
        'email',
        'role_id',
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
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasArchivePermission(string $permission): bool
    {
        $role = $this->role;
        if (! $role) {
            return false;
        }
        if ($role->permissions->isNotEmpty()) {
            return $role->permissions->contains('izin', 'arsip.'.$permission);
        }

        return match ($permission) {
            'create', 'upload' => in_array($role->name, ['Admin', 'Staff', 'Editor Arsip'], true),
            'approve', 'reject' => in_array($role->name, ['Pimpinan', 'Validator'], true),
            'export' => in_array($role->name, ['Admin', 'Pimpinan', 'Validator', 'Auditor'], true),
            'restore' => $role->name === 'Admin',
            'view' => in_array($role->name, ['Admin', 'Staff', 'Editor Arsip', 'Viewer', 'Pimpinan', 'Validator', 'Auditor'], true),
            'download' => in_array($role->name, ['Admin', 'Staff', 'Editor Arsip', 'Pimpinan', 'Validator', 'Auditor'], true),
            default => false,
        };
    }

    public function canManageArchive(DataArsip $archive): bool
    {
        return match ($this->role?->name) {
            'Admin', 'Pimpinan', 'Validator' => true,
            'Staff', 'Editor Arsip' => $archive->user_id === $this->id,
            default => false,
        };
    }

    public function archives(): HasMany
    {
        return $this->hasMany(DataArsip::class);
    }
}
