<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = ['name', 'entity_id', 'description'];

    public function entity()
    {
        return $this->belongsTo(Entity::class, 'entity_id');
    }

    public function members()
    {
        return $this->hasMany(Member::class, 'department_id');
    }
}
