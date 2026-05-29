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

    'payments' => [
        'wechat' => [
            'merchant_id' => env('WECHAT_PAY_MERCHANT_ID'),
            'app_id' => env('WECHAT_PAY_APP_ID'),
            'private_key' => env('WECHAT_PAY_PRIVATE_KEY'),
            'certificate' => env('WECHAT_PAY_CERTIFICATE'),
            'notify_url' => env('WECHAT_PAY_NOTIFY_URL'),
            'notify_secret' => env('WECHAT_PAY_NOTIFY_SECRET'),
        ],
        'alipay' => [
            'merchant_id' => env('ALIPAY_MERCHANT_ID'),
            'app_id' => env('ALIPAY_APP_ID'),
            'private_key' => env('ALIPAY_PRIVATE_KEY'),
            'public_key' => env('ALIPAY_PUBLIC_KEY'),
            'notify_url' => env('ALIPAY_NOTIFY_URL'),
            'notify_secret' => env('ALIPAY_NOTIFY_SECRET'),
        ],
    ],

];
