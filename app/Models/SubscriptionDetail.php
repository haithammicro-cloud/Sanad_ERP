<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_type_id',
        'name',
        'name_en',
    ];

    public function type()
    {
        return $this->belongsTo(SubscriptionType::class, 'subscription_type_id');
    }

    public function subscriptionType()
    {
        return $this->type();
    }

    public function getNameAttribute($value)
    {
        if (app()->getLocale() === 'en' && ! empty($this->attributes['name_en'])) {
            return $this->attributes['name_en'];
        }

        return $value;
    }
}
