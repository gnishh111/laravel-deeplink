<?php

return [
    'app_name' => env('DEEPLINK_APP_NAME', env('APP_NAME', 'App')),

    'scheme' => env('DEEPLINK_SCHEME', 'myapp'),

    'route_prefix' => env('DEEPLINK_ROUTE_PREFIX', 'l'),

    'api_prefix' => env('DEEPLINK_API_PREFIX', 'api/v1/deep-links'),

    'auth_middleware' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('DEEPLINK_AUTH_MIDDLEWARE', 'auth:sanctum'))
    ))),

    'table' => env('DEEPLINK_TABLE', 'deep_links'),

    'code_length' => (int) env('DEEPLINK_CODE_LENGTH', 6),

    'android_package' => env('DEEPLINK_ANDROID_PACKAGE', ''),

    'android_sha256' => env('DEEPLINK_ANDROID_SHA256', ''),

    'ios_app_store_url' => env('DEEPLINK_IOS_APP_STORE_URL', ''),

    'ios_team_id' => env('DEEPLINK_IOS_TEAM_ID', ''),

    'ios_bundle_id' => env('DEEPLINK_IOS_BUNDLE_ID', ''),

    'fallback_web_url' => env('DEEPLINK_FALLBACK_WEB_URL', env('APP_URL', '/')),

    'share_message_template' => env(
        'DEEPLINK_SHARE_MESSAGE',
        'Join :app using my referral link: :url (Referral Code: :code)'
    ),

    'branding' => [
        'primary_color' => env('DEEPLINK_PRIMARY_COLOR', '#111827'),
        'accent_color'  => env('DEEPLINK_ACCENT_COLOR', '#2563EB'),
        'logo_url'      => env('DEEPLINK_LOGO_URL', ''),
    ],
];
