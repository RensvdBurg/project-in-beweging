<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\User;
use App\Rules\NoProfanity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Eigen activiteiten: plaatsen (met optionele afbeelding) en bekijken.
 */
class ActivityController extends Controller
{
    /**
     * Aantal activiteiten in het overzicht en per pagina op de detailpagina.
     */
    public const PER_PAGE = Activity::PER_PAGE;

    private const MAX_IMAGE_KILOBYTES = 10 * 1024;

    private const IMAGE_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/heic' => 'heic',
    ];

    /**
     * Formulier om een activiteit toe te voegen + overzicht van de laatste vijf.
     */
    public function index(Request $request): View
    {
        $latest = $this->mine($request->user())->paginate(self::PER_PAGE, page: 1);

        return view('activities.index', [
            'activities' => $latest->getCollection(),
            'activityCount' => $latest->total(),
            'statusMessage' => session('status_message', ''),
            'statusType' => session('status_type', 'success'),
        ]);
    }

    /**
     * Detailpagina met afbeeldingen, vijf activiteiten per pagina.
     * Alleen bereikbaar als de gebruiker meer dan vijf activiteiten heeft.
     */
    public function all(Request $request): View|RedirectResponse
    {
        $activities = $this->mine($request->user())->paginate(self::PER_PAGE);

        if ($activities->total() <= self::PER_PAGE) {
            return redirect()->route('activities.index');
        }

        if ($activities->isEmpty() && $activities->currentPage() > 1) {
            return redirect()->route('activities.all', ['page' => $activities->lastPage()]);
        }

        return view('activities.all', ['activities' => $activities]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:150', new NoProfanity],
            'description' => ['required', 'string', 'max:2000', new NoProfanity],
            'image' => ['nullable', 'file', 'mimetypes:'.implode(',', array_keys(self::IMAGE_MIME_TYPES)), 'max:'.self::MAX_IMAGE_KILOBYTES],
        ], [
            'title.required' => 'Vul een titel in.',
            'title.max' => 'De titel mag maximaal 150 tekens bevatten.',
            'description.required' => 'Vul een beschrijving in.',
            'description.max' => 'De beschrijving mag maximaal 2000 tekens bevatten.',
            'image.uploaded' => 'De afbeelding kon niet worden geüpload. Kies een kleinere afbeelding.',
            'image.max' => 'De afbeelding mag maximaal 10 MB groot zijn.',
            'image.*' => 'Kies een afbeelding (JPG, PNG, WebP, GIF of HEIC).',
        ]);

        if ($validator->fails()) {
            return redirect()->route('activities.index')
                ->withInput($request->only('title', 'description'))
                ->with(['status_message' => $validator->errors()->first(), 'status_type' => 'error']);
        }

        /** @var User $user */
        $user = $request->user();
        $imagePath = null;

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $extension = self::IMAGE_MIME_TYPES[$file->getMimeType()] ?? 'jpg';
            $imagePath = $file->storeAs("activities/{$user->id}", Str::uuid().'.'.$extension, Activity::IMAGE_DISK);
        }

        $activity = $user->activities()->create([
            'title' => trim((string) $request->input('title')),
            'description' => trim((string) $request->input('description')),
            'image_path' => $imagePath ?: null,
        ]);

        AuditLog::record('activity_created', "{$user->username} heeft de activiteit \"{$activity->title}\" geplaatst.", $user);

        return redirect()->route('activities.index')->with([
            'status_message' => 'Je activiteit is toegevoegd.',
            'status_type' => 'success',
        ]);
    }

    /**
     * Serveert de afbeelding van een activiteit via een ondertekende URL
     * (zie Activity::imageUrl()). Zonder sessie-middleware, dus zonder route
     * model binding: we zoeken alleen het pad op.
     */
    public function image(int $activity): StreamedResponse
    {
        $path = Activity::query()->whereKey($activity)->value('image_path');
        $disk = Storage::disk(Activity::IMAGE_DISK);

        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    /**
     * @return Builder<Activity>
     */
    private function mine(User $user)
    {
        return Activity::query()->whereBelongsTo($user)->forFeed($user);
    }
}
