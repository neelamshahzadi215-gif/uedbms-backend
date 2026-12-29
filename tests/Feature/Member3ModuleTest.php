<?php

namespace Tests\Feature;

use App\Models\DutyServiceLine;
use App\Models\StudentRollSlip;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Member3ModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_claim_eligibility_and_bill_creation_with_tax(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $line1 = DutyServiceLine::create([
            'duty_order_id'       => 10,
            'user_id'             => $user->id,
            'service_code'        => 'INV-01',
            'description'         => 'Invigilation Duty',
            'units'               => 5,
            'rate'                => 1500,
            'amount'              => 7500,
            'verification_status' => 'verified',
        ]);

        DutyServiceLine::create([
            'duty_order_id'       => 10,
            'user_id'             => $user->id,
            'service_code'        => 'SUP-02',
            'description'         => 'Pending Allowance',
            'units'               => 1,
            'rate'                => 2500,
            'amount'              => 2500,
            'verification_status' => 'pending',
        ]);

        $this->getJson('/api/v1/duty-orders/10/claim-eligibility')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'eligible'        => true,
                    'eligible_count'  => 1,
                    'gross_amount'    => 7500,
                    'withholding_tax' => 750,
                    'net_payable'     => 6750,
                ],
            ]);

        $billResponse = $this->postJson('/api/v1/bills', [
            'duty_order_id'    => 10,
            'service_line_ids' => [$line1->id],
        ])
            ->assertCreated()
            ->assertJson([
                'success' => true,
                'data' => [
                    'status'          => 'submitted',
                    'gross_amount'    => 7500,
                    'withholding_tax' => 750,
                    'net_payable'     => 6750,
                ],
            ]);

        $this->postJson('/api/v1/bills', [
            'duty_order_id'    => 10,
            'service_line_ids' => [$line1->id],
        ])->assertStatus(409);

        $billId = $billResponse->json('data.id');

        $this->patchJson("/api/v1/bills/{$billId}/status", [
            'status' => 'approved',
        ])->assertStatus(422);

        $this->patchJson("/api/v1/bills/{$billId}/status", ['status' => 'verified'])->assertOk();
        $this->patchJson("/api/v1/bills/{$billId}/status", ['status' => 'approved'])->assertOk();
        $this->patchJson("/api/v1/bills/{$billId}/status", [
            'status'        => 'cheque_ready',
            'cheque_number' => 'CHQ-9001',
            'bank_name'     => 'HBL',
        ])
            ->assertOk()
            ->assertJsonPath('data.cheque_disbursement.cheque_number', 'CHQ-9001');

        $this->patchJson("/api/v1/bills/{$billId}/status", ['status' => 'disbursed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'disbursed')
            ->assertJsonPath('data.cheque_disbursement.status', 'cleared');
    }

    public function test_qr_verification_center_mismatch_and_duplicate_attendance(): void
    {
        $invigilator = User::factory()->create();
        Sanctum::actingAs($invigilator);

        $qrHash = hash('sha256', 'UEDBMS|101|BSCS-22-001');

        StudentRollSlip::create([
            'roll_number'    => 'BSCS-22-001',
            'student_name'   => 'Ayesha Tariq',
            'exam_center_id' => 101,
            'qr_hash'        => $qrHash,
            'is_active'      => true,
        ]);

        $this->postJson('/api/v1/invigilator/roll-slip/verify', [
            'exam_center_id' => 102,
            'qr_hash'        => $qrHash,
        ])->assertStatus(422);

        $this->postJson('/api/v1/invigilator/roll-slip/verify', [
            'exam_center_id' => 101,
            'qr_hash'        => $qrHash,
        ])->assertOk();

        $this->postJson('/api/v1/invigilator/roll-slip/mark-present', [
            'exam_center_id' => 101,
            'roll_number'    => 'BSCS-22-001',
        ])->assertCreated();

        $this->postJson('/api/v1/invigilator/roll-slip/mark-present', [
            'exam_center_id' => 101,
            'roll_number'    => 'BSCS-22-001',
        ])->assertStatus(409);
    }
}
