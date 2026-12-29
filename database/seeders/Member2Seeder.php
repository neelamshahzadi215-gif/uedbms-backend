<?php

namespace Database\Seeders;

use App\Models\CenterVacancy;
use App\Models\ExamCenter;
use App\Models\ExamSession;
use Illuminate\Database\Seeder;

class Member2Seeder extends Seeder
{
    public function run(): void
    {
        $annualSession = ExamSession::updateOrCreate(
            ['code' => 'IUB-ANN-2026'],
            [
                'title' => 'ADA/ADS Annual Examinations 2026',
                'academic_year' => '2026',
                'exam_type' => 'Annual',
                'start_date' => now()->addDays(20)->toDateString(),
             'end_date' => now()->addDays(55)->toDateString(),
             'application_deadline' => now()->addDays(10)->toDateString(),
                'status' => 'published',
                'description' => 'Annual degree examinations across affiliated colleges.',
            ]
        );

        $center1 = ExamCenter::updateOrCreate(
            ['exam_session_id' => $annualSession->id, 'center_code' => 'BWP-001'],
            [
                'name' => 'Govt. Sadiq Egerton Graduate College, Bahawalpur',
                'city' => 'Bahawalpur',
                'district' => 'Bahawalpur',
                'address' => 'Circular Road, Bahawalpur',
                'is_active' => true,
            ]
        );

        $center2 = ExamCenter::updateOrCreate(
            ['exam_session_id' => $annualSession->id, 'center_code' => 'LYH-002'],
            [
                'name' => 'Govt. Associate College, Karor Lal Esan',
                'city' => 'Karor Lal Esan',
                'district' => 'Layyah',
                'address' => 'Main College Road, Karor Lal Esan',
                'is_active' => true,
            ]
        );

        foreach ([$center1, $center2] as $center) {
            CenterVacancy::updateOrCreate(
                ['exam_center_id' => $center->id, 'role_code' => 'SUPT'],
                [
                    'role_title' => 'Center Superintendent',
                    'min_bps' => 19,
                    'max_bps' => 20,
                    'total_slots' => 2,
                    'filled_slots' => 0,
                    'daily_rate' => 3500.00,
                ]
            );

            CenterVacancy::updateOrCreate(
                ['exam_center_id' => $center->id, 'role_code' => 'DEP_SUPT'],
                [
                    'role_title' => 'Deputy Superintendent',
                    'min_bps' => 18,
                    'max_bps' => 19,
                    'total_slots' => 4,
                    'filled_slots' => 1,
                    'daily_rate' => 2500.00,
                ]
            );

            CenterVacancy::updateOrCreate(
                ['exam_center_id' => $center->id, 'role_code' => 'INVIG'],
                [
                    'role_title' => 'Invigilator',
                    'min_bps' => 17,
                    'max_bps' => 18,
                    'total_slots' => 15,
                    'filled_slots' => 3,
                    'daily_rate' => 1800.00,
                ]
            );
        }
    }
}