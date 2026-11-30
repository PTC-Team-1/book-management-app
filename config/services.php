<?php

use App\Services\GoogleBooksLookupService;
use App\Services\OpenBdLookupService;

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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
    'openbd' => [
        'base_url' => env('OPENBD_BASE_URL', 'https://api.openbd.jp/v1/get'),
        'proxy' => env('OPENBD_PROXY'),
        'timeout' => (int) env('OPENBD_TIMEOUT', 15),
    ],
    'google_books' => [
        'base_url' => env('GOOGLE_BOOKS_BASE_URL', 'https://www.googleapis.com/books/v1/volumes'),
        'api_key' => env('GOOGLE_BOOKS_API_KEY'),
        'proxy' => env('GOOGLE_BOOKS_PROXY'),
        'timeout' => (int) env('GOOGLE_BOOKS_TIMEOUT', 15),
    ],
    'book_metadata' => [
        'provider' => env('BOOK_METADATA_PROVIDER', 'google_books'),
        'providers' => [
            'google_books' => GoogleBooksLookupService::class,
            'openbd' => OpenBdLookupService::class,
        ],
    ],
    'book_cover' => [
        'proxy' => env('BOOK_COVER_PROXY'),
        'timeout' => (int) env('BOOK_COVER_TIMEOUT', 15),
        'allowed_hosts' => array_filter(array_map(
            'trim',
            explode(',', env('BOOK_COVER_ALLOWED_HOSTS', 'books.google.com,books.googleusercontent.com,cover.openbd.jp')),
        )),
    ],

];
