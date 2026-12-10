<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Verlopen API-tokens van de Android-app opruimen (zie config/sanctum.php, 'expiration').
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Pushmeldingen naar de app: herinneringen en nieuwe opdrachten binnen de werk-/schooltijden.
Schedule::command('upmove:push')->everyMinute()->withoutOverlapping(5);
