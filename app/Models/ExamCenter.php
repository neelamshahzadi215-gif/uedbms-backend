<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamCenter extends Model
{
    protected $fillable = [
        'exam_session_id', 'center_code', 'name', 'city',
        'district', 'address', 'latitude', 'longitude', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function vacancies(): HasMany
    {
        return $this->hasMany(CenterVacancy::class);
    }
}