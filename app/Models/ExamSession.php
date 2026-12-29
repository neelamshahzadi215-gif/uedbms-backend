<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSession extends Model
{
    protected $fillable = [
        'title', 'code', 'academic_year', 'exam_type',
        'start_date', 'end_date', 'application_deadline',
        'status', 'description',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'application_deadline' => 'date',
    ];

    public function centers(): HasMany
    {
        return $this->hasMany(ExamCenter::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(DutyApplication::class);
    }
}