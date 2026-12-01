<?php

namespace Admin\Http\Controllers;

use Admin\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Mededelingen voor bovenaan Home: plaatsen, bewerken, aan/uit zetten en verwijderen.
 */
class AnnouncementController
{
    private const PER_PAGE = 15;

    public function index(): View
    {
        return view('admin::announcements.index', [
            'announcements' => Announcement::query()->with('author:id,username')->latest()->latest('id')->paginate(self::PER_PAGE),
            'visibleCount' => Announcement::query()->visible()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin::announcements.form', ['announcement' => new Announcement(['is_active' => true])]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $announcement = new Announcement;
        $this->fill($announcement, $request);
        $announcement->user_id = $request->user()->id;
        $announcement->save();

        AuditLog::record('admin_announcement_created', "{$request->user()->username} heeft de mededeling \"{$this->summary($announcement)}\" geplaatst.", $request->user());

        return redirect()->route('admin.announcements.index')->with('admin_status', 'De mededeling is geplaatst.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin::announcements.form', ['announcement' => $announcement]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $this->fill($announcement, $request);
        $announcement->save();

        AuditLog::record('admin_announcement_updated', "{$request->user()->username} heeft de mededeling \"{$this->summary($announcement)}\" bewerkt.", $request->user());

        return redirect()->route('admin.announcements.index')->with('admin_status', 'De mededeling is bijgewerkt.');
    }

    /**
     * Snel aan- of uitzetten vanuit het overzicht.
     */
    public function toggle(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->forceFill(['is_active' => ! $announcement->is_active])->save();

        AuditLog::record('admin_announcement_updated', "{$request->user()->username} heeft de mededeling \"{$this->summary($announcement)}\" ".($announcement->is_active ? 'aangezet' : 'uitgezet').'.', $request->user());

        return back()->with('admin_status', $announcement->is_active ? 'De mededeling staat aan.' : 'De mededeling staat uit.');
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $summary = $this->summary($announcement);
        $announcement->delete();

        AuditLog::record('admin_announcement_deleted', "{$request->user()->username} heeft de mededeling \"{$summary}\" verwijderd.", $request->user());

        return back()->with('admin_status', 'De mededeling is verwijderd.');
    }

    private function fill(Announcement $announcement, AnnouncementRequest $request): void
    {
        $title = trim((string) $request->input('title', ''));

        $announcement->forceFill([
            'title' => $title !== '' ? $title : null,
            'message' => trim((string) $request->input('message')),
            'is_active' => $request->boolean('is_active'),
            'ends_at' => $request->filled('ends_at') ? $request->date('ends_at') : null,
        ]);
    }

    private function summary(Announcement $announcement): string
    {
        return Str::limit($announcement->title ?: $announcement->message, 60);
    }
}
