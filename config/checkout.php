<?php

return [
    'bank_transfer_qr' => env('BANK_TRANSFER_QR'),
    'vietqr' => [
        'bank_id' => env('VIETQR_BANK_ID', 'MB'),
        'account_no' => env('VIETQR_ACCOUNT_NO', '1254020204'),
        'account_name' => env('VIETQR_ACCOUNT_NAME', 'LUNA JEWELRY'),
        'template' => env('VIETQR_TEMPLATE', 'compact2'),
    ],
];
