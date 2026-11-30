<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataMigrationRow extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'row_index',
        'national_id',
        'raw_data',
        'parsed_data',
        'validation_status',
        'validation_messages',
        'is_committed',
        'committed_at',
    ];

    protected $casts = [
        'raw_data' => 'array',
        'parsed_data' => 'array',
        'validation_messages' => 'array',
        'is_committed' => 'boolean',
        'row_index' => 'integer',
        'committed_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(DataMigrationBatch::class, 'batch_id');
    }
}
