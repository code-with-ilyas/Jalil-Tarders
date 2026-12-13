<?php

return [
    'token'           => env('WHATSAPP_TOKEN'),
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
    'template_name'   => env('WHATSAPP_TEMPLATE_NAME', 'baqaya_reminder'),
    'api_version'     => env('WHATSAPP_API_VERSION', 'v20.0'),
];