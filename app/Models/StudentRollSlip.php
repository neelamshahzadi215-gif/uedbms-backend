<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentRollSlip extends Model
{
    protected $fillable = [
        'roll_number',
        'student_name',
        'exam_center_id',
        'exam_session_id',
        'qr_hash',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(StudentAttendanceLog::class);
    }
}
