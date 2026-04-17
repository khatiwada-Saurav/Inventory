<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'khalti' => [
        'secret_key'   => env('KHALTI_SECRET_KEY'),
        'initiate_url' => env('KHALTI_INITIATE_URL', 'https://dev.khalti.com/api/v2/epayment/initiate/'),
        'lookup_url'   => env('KHALTI_LOOKUP_URL',   'https://dev.khalti.com/api/v2/epayment/lookup/'),
    ],

    'fonepay' => [
        'merchant_code' => env('FONEPAY_MERCHANT_CODE', 'NBQM'),
        'secret_key'    => env('FONEPAY_SECRET_KEY'),
        'payment_url'   => env('FONEPAY_PAYMENT_URL', 'https://dev-clientapi.fonepay.com/api/merchantRequest'),
        'username'      => env('FONEPAY_USERNAME'),
        'password'      => env('FONEPAY_PASSWORD'),
        'qr_url'        => env('FONEPAY_QR_URL', 'https://dev-merchantapi.fonepay.com/api/merchant/merchantDetailsForThirdParty/thirdPartyDynamicQrDownload'),
    ],

    'esewa' => [
        'product_code' => env('ESEWA_PRODUCT_CODE', 'EPAYTEST'),
        'secret'       => env('ESEWA_SECRET_KEY'),
        'payment_url'  => env('ESEWA_PAYMENT_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form'),
        'status_url'   => env('ESEWA_STATUS_URL', 'https://rc.esewa.com.np/api/epay/transaction/status/'),
    ],

];
