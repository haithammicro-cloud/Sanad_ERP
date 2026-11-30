<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Entity extends Model
{
    protected $fillable = ['name', 'type', 'description'];

    public function departments()
    {
        return $this->hasMany(Department::class, 'entity_id');
    }

    public function members()
    {
        return $this->hasMany(Member::class, 'entity_id');
    }

    public function scopeInternal($query)
    {
        return $query->where('type', 'internal');
    }

    public function scopeExternal($query)
    {
        return $query->where('type', 'external');
    }

    public function isExternal(): bool
    {
        return $this->type === 'external';
    }

    public function isInternal(): bool
    {
        return $this->type === 'internal';
    }
}
