<?php

return [
    'enabled' => (bool) env('WHATSAPP_ENABLED', false),
    'graph_url' => env('WHATSAPP_GRAPH_URL', 'https://graph.facebook.com'),
    'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v23.0'),
    'account_id' => (string) env('WHATSAPP_BUSINESS_ACCOUNT_ID', ''),
    'phone_number_id' => (string) env('WHATSAPP_PHONE_NUMBER_ID', ''),
    'access_token' => (string) env('WHATSAPP_ACCESS_TOKEN', ''),
    'app_secret' => (string) env('WHATSAPP_APP_SECRET', ''),
    'verify_token' => (string) env('WHATSAPP_VERIFY_TOKEN', ''),
    // Template yang disetujui Meta, dipakai bila jendela layanan 24 jam sudah lewat.
    'status_template' => env('WHATSAPP_STATUS_TEMPLATE'),
    'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'id'),
    'rate_per_minute' => (int) env('WHATSAPP_RATE_PER_MINUTE', 600),
    'sender_per_minute' => (int) env('WHATSAPP_SENDER_PER_MINUTE', 30),
    'session_minutes' => (int) env('WHATSAPP_SESSION_MINUTES', 60),
    'max_photos' => 5,
    'max_age_hours' => 72,
    'payload_retention_days' => (int) env('WHATSAPP_PAYLOAD_RETENTION_DAYS', 30),
];
