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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // webhook_secret: webhook do Azure Blob. As demais chaves são do login Microsoft (socialiteproviders/microsoft-azure).
    'azure' => [
        'webhook_secret' => env('AZURE_WEBHOOK_SECRET'),
        'client_id' => env('MICROSOFT_CLIENT_ID'),
        'client_secret' => env('MICROSOFT_CLIENT_SECRET'),
        'redirect' => env('MICROSOFT_REDIRECT_URI'),
        // 'common' = contas pessoais e corporativas/escolares
        'tenant' => env('MICROSOFT_TENANT_ID', 'common'),
    ],

    'notaas' => [
        'key' => env('NOTAAS_API_KEY'),
        'webhook_secret' => env('NOTAAS_WEBHOOK_SECRET'),
    ],

    'getnet' => [
        'client_id' => env('GETNET_CLIENT_ID'),
        'client_secret' => env('GETNET_CLIENT_SECRET'),
        'pre_domain' => 'https://api.pre.globalgetnet.com',
        // para onde o banco devolve o cliente após o desafio 3DS
        'three_ds_term_url' => env('GETNET_3DS_TERM_URL'),
        'seller_id' => env('GETNET_SELLER_ID'),
        // nossa URL que recebe os webhooks e o Basic Auth que a Getnet usa ao chamá-la
        'webhook_url' => env('GETNET_WEBHOOK_URL'),
        'webhook_user' => env('GETNET_WEBHOOK_USER'),
        'webhook_password' => env('GETNET_WEBHOOK_PASSWORD'),
    ],
];
