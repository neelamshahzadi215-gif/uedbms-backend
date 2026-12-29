<?php

namespace Database\Seeders;

use App\Models\DutyServiceLine;
use App\Models\StudentRollSlip;
use Illuminate\Database\Seeder;

class Member3Seeder extends Seeder
{
    public function run(): void
    {
        DutyServiceLine::upsert([
            [
                'id'                   => 1,
                'duty_order_id'        => 1,
                'user_id'              => 1,
                'service_code'         => 'INV-01',
                'description'          => 'Invigilation Duty - Morning Session',
                'units'                => 5.00,
                'rate'                 => 1500.00,
                'amount'               => 7500.00,
                'verification_status'  => 'verified',
                'remuneration_bill_id' => null,
                'locked_at'            => null,
            ],
            [
                'id'                   => 2,
                'duty_order_id'        => 1,
                'user_id'              => 1,
                'service_code'         => 'SUP-02',
                'description'          => 'Supervision Allowance',
                'units'                => 1.00,
                'rate'                 => 2500.00,
                'amount'               => 2500.00,
                'verification_status'  => 'pending',
                'remuneration_bill_id' => null,
                'locked_at'            => null,
            ],
        ], ['id'], ['verification_status', 'amount']);

        StudentRollSlip::upsert([
            [
                'roll_number'     => 'BSCS-22-001',
                'student_name'    => 'Ayesha Tariq',
                'exam_center_id'  => 101,
                'exam_session_id' => 1,
                'qr_hash'         => hash('sha256', 'UEDBMS|101|BSCS-22-001'),
                'is_active'       => true,
            ],
            [
                'roll_number'     => 'BSCS-22-002',
                'student_name'    => 'Bilal Ahmed',
                'exam_center_id'  => 102,
                'exam_session_id' => 1,
                'qr_hash'         => hash('sha256', 'UEDBMS|102|BSCS-22-002'),
                'is_active'       => true,
            ],
        ], ['roll_number'], ['student_name', 'exam_center_id', 'qr_hash', 'is_active']);
    }
}
