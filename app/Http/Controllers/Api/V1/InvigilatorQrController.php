<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\StudentAttendanceLog;
use App\Services\QrVerificationService;
use Illuminate\Http\Request;

class InvigilatorQrController extends Controller
{
    public function __construct(private readonly QrVerificationService $qrService)
    {
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'exam_center_id' => ['required', 'integer', 'min:1'],
            'qr_hash'        => ['nullable', 'string', 'max:128', 'required_without:roll_number'],
            'roll_number'    => ['nullable', 'string', 'max:50', 'required_without:qr_hash'],
        ]);

        $result = $this->qrService->verify(
            $validated['qr_hash'] ?? null,
            $validated['roll_number'] ?? null,
            (int) $validated['exam_center_id']
        );

        if (!$result['valid']) {
            return ApiResponse::error($result['reason'], [
                'verification_method' => $result['method'],
            ], 422);
        }

        return ApiResponse::success([
            'valid'               => true,
            'verification_method' => $result['method'],
            'roll_slip'           => $result['slip'],
        ], 'Roll slip verified.');
    }

    public function markPresent(Request $request)
    {
        $validated = $request->validate([
            'exam_center_id' => ['required', 'integer', 'min:1'],
            'qr_hash'        => ['nullable', 'string', 'max:128', 'required_without:roll_number'],
            'roll_number'    => ['nullable', 'string', 'max:50', 'required_without:qr_hash'],
        ]);

        $centerId = (int) $validated['exam_center_id'];
        $result = $this->qrService->verify(
            $validated['qr_hash'] ?? null,
            $validated['roll_number'] ?? null,
            $centerId
        );

        if (!$result['valid']) {
            return ApiResponse::error($result['reason'], null, 422);
        }

        $slip = $result['slip'];

        $existing = StudentAttendanceLog::where('student_roll_slip_id', $slip->id)
            ->where('exam_center_id', $centerId)
            ->first();

        if ($existing) {
            return ApiResponse::error('Attendance already marked for this student at this center.', [
                'attendance_id' => $existing->id,
                'marked_at'     => $existing->marked_at,
            ], 409);
        }

        $log = StudentAttendanceLog::create([
            'student_roll_slip_id' => $slip->id,
            'exam_center_id'       => $centerId,
            'invigilator_user_id'  => $request->user()->id,
            'verification_method'  => $result['method'],
            'marked_at'            => now(),
        ]);

        return ApiResponse::success($log->load('rollSlip'), 'Student marked present.', 201);
    }
}
