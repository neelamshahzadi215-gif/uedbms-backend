<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\ChequeDisbursement;
use App\Models\DutyServiceLine;
use App\Models\RemunerationBill;
use App\Services\TaxCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BillingController extends Controller
{
    public function __construct(private readonly TaxCalculationService $taxService)
    {
    }

    public function claimEligibility(Request $request, int $orderId)
    {
        $userId = (int) $request->user()->id;

        $lines = DutyServiceLine::where('duty_order_id', $orderId)
            ->where('user_id', $userId)
            ->get();

        $eligibleLines = $lines->where('verification_status', 'verified')
            ->whereNull('remuneration_bill_id');

        $totals = $this->taxService->calculateFromLines($eligibleLines);

        return ApiResponse::success([
            'duty_order_id'   => $orderId,
            'eligible'        => $eligibleLines->isNotEmpty(),
            'eligible_count'  => $eligibleLines->count(),
            'gross_amount'    => $totals['gross_amount'],
            'tax_rate'        => $totals['tax_rate'],
            'withholding_tax' => $totals['withholding_tax'],
            'net_payable'     => $totals['net_payable'],
            'lines'           => $eligibleLines->values(),
        ], 'Claim eligibility checked.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'duty_order_id'      => ['required', 'integer', 'min:1'],
            'service_line_ids'   => ['required', 'array', 'min:1'],
            'service_line_ids.*' => ['integer', 'distinct'],
        ]);

        $userId = (int) $request->user()->id;

        try {
            $bill = DB::transaction(function () use ($validated, $userId) {
                $lines = DutyServiceLine::where('duty_order_id', $validated['duty_order_id'])
                    ->where('user_id', $userId)
                    ->whereIn('id', $validated['service_line_ids'])
                    ->lockForUpdate()
                    ->get();

                if ($lines->count() !== count($validated['service_line_ids'])) {
                    throw new \RuntimeException('One or more service lines were not found for this duty order.');
                }

                foreach ($lines as $line) {
                    if ($line->verification_status !== 'verified') {
                        throw new \RuntimeException("Service line #{$line->id} is not verified.");
                    }
                    if (!is_null($line->remuneration_bill_id)) {
                        throw new \RuntimeException("Service line #{$line->id} is already billed.");
                    }
                }

                $totals = $this->taxService->calculateFromLines($lines);

                $bill = RemunerationBill::create([
                    'bill_number'     => 'BILL-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
                    'duty_order_id'   => $validated['duty_order_id'],
                    'user_id'         => $userId,
                    'gross_amount'    => $totals['gross_amount'],
                    'tax_rate'        => $totals['tax_rate'],
                    'withholding_tax' => $totals['withholding_tax'],
                    'net_payable'     => $totals['net_payable'],
                    'status'          => 'submitted',
                    'submitted_at'    => now(),
                ]);

                DutyServiceLine::whereIn('id', $lines->pluck('id'))->update([
                    'remuneration_bill_id' => $bill->id,
                    'locked_at'            => now(),
                ]);

                return $bill->load(['serviceLines', 'chequeDisbursement']);
            });

            return ApiResponse::success($bill, 'Remuneration bill submitted.', 201);
        } catch (\RuntimeException $e) {
            return ApiResponse::error($e->getMessage(), null, 409);
        }
    }

    public function index(Request $request)
    {
        $bills = RemunerationBill::with(['chequeDisbursement'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return ApiResponse::success($bills, 'Bills fetched.');
    }

    public function transitionStatus(Request $request, int $billId)
    {
        $validated = $request->validate([
            'status'        => ['required', 'in:verified,approved,cheque_ready,disbursed'],
            'cheque_number' => ['required_if:status,cheque_ready', 'nullable', 'string', 'max:60'],
            'bank_name'     => ['required_if:status,cheque_ready', 'nullable', 'string', 'max:120'],
        ]);

        $allowedMap = config('uedbms_billing.bill_transitions');

        return DB::transaction(function () use ($billId, $validated, $allowedMap) {
            $bill = RemunerationBill::with('chequeDisbursement')
                ->lockForUpdate()
                ->findOrFail($billId);

            $nextStatus = $validated['status'];
            $allowedNext = $allowedMap[$bill->status] ?? [];

            if (!in_array($nextStatus, $allowedNext, true)) {
                return ApiResponse::error(
                    "Invalid status transition from {$bill->status} to {$nextStatus}.",
                    null,
                    422
                );
            }

            $updates = ['status' => $nextStatus];
            if ($nextStatus === 'verified') {
                $updates['verified_at'] = now();
            }
            if ($nextStatus === 'approved') {
                $updates['approved_at'] = now();
            }

            $bill->update($updates);

            if ($nextStatus === 'cheque_ready') {
                ChequeDisbursement::updateOrCreate(
                    ['remuneration_bill_id' => $bill->id],
                    [
                        'cheque_number' => $validated['cheque_number'],
                        'bank_name'     => $validated['bank_name'],
                        'amount'        => $bill->net_payable,
                        'status'        => 'issued',
                        'issued_at'     => now(),
                    ]
                );
            }

            if ($nextStatus === 'disbursed' && $bill->chequeDisbursement) {
                $bill->chequeDisbursement->update([
                    'status'       => 'cleared',
                    'disbursed_at' => now(),
                ]);
            }

            return ApiResponse::success($bill->fresh(['serviceLines', 'chequeDisbursement']), 'Bill status updated.');
        });
    }
}
