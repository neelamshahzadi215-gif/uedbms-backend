<?php

namespace App\Services;

use Illuminate\Support\Collection;

class TaxCalculationService
{
    public function calculateFromLines(Collection $lines, ?float $customTaxRate = null): array
    {
        $rate = $customTaxRate ?? (float) config('uedbms_billing.withholding_tax_rate', 0.10);
        $grossCents = 0;

        foreach ($lines as $line) {
            $grossCents += (int) round(((float) $line->amount) * 100);
        }

        $whtCents = (int) round($grossCents * $rate);
        $netCents = $grossCents - $whtCents;

        return [
            'gross_amount'    => round($grossCents / 100, 2),
            'tax_rate'        => round($rate, 4),
            'withholding_tax' => round($whtCents / 100, 2),
            'net_payable'     => round($netCents / 100, 2),
        ];
    }
}
