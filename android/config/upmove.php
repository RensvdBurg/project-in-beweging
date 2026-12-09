<?php

return [

    /*
    | Adres van de API van de website (map erboven, routes/api.php). De app heeft zelf geen
    | database met gebruikersgegevens: alles gaat via deze API naar MySQL op de server.
    |
    | Lokaal: draai in android/ "npm run api" (proxy naar Herd, zie scripts/dev-proxy.mjs).
    | - Android-emulator: http://10.0.2.2:8000/api/v1 (10.0.2.2 is de pc)
    | - Browser op de pc:  http://127.0.0.1:8000/api/v1
    | Online moet dit altijd https zijn (de app weigert anders, zie UpMoveApi).
    */

    'api_url' => rtrim((string) env('UPMOVE_API_URL', 'http://10.0.2.2:8000/api/v1'), '/'),

    // Seconden voordat de app opgeeft als de server niet antwoordt.
    'timeout' => (int) env('UPMOVE_API_TIMEOUT', 10),

];
