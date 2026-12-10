<?php

/*
| Instellingen van de plugin fatlum/nativephp-push (pushmeldingen, zie docs/09-android-app.md).
| Dit bestand overschrijft de standaard van de plugin.
|
| De site stuurt alleen gewone meldingen (titel + tekst), nooit "data-berichten" die op het toestel een
| PHP-event starten. Daarom staat hieronder alleen het event van de plugin zelf: een bericht dat een
| andere klasse noemt, wordt geweigerd (een lege lijst zou elke klasse toestaan).
|
| De app verstuurt zelf niets: de sleutel voor het versturen staat alleen op de site
| (FIREBASE_CREDENTIALS in .env van de site), nooit in de app.
*/

return [
    'project_id' => null,

    'credentials' => null,

    'allowed_events' => [
        'Lumi\\NativePush\\Events\\PushNotificationReceived',
    ],
];
