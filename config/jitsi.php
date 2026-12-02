<?php

return [
    'domain' => env('JITSI_DOMAIN', 'meet.jit.si'),
    'trusted_deployment' => (bool) env('JITSI_TRUSTED_DEPLOYMENT', false),
    'app_id' => env('JITSI_APP_ID'),
    'app_secret' => env('JITSI_APP_SECRET'),
    'room_prefix' => env('JITSI_ROOM_PREFIX', 'ravanshenasi'),
];
