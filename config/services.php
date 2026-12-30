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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL') . '/auth/google/callback'),
        'android_client_id' => env('GOOGLE_ANDROID_CLIENT_ID'),
        'ios_client_id' => env('GOOGLE_IOS_CLIENT_ID'),
    ],

    'twitter' => [
        'client_id' => env('TWITTER_CLIENT_ID'),
        'client_secret' => env('TWITTER_CLIENT_SECRET'),
        'redirect' => env('TWITTER_REDIRECT_URI', env('APP_URL') . '/auth/twitter/callback'),
    ],

    /*
    | Sign in with Apple (native app uses identity token; web uses redirect).
    | Optional: key_id, team_id, private_key for JWT client_secret generation — see socialiteproviders/apple docs.
    */
    'apple' => [
        'client_id' => env('APPLE_CLIENT_ID'),
        'client_secret' => env('APPLE_CLIENT_SECRET'),
        'redirect' => env('APPLE_REDIRECT_URI', env('APP_URL') . '/auth/apple/callback'),
        'key_id' => env('APPLE_KEY_ID'),
        'team_id' => env('APPLE_TEAM_ID'),
        'private_key' => env('APPLE_PRIVATE_KEY'),
        'passphrase' => env('APPLE_PASSPHRASE'),
        'iap_shared_secret' => env('APPLE_IAP_SHARED_SECRET'),
        'iap_key_id' => env('APPLE_IAP_KEY_ID'),
        'iap_issuer_id' => env('APPLE_IAP_ISSUER_ID'),
        'iap_private_key_path' => env('APPLE_IAP_PRIVATE_KEY_PATH', storage_path('app/apple/SubscriptionKey_' . env('APPLE_IAP_KEY_ID') . '.p8')),
        'iap_bundle_id' => env('APPLE_IAP_BUNDLE_ID', 'com.education.coursesApp'),
        // App Store Connect API key (Team key, App Manager role) used to create IAP products.
        'asc_key_id' => env('APPLE_ASC_KEY_ID'),
        'asc_private_key_path' => env('APPLE_ASC_PRIVATE_KEY_PATH', storage_path('app/apple/AuthKey_' . env('APPLE_ASC_KEY_ID') . '.p8')),
        // Course prices are stored in SAR, so Saudi Arabia is the base price territory.
        'asc_base_territory' => env('APPLE_ASC_BASE_TERRITORY', 'SAU'),
        'asc_review_screenshot_path' => env('APPLE_ASC_REVIEW_SCREENSHOT_PATH', storage_path('app/apple/iap-review-screenshot.png')),
    ],

    /*
    | Google Play Billing: purchase verification (Android app) and automatic
    | in-app product provisioning for paid courses via the Android Publisher API.
    */
    'google_play' => [
        'package_name' => env('GOOGLE_PLAY_PACKAGE_NAME', 'com.education.coursesApp'),
        // Relative env values are anchored to base_path() so this resolves the same
        // whether it's read from `php artisan` (cwd = app root) or a web request
        // (cwd = public/, since that's the actual document root on this server).
        'service_account_path' => ($p = env('GOOGLE_PLAY_SERVICE_ACCOUNT_PATH'))
            ? (str_starts_with($p, '/') || preg_match('#^[A-Za-z]:[\\\\/]#', $p) ? $p : base_path($p))
            : storage_path('app/google/play-service-account.json'),
        'default_currency' => env('GOOGLE_PLAY_DEFAULT_CURRENCY', 'SAR'),
        'product_id_prefix' => env('GOOGLE_PLAY_PRODUCT_ID_PREFIX', 'course_'),
        // Full public URL of the RTDN webhook below — must exactly match the audience
        // configured on the Pub/Sub push subscription that delivers notifications to it.
        'rtdn_audience' => env('GOOGLE_PLAY_RTDN_AUDIENCE', env('APP_URL') . '/webhook/google-play'),
    ],

    /*
    | Google Analytics Data API (GA4) — site traffic reports in the admin panel.
    | The service account needs Viewer access on the GA4 property.
    */
    'google_analytics' => [
        'property_id' => env('ANALYTICS_PROPERTY_ID'),
        'credentials_path' => ($p = env('ANALYTICS_CREDENTIALS_PATH'))
            ? (str_starts_with($p, '/') || preg_match('#^[A-Za-z]:[\\\\/]#', $p) ? $p : base_path($p))
            : storage_path('app/analytics/service-account-credentials.json'),
        // How long report data is cached (minutes). Realtime data is cached for one minute.
        'cache_minutes' => (int) env('ANALYTICS_CACHE_MINUTES', 60),
    ],

    'fcm' => [
        'server_key' => env('FCM_SERVER_KEY'),
    ],

    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
    ],

    // Zoom Meeting SDK: students join live classes inside the website instead of getting the Zoom link.
    // Create a "Meeting SDK" app in the Zoom Marketplace under the SAME Zoom account that hosts the
    // meetings, then copy its Client ID / Client Secret here. Empty = old behaviour (open Zoom).
    'zoom_sdk' => [
        'key'     => env('ZOOM_SDK_KEY'),
        'secret'  => env('ZOOM_SDK_SECRET'),
        'version' => env('ZOOM_SDK_VERSION', '3.13.2'),
    ],

    'meta_whatsapp' => [
        'token'           => env('META_WHATSAPP_TOKEN'),
        'phone_number_id' => env('META_WHATSAPP_PHONE_NUMBER_ID'),
        'otp_template'    => env('META_WHATSAPP_OTP_TEMPLATE', 'otp_verification'),
        // Language code the OTP template was approved in
        'otp_template_lang' => env('META_WHATSAPP_OTP_TEMPLATE_LANG', 'ar'),
        // Approved template for live session reminders (empty = WhatsApp reminders off).
        // Body params: {{1}} student name, {{2}} session name, {{3}} date & time, {{4}} link
        'reminder_template' => env('META_WHATSAPP_REMINDER_TEMPLATE'),
        'reminder_template_lang' => env('META_WHATSAPP_REMINDER_TEMPLATE_LANG', 'ar'),
        'api_version'     => env('META_WHATSAPP_API_VERSION', 'v21.0'),
        'verify_token'    => env('META_WHATSAPP_VERIFY_TOKEN'),
    ],

];
