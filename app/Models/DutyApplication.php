<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DutyApplication extends Model
{
    protected $fillable = [
        'user_id', 'exam_session_id', 'exam_center_id', 'center_vacancy_id',
        'application_no', 'snapshot_json', 'status',
        'rejection_reason', 'submitted_at', 'reviewed_at',
    ];

    protected $casts = [
        'snapshot_json' => 'array',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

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

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(CenterVacancy::class, 'center_vacancy_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function dutyOrder(): HasOne
    {
        return $this->hasOne(DutyOrder::class);
    }

public const VALID_TRANSITIONS = [
        'noc_draft'      => ['noc_submitted'],
        'noc_submitted'  => ['under_scrutiny', 'noc_rejected'],
        'under_scrutiny' => ['noc_rejected', 'order_issued'],
        'noc_rejected'   => ['noc_submitted'],
        'order_issued'   => [],
    ];

    public function canTransitionTo(string $nextStatus): bool
    {
        return in_array($nextStatus, self::VALID_TRANSITIONS[$this->status] ?? [], true);
    }

}