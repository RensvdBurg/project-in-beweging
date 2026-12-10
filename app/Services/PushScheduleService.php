<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Bepaalt wie wanneer een pushmelding krijgt (draait elke minuut via `upmove:push`, zie routes/console.php).
 *
 * Alleen binnen de werk-/schooltijden uit de instellingen (dagen in workDays, tijden uit workSchedule
 * voor die dag; eindtijd telt niet meer mee). Daarbinnen:
 *
 * - "Nieuwe opdracht": bij het begin van elk challenge-blok (ChallengeService, elke 90 minuten).
 * - "Herinnering": elke {frequency} minuten na de begintijd (instelling "Herinneringsfrequentie").
 *
 * Vallen beide in dezelfde minuut, dan alleen de melding over de nieuwe opdracht.
 */
class PushScheduleService
{
    public const NEW_CHALLENGE = 'challenge';

    public const REMINDER = 'reminder';

    public function __construct(
        private readonly ChallengeService $challenges,
        private readonly PushNotificationService $push,
    ) {}

    /**
     * Welke melding (of geen) de gebruiker in deze minuut krijgt.
     *
     * @return self::NEW_CHALLENGE|self::REMINDER|null
     */
    public function due(User $user, CarbonInterface $now): ?string
    {
        $settings = $user->preferences();
        $day = $now->dayOfWeek; // 0 = zondag, zoals workDays/workSchedule

        if (! in_array($day, $settings['workDays'], true)) {
            return null;
        }

        $minute = $now->hour * 60 + $now->minute;
        $start = $this->minutes($settings['workSchedule'][$day]['start']);
        $end = $this->minutes($settings['workSchedule'][$day]['end']);

        if ($minute < $start || $minute >= $end) {
            return null;
        }

        // Eerste minuut van een nieuw challenge-blok.
        if ($now->getTimestamp() % ChallengeService::INTERVAL_SECONDS < 60) {
            return self::NEW_CHALLENGE;
        }

        $sinceStart = $minute - $start;

        if ($sinceStart > 0 && $sinceStart % $settings['frequency'] === 0) {
            return self::REMINDER;
        }

        return null;
    }

    /**
     * Verstuurt de meldingen van deze minuut. Geeft het aantal verstuurde meldingen terug.
     */
    public function run(CarbonInterface $now): int
    {
        if (! $this->push->isConfigured()) {
            return 0;
        }

        $now = $now->copy()->startOfMinute();
        $sent = 0;

        User::query()
            ->whereHas('pushTokens')
            ->with('pushTokens')
            ->chunkById(200, function ($users) use ($now, &$sent): void {
                foreach ($users as $user) {
                    $type = $this->due($user, $now);

                    // Nooit twee keer in dezelfde minuut (bijvoorbeeld als de planner dubbel draait).
                    if ($type === null || ! Cache::add("push-sent:{$user->id}:{$now->getTimestamp()}", true, 180)) {
                        continue;
                    }

                    [$title, $body] = $this->message($user, $type);
                    $sent += $this->push->sendToUser($user, $title, $body, route('home', absolute: false));
                }
            });

        return $sent;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function message(User $user, string $type): array
    {
        if ($type === self::NEW_CHALLENGE) {
            $challenge = $this->challenges->current($user)['challenge'];

            return [
                'Nieuwe opdracht!',
                $challenge !== null
                    ? "Er staat een nieuwe opdracht voor je klaar: {$challenge->title}."
                    : 'Er staat een nieuwe opdracht voor je klaar.',
            ];
        }

        $frequency = $user->preferences()['frequency'];

        return ['Tijd om te bewegen!', "Je zit al {$frequency} minuten. Sta even op en beweeg."];
    }

    private function minutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }
}
