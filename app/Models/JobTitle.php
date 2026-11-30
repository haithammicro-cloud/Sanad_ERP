<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobTitle extends Model
{
    protected $fillable = ['name'];

    public function members()
    {
        return $this->hasMany(Member::class, 'job_title_id');
    }
}
