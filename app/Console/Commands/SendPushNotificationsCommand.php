<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\PushNotificationService;
use App\Services\PushScheduleService;
use Illuminate\Console\Command;

/**
 * Pushmeldingen van deze minuut versturen (herinneringen en nieuwe opdrachten, zie PushScheduleService).
 * Draait elke minuut via de planner (routes/console.php); lokaal: `php artisan schedule:work`.
 *
 * Testen: `php artisan upmove:push --test=gebruikersnaam` stuurt direct een testmelding naar
 * de toestellen van die gebruiker, buiten de werktijden om.
 */
class SendPushNotificationsCommand extends Command
{
    protected $signature = 'upmove:push {--test= : Gebruikersnaam: direct een testmelding sturen}';

    protected $description = 'Verstuur de pushmeldingen (herinneringen en nieuwe opdrachten) van deze minuut';

    public function handle(PushScheduleService $schedule, PushNotificationService $push): int
    {
        if (! $push->isConfigured()) {
            $this->warn('FIREBASE_CREDENTIALS ontbreekt of is ongeldig: er wordt niets verstuurd.');

            return self::SUCCESS;
        }

        if (is_string($this->option('test'))) {
            $user = User::query()->where('username', $this->option('test'))->with('pushTokens')->first();

            if ($user === null) {
                $this->error('Gebruiker niet gevonden.');

                return self::FAILURE;
            }

            $sent = $push->sendToUser($user, 'Testmelding', 'Pushmeldingen van UpMove werken!', route('home', absolute: false));
            $this->info("Verstuurd naar {$sent} toestel(len).");

            return self::SUCCESS;
        }

        $sent = $schedule->run(now());

        if ($sent > 0) {
            $this->info("{$sent} melding(en) verstuurd.");
        }

        return self::SUCCESS;
    }
}
