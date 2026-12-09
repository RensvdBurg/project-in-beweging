<?php

namespace Admin\Http\Controllers;

use App\Models\ActivityReport;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Meldingen over activiteiten beoordelen.
 */
class ActivityReportController
{
    private const PER_PAGE = 15;

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in([ActivityReport::PENDING, ActivityReport::DISMISSED, 'all'])],
        ]);
        $status = $filters['status'] ?? ActivityReport::PENDING;

        $reports = ActivityReport::query()
            ->with([
                'activity.user:id,username,full_name',
                'reporter:id,username,full_name',
            ])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin::reports.index', ['reports' => $reports, 'status' => $status]);
    }

    public function dismiss(Request $request, ActivityReport $report): RedirectResponse
    {
        if ($report->status !== ActivityReport::PENDING) {
            return back()->with([
                'admin_status' => 'Deze melding is al afgehandeld.',
                'admin_status_type' => 'error',
            ]);
        }

        $report->loadMissing('activity:id,title');
        $activityTitle = $report->activity->title;
        $report->status = ActivityReport::DISMISSED;
        $report->save();

        AuditLog::record(
            'admin_activity_report_dismissed',
            "{$request->user()->username} heeft melding #{$report->id} over \"{$activityTitle}\" afgewezen.",
            $request->user(),
        );

        return back()->with('admin_status', 'De melding is afgewezen.');
    }
}
