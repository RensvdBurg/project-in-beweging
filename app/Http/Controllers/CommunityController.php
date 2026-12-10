<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ActivityComment;
use App\Models\ActivityReport;
use App\Models\User;
use App\Rules\NoProfanity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Samen in beweging": activiteiten van alle gebruikers, met likes en reacties.
 * De eerste vijf staan op home; bij meer dan vijf is er een eigen pagina.
 */
class CommunityController extends Controller
{
    public const PER_PAGE = Activity::PER_PAGE;

    public function index(Request $request): View|RedirectResponse
    {
        $activities = Activity::query()->forFeed($request->user())->paginate(self::PER_PAGE);

        if ($activities->total() <= self::PER_PAGE) {
            return redirect()->route('home');
        }

        if ($activities->isEmpty() && $activities->currentPage() > 1) {
            return redirect()->route('community.index', ['page' => $activities->lastPage()]);
        }

        return view('community.index', [
            'activities' => $activities,
            'openComments' => (int) session('open_comments', 0),
            'openReply' => (int) session('open_reply', 0),
            'commentError' => session('comment_error', ''),
        ]);
    }

    /**
     * Like aan- of uitzetten.
     */
    public function like(Request $request, Activity $activity): RedirectResponse|JsonResponse
    {
        $activity->likes()->toggle($request->user()->id);

        if ($request->expectsJson()) {
            // Stond het reactiepaneel open? Dan blijft het open na het vernieuwen van de kaart.
            return $this->cardResponse($request, $activity, $request->boolean('open_comments'));
        }

        return $this->backToActivity($activity->id);
    }

    /**
     * Like aan- of uitzetten voor een reactie of antwoord.
     */
    public function likeComment(Request $request, ActivityComment $comment): RedirectResponse|JsonResponse
    {
        $comment->likes()->toggle($request->user()->id);

        $activity = $comment->activity;

        if ($request->expectsJson()) {
            return $this->cardResponse(
                $request,
                $activity,
                $request->boolean('open_comments'),
                openReply: $comment->parent_id ?? 0,
            );
        }

        return $this->backToActivity($activity->id);
    }

    public function comment(Request $request, Activity $activity): RedirectResponse|JsonResponse
    {
        $requestedParentId = $request->input('parent_id');
        $openReply = filter_var($requestedParentId, FILTER_VALIDATE_INT);
        $openReply = $openReply === false || $openReply < 1 ? 0 : $openReply;

        $validator = Validator::make(
            [
                'body' => trim((string) $request->input('body', '')),
                'parent_id' => $requestedParentId,
            ],
            [
                'body' => ['required', 'string', 'max:1000', new NoProfanity],
                'parent_id' => [
                    'nullable',
                    'integer',
                    'min:1',
                    Rule::exists('activity_comments', 'id')
                        ->where(fn ($query) => $query->where('activity_id', $activity->id)->whereNull('parent_id')),
                ],
            ],
            [
                'body.'.NoProfanity::class => NoProfanity::MESSAGE,
                'body.max' => 'Een reactie mag maximaal 1000 tekens bevatten.',
                'body.*' => 'Schrijf eerst een reactie.',
                'parent_id.*' => 'Deze reactie kan niet worden beantwoord.',
            ],
        );

        if ($validator->fails()) {
            $error = $validator->errors()->first();
            $isReply = $openReply > 0
                && $activity->comments()->whereNull('parent_id')->whereKey($openReply)->exists();
            $replyId = $isReply ? $openReply : 0;

            if ($request->expectsJson()) {
                return $this->cardResponse($request, $activity, ! $isReply, $error, 422, $replyId);
            }

            return $this->backToActivity($activity->id)
                ->withInput($request->only('body', 'parent_id'))
                ->with([
                    'open_comments' => $isReply ? 0 : $activity->id,
                    'open_reply' => $replyId,
                    'comment_error' => $error,
                ]);
        }

        $parentId = isset($validator->validated()['parent_id']) ? (int) $validator->validated()['parent_id'] : null;

        if ($parentId !== null) {
            $activity->comments()->whereNull('parent_id')->findOrFail($parentId);
        }

        $activity->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $validator->validated()['body'],
            'parent_id' => $parentId,
        ]);

        if ($request->expectsJson()) {
            return $this->cardResponse($request, $activity, $parentId === null, openReply: $parentId ?? 0);
        }

        return $this->backToActivity($activity->id)->with([
            'open_comments' => $parentId === null ? $activity->id : 0,
            'open_reply' => $parentId ?? 0,
        ]);
    }

    public function report(Request $request, Activity $activity): RedirectResponse
    {
        abort_unless($activity->user_id !== $request->user()->id, 403, 'Je kunt je eigen activiteit niet melden.');

        $validated = $request->validate([
            'reason' => ['required', Rule::in(array_keys(ActivityReport::REASONS))],
            'details' => ['nullable', 'string', 'max:500'],
        ], [
            'reason.*' => 'Kies een geldige reden voor je melding.',
            'details.max' => 'De toelichting mag maximaal 500 tekens bevatten.',
        ]);

        $report = ActivityReport::query()->firstOrCreate(
            [
                'activity_id' => $activity->id,
                'user_id' => $request->user()->id,
            ],
            [
                'reason' => $validated['reason'],
                'details' => trim((string) ($validated['details'] ?? '')) ?: null,
            ],
        );

        return redirect()->back(fallback: route('home'))
            ->withFragment('activiteit-'.$activity->id)
            ->with([
                'activity_report_activity_id' => $activity->id,
                'activity_report_notice' => $report->wasRecentlyCreated
                    ? 'Bedankt. Je melding is naar de beheerders gestuurd.'
                    : 'Je hebt deze activiteit gemeld.',
            ]);
    }

    /**
     * Verwijdert een reactie; alleen de schrijver mag dat.
     */
    public function destroyComment(Request $request, ActivityComment $comment): RedirectResponse|JsonResponse
    {
        abort_unless($comment->user_id === $request->user()->id, 403, 'Je kunt alleen je eigen reacties verwijderen.');

        $activity = $comment->activity;
        $parentId = $comment->parent_id;
        $comment->delete();

        if ($request->expectsJson()) {
            return $this->cardResponse($request, $activity, $parentId === null, openReply: $parentId ?? 0);
        }

        return $this->backToActivity($activity->id)->with([
            'open_comments' => $parentId === null ? $activity->id : 0,
            'open_reply' => $parentId ?? 0,
        ]);
    }

    /**
     * Zonder herladen (fetch vanuit resources/js/community.js): de bijgewerkte kaart als HTML,
     * zodat het script die op dezelfde plek kan vervangen.
     */
    private function cardResponse(Request $request, Activity $activity, bool $openComments, string $commentError = '', int $status = 200, int $openReply = 0): JsonResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();
        $activity = Activity::query()->forFeed($viewer)->findOrFail($activity->id);

        $html = Blade::render(
            '<x-community-card :activity="$activity" :open-comments="$openComments" :comment-error="$commentError" :open-reply="$openReply" :profile-from="$profileFrom" />',
            [
                'activity' => $activity,
                'openComments' => $openComments ? $activity->id : 0,
                'openReply' => $openReply,
                'commentError' => $commentError,
                'profileFrom' => in_array($request->input('profile_from'), ['ranglijst', 'vrienden'], true) ? $request->input('profile_from') : 'home',
            ],
        );

        return response()->json(['html' => $html, 'error' => $commentError], $status);
    }

    /**
     * Terug naar de pagina waar op de knop is gedrukt (home of community), bij dezelfde card.
     */
    private function backToActivity(int $activityId): RedirectResponse
    {
        return redirect()->back(fallback: route('home'))->withFragment('activiteit-'.$activityId);
    }
}
