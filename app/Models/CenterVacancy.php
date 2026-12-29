<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CenterVacancy extends Model
{
    protected $fillable = [
        'exam_center_id', 'role_title', 'role_code',
        'min_bps', 'max_bps', 'total_slots', 'filled_slots', 'daily_rate',
    ];

    public function center(): BelongsTo
    {
        return $this->belongsTo(ExamCenter::class, 'exam_center_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(DutyApplication::class);
    }

    public function getAvailableSlotsAttribute(): int
    {
        return max(0, $this->total_slots - $this->filled_slots);
    }
}