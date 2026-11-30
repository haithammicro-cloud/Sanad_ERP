<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExitAgePercentage extends Model
{
    use HasFactory;

    protected $fillable = [
        'exit_age',
        'age',
        'percentage',
        'effective_from',
    ];

    protected static function booted(): void
    {
        static::saving(function ($model) {
            if (! empty($model->exit_age) && empty($model->age)) {
                $model->age = $model->exit_age;
            } elseif (! empty($model->age) && empty($model->exit_age)) {
                $model->exit_age = $model->age;
            }
        });
    }
}
