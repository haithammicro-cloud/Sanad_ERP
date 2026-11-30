<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_en',
        'discount_percentage',
    ];

    public function details()
    {
        return $this->hasMany(SubscriptionDetail::class);
    }

    public function getNameAttribute($value)
    {
        if (app()->getLocale() === 'en' && ! empty($this->attributes['name_en'])) {
            return $this->attributes['name_en'];
        }

        return $value;
    }
}
