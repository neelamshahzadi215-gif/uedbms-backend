<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocument extends Model
{
    protected $fillable = [
        'duty_application_id', 'document_type', 'disk', 'file_path',
        'original_name', 'mime_type', 'file_size_bytes',
        'sha256_hash', 'exif_stripped', 'uploaded_at',
    ];

    protected $casts = [
        'exif_stripped' => 'boolean',
        'uploaded_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(DutyApplication::class, 'duty_application_id');
    }
}