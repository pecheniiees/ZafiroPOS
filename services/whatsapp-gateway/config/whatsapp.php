<?php

return [
    'api_version' => env('WHATSAPP_META_API_VERSION', 'v23.0'),
    'graph_url' => env('WHATSAPP_META_GRAPH_URL', 'https://graph.facebook.com'),
    'rate_limit_per_minute' => (int) env('WHATSAPP_RATE_LIMIT_PER_MINUTE', 60),
    'atlas_api_url' => env('WHATSAPP_ATLAS_API_URL', 'https://wa.atlas-ai.kz'),
];
