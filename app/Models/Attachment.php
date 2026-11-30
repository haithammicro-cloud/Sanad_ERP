<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attachment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'title',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
        'uploaded_by',
    ];

    /**
     * العلاقة متعددة الأشكال مع الكيان الأصلي (سند، قيد، عضو، مطالبة، إلخ)
     */
    public function attachable()
    {
        return $this->morphTo();
    }

    /**
     * المستخدم الذي قام برفع المستند
     */
    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * فحص هل المستند عبارة عن صورة
     */
    public function isImage(): bool
    {
        return str_starts_with($this->mime_type ?? '', 'image/');
    }

    /**
     * فحص هل المستند PDF
     */
    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    /**
     * الحجم بصيغة مقروءة (كيلوبايت / ميجابايت)
     */
    public function formattedSize(): string
    {
        if ($this->file_size >= 1048576) {
            return number_format($this->file_size / 1048576, 2).' ميجابايت';
        }

        return number_format($this->file_size / 1024, 1).' كيلوبايت';
    }
}
