<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DutyOrder extends Model
{
    protected $fillable = [
        'duty_application_id', 'user_id', 'exam_session_id', 'exam_center_id',
        'order_number', 'duty_role', 'reporting_date', 'duty_start_date',
        'duty_end_date', 'reporting_time', 'qr_token', 'pdf_path',
        'status', 'issued_at',
    ];

    protected $casts = [
        'reporting_date' => 'date',
        'duty_start_date' => 'date',
        'duty_end_date' => 'date',
        'issued_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(DutyApplication::class, 'duty_application_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ExamSession::class, 'exam_session_id');
    }

    public function center(): BelongsTo
    {
        return $this->belongsTo(ExamCenter::class, 'exam_center_id');
    }
}