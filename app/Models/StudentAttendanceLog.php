<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentAttendanceLog extends Model
{
    protected $fillable = [
        'student_roll_slip_id',
        'exam_center_id',
        'invigilator_user_id',
        'verification_method',
        'marked_at',
    ];

    protected $casts = [
        'marked_at' => 'datetime',
    ];

    public function rollSlip(): BelongsTo
    {
        return $this->belongsTo(StudentRollSlip::class, 'student_roll_slip_id');
    }
}
