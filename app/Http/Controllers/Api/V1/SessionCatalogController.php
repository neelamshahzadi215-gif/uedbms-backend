<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ExamSessionResource;
use App\Models\DutyApplication;
use App\Models\ExamSession;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionCatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sessions = ExamSession::where('status', 'published')
            ->withCount(['centers' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('start_date')
            ->get();

        return ApiResponse::success([
            'sessions' => ExamSessionResource::collection($sessions),
        ], 'Published exam sessions retrieved.');
    }

    public function centers(Request $request, int $id): JsonResponse
    {
        $session = ExamSession::where('status', 'published')->find($id);

        if (! $session) {
            return ApiResponse::error('Published exam session not found.', 404);
        }

        $user = $request->user();
        $userBps = (int) preg_replace('/\D/', '', (string) $user->bps_scale);

        $appliedVacancyIds = DutyApplication::where('user_id', $user->id)
            ->where('exam_session_id', $session->id)
            ->pluck('center_vacancy_id')
            ->all();

        $centers = $session->centers()
            ->where('is_active', true)
            ->when($request->filled('city'), fn ($q) => $q->where('city', 'like', '%' . $request->query('city') . '%'))
            ->with(['vacancies' => function ($query) use ($userBps) {
                if ($userBps > 0) {
                    $query->where('min_bps', '<=', $userBps)
                          ->where('max_bps', '>=', $userBps);
                } else {
                    $query->whereRaw('1 = 0');
                }
            }])
            ->get()
            ->map(function ($center) use ($appliedVacancyIds) {
                $center->vacancies->transform(function ($vacancy) use ($appliedVacancyIds) {
                    $vacancy->available_slots = $vacancy->available_slots;
                    $vacancy->already_applied = in_array($vacancy->id, $appliedVacancyIds, true);
                    return $vacancy;
                });

                return $center;
            });

        return ApiResponse::success([
            'session'  => new ExamSessionResource($session),
            'user_bps' => $user->bps_scale,
            'centers'  => $centers,
        ], 'Exam centers and BPS-eligible vacancies retrieved.');
    }
}