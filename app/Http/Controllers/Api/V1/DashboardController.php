<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CenterVacancy;
use App\Models\DutyApplication;
use App\Models\DutyOrder;
use App\Models\ExamSession;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $userBps = (int) preg_replace('/\D/', '', (string) $user->bps_scale);

        $publishedSessionsCount = ExamSession::where('status', 'published')->count();

        $eligibleVacanciesCount = $userBps > 0
            ? CenterVacancy::where('min_bps', '<=', $userBps)
                ->where('max_bps', '>=', $userBps)
                ->whereColumn('filled_slots', '<', 'total_slots')
                ->whereHas('center', fn ($q) => $q->where('is_active', true)
                    ->whereHas('session', fn ($sq) => $sq->where('status', 'published')))
                ->count()
            : 0;

        $applicationsQuery = DutyApplication::where('user_id', $user->id);

        $counts = [
            'published_sessions' => $publishedSessionsCount,
            'eligible_vacancies' => $eligibleVacanciesCount,
            'total_applications' => (clone $applicationsQuery)->count(),
            'pending_noc'        => (clone $applicationsQuery)->whereIn('status', ['noc_draft', 'noc_rejected'])->count(),
            'under_scrutiny'     => (clone $applicationsQuery)->whereIn('status', ['noc_submitted', 'under_scrutiny'])->count(),
            'issued_orders'      => DutyOrder::where('user_id', $user->id)->count(),
        ];

        $recentApplications = DutyApplication::with(['session:id,title,code', 'center:id,name,city', 'vacancy:id,role_title,daily_rate'])
            ->where('user_id', $user->id)
            ->latest()
            ->take(3)
            ->get();

        $upcomingDuty = DutyOrder::with(['session:id,title,code', 'center:id,name,city,address'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['issued', 'active'])
            ->orderBy('duty_start_date')
            ->first();

        return ApiResponse::success([
            'profile' => [
                'name'                 => $user->name,
                'bps_scale'            => $user->bps_scale,
                'designation'          => $user->designation,
                'college_name'         => $user->college_name,
                'profile_completeness' => $user->profile_completeness,
            ],
            'counts'              => $counts,
            'recent_applications' => $recentApplications,
            'upcoming_duty'       => $upcomingDuty,
        ], 'Dashboard summary fetched.');
    }
}