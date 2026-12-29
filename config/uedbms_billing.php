<?php

return [
    'withholding_tax_rate' => (float) env('UEDBMS_WHT_RATE', 0.10),
    'bill_transitions' => [
        'submitted'    => ['verified'],
        'verified'     => ['approved'],
        'approved'     => ['cheque_ready'],
        'cheque_ready' => ['disbursed'],
        'disbursed'    => [],
    ],
];
