<?php

namespace App\Services;

use App\Models\StudentRollSlip;

class QrVerificationService
{
    public function verify(?string $qrHash, ?string $rollNumber, int $assignedCenterId): array
    {
        $slip = null;
        $method = null;

        if (!empty($qrHash)) {
            $slip = StudentRollSlip::where('qr_hash', strtolower(trim($qrHash)))->first();
            $method = 'qr';
        } elseif (!empty($rollNumber)) {
            $slip = StudentRollSlip::where('roll_number', strtoupper(trim($rollNumber)))->first();
            $method = 'manual_roll';
        }

        if (!$slip) {
            return ['valid' => false, 'reason' => 'Roll slip not found.', 'slip' => null, 'method' => $method];
        }

        if (!$slip->is_active) {
            return ['valid' => false, 'reason' => 'Roll slip is inactive.', 'slip' => $slip, 'method' => $method];
        }

        if ((int) $slip->exam_center_id !== $assignedCenterId) {
            return [
                'valid'  => false,
                'reason' => 'Student does not belong to invigilator assigned center.',
                'slip'   => $slip,
                'method' => $method,
            ];
        }

        return ['valid' => true, 'reason' => 'Verified.', 'slip' => $slip, 'method' => $method];
    }
}
