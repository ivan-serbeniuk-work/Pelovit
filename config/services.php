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

    'nova_poshta' => [
        'key' => env('NOVA_POSHTA_API_KEY'),
    ],

    // Замовлення й заявки з сайту → KeyCRM. Без ключа інтеграція вимкнена.
    // id-шники — з довідників CRM замовника: джерело «Сайт», служба доставки
    // (відправник Нової пошти), способи оплати, воронки B2C/B2B.
    'keycrm' => [
        'key' => env('KEYCRM_API_KEY'),
        'url' => env('KEYCRM_API_URL', 'https://openapi.keycrm.app/v1'),
        'source_id' => env('KEYCRM_SOURCE_ID', 8),
        'delivery_service_id' => env('KEYCRM_DELIVERY_SERVICE_ID', 4),
        'payment_cod_id' => env('KEYCRM_PAYMENT_COD_ID', 7),
        'payment_liqpay_id' => env('KEYCRM_PAYMENT_LIQPAY_ID'),
        'order_number_field' => env('KEYCRM_ORDER_NUMBER_FIELD', 'OR_1010'),
        'pipeline_id' => env('KEYCRM_PIPELINE_ID', 2),
        'pipeline_b2b_id' => env('KEYCRM_PIPELINE_B2B_ID', 3),
    ],

    'liqpay' => [
        'public_key' => env('LIQPAY_PUBLIC_KEY'),
        'private_key' => env('LIQPAY_PRIVATE_KEY'),
        'sandbox' => env('LIQPAY_SANDBOX', true),
    ],

];
