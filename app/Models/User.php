<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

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
            'password' => 'hashed',
        ];
    }

    /**
     * علاقة المستخدم بالأدوار
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_role');
    }

    /**
     * فحص الدور
     */
    public function hasRole($roles): bool
    {
        if (is_string($roles)) {
            return $this->roles->contains('name', $roles);
        }

        if (is_array($roles)) {
            return (bool) $this->roles->whereIn('name', $roles)->count();
        }

        return false;
    }

    /**
     * مصفوفة الصلاحيات المحملة في الذاكرة لمنع الاستعلامات المتكررة (N+1 Permission Cache)
     */
    protected ?array $cachedPermissionNames = null;

    public function unsetRelation($relation)
    {
        if ($relation === 'roles') {
            $this->cachedPermissionNames = null;
        }

        return parent::unsetRelation($relation);
    }

    public function flushCachedPermissions(): self
    {
        $this->cachedPermissionNames = null;
        $this->unsetRelation('roles');
        return $this;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    /**
     * فحص الصلاحية التفصيلية
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        if ($this->cachedPermissionNames === null) {
            $this->loadMissing('roles.permissions');
            $this->cachedPermissionNames = $this->roles
                ->flatMap(fn ($role) => $role->permissions->pluck('name'))
                ->unique()
                ->toArray();
        }

        return in_array($permission, $this->cachedPermissionNames, true);
    }
}
