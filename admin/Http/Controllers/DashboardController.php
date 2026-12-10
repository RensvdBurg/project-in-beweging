<?php

namespace Admin\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityReport;
use App\Models\AuditLog;
use App\Models\Challenge;
use App\Models\ChallengeCompletion;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Startpagina van het admin-dashboard: totalen, grafieken en de nieuwste logregels.
 */
class DashboardController
{
    /** Aantal dagen in de grafiek "Actieve gebruikers per dag". */
    private const DAYS = 30;

    /** Aantal weken in de grafiek "Voltooide challenges per week". */
    private const WEEKS = 12;

    public function __invoke(): View
    {
        return view('admin::dashboard', [
            'stats' => [
                ['label' => 'Gebruikers', 'value' => User::query()->count(), 'route' => 'admin.users.index'],
                ['label' => 'Challenges', 'value' => Challenge::query()->count(), 'route' => 'admin.challenges.index'],
                ['label' => 'Activiteiten', 'value' => Activity::query()->count(), 'route' => 'admin.activities.index'],
                ['label' => 'Vriendschappen', 'value' => Friendship::query()->where('status', Friendship::ACCEPTED)->count(), 'route' => 'admin.friendships.index'],
            ],
            'newUsersThisWeek' => User::query()->where('created_at', '>=', now()->subDays(7))->count(),
            'totalXp' => (int) User::query()->sum('xp'),
            'activeUsersPerDay' => $this->activeUsersPerDay(),
            'completionsPerWeek' => $this->completionsPerWeek(),
            'latestUsers' => User::query()->latest()->latest('id')->limit(5)->get(['id', 'username', 'full_name', 'email', 'created_at']),
            'latestLogs' => AuditLog::query()->with('user:id,username')->latest()->latest('id')->limit(8)->get(),
            'pendingActivityReports' => ActivityReport::query()->where('status', ActivityReport::PENDING)->count(),
            'latestActivityReports' => ActivityReport::query()
                ->where('status', ActivityReport::PENDING)
                ->with(['activity:id,title', 'reporter:id,username'])
                ->latest()
                ->latest('id')
                ->limit(3)
                ->get(),
        ]);
    }

    /**
     * Unieke gebruikers per dag die iets deden volgens het logboek (inloggen, challenge voltooien,
     * activiteit plaatsen, beheren, …). Mislukte logins tellen niet mee. Lege dagen = 0.
     *
     * @return list<array{label: string, short: string, value: int}>
     */
    private function activeUsersPerDay(): array
    {
        $from = now()->startOfDay()->subDays(self::DAYS - 1);

        $counts = AuditLog::query()
            ->whereNotNull('user_id')
            ->where('action', '!=', 'login_failed')
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(DISTINCT user_id) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $points = [];

        for ($i = 0; $i < self::DAYS; $i++) {
            $day = $from->copy()->addDays($i);
            $points[] = [
                'label' => $day->isToday() ? 'Vandaag' : $day->translatedFormat('l j F'),
                'short' => $day->isToday() ? 'Vandaag' : $day->format('j-n'),
                'value' => (int) ($counts[$day->toDateString()] ?? 0),
            ];
        }

        return $points;
    }

    /**
     * Voltooide challenges per week (maandag t/m zondag). Lege weken = 0.
     *
     * @return list<array{label: string, short: string, value: int}>
     */
    private function completionsPerWeek(): array
    {
        $from = now()->startOfWeek(Carbon::MONDAY)->subWeeks(self::WEEKS - 1);

        $perWeek = ChallengeCompletion::query()
            ->where('created_at', '>=', $from)
            ->pluck('created_at')
            ->countBy(fn ($createdAt): string => Carbon::parse($createdAt)->startOfWeek(Carbon::MONDAY)->toDateString());

        $points = [];

        for ($i = 0; $i < self::WEEKS; $i++) {
            $start = $from->copy()->addWeeks($i);
            $isCurrent = $i === self::WEEKS - 1;
            $points[] = [
                'label' => ($isCurrent ? 'Deze week' : 'Week '.$start->isoWeek()).' ('.$start->format('j-n').' t/m '.$start->copy()->addDays(6)->format('j-n').')',
                'short' => $isCurrent ? 'Nu' : 'wk '.$start->isoWeek(),
                'value' => (int) ($perWeek[$start->toDateString()] ?? 0),
            ];
        }

        return $points;
    }
}
