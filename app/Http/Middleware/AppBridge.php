<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\ViewGlobals;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * App-brug voor de Android-app (map android/, zie docs/09-android-app.md).
 *
 * Alle routes van routes/web.php staan ook onder /api/v1/app (bootstrap/app.php). De app
 * stuurt elk verzoek van een scherm door met zijn Sanctum-token; dezelfde controllers doen
 * hier het werk. Deze middleware geeft dan geen HTML terug, maar:
 *
 * - bij een view: de naam van de view en de gegevens, zodat de app dezelfde Blade-view zelf
 *   tekent (de views, CSS en JS van de site zitten in de app);
 * - bij een redirect: het adres en de meldingen (flash) voor het volgende scherm;
 * - bij JSON (fetch vanuit JavaScript): de JSON zoals hij is.
 *
 * Gegevens gaan als geserialiseerde PHP-objecten (modellen, collecties, paginering) mee, zodat
 * de views in de app precies hetzelfde werken als op de site. De app accepteert alleen klassen
 * uit zijn eigen lijst (zie android/app/Native/Bridge.php).
 */
class AppBridge
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('sanctum')->user();

        if (! $user instanceof User) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        // auth()->user() en de middleware "auth" werken zo met het token in plaats van de sessie.
        Auth::shouldUse('sanctum');

        // Meldingen die de app van het vorige verzoek heeft (zoals session('challenge_notice')).
        foreach ($this->flashFromApp($request) as $key => $value) {
            $request->session()->put($key, $value);
        }

        // route(), asset() en redirects maken adressen van de app, niet van de site.
        $root = $this->appRoot($request);
        URL::forceRootUrl($root);
        URL::forceScheme((string) parse_url($root, PHP_URL_SCHEME));

        $response = $next($request);

        return $this->toApp($request, $response);
    }

    private function toApp(Request $request, Response $response): Response
    {
        $flash = $this->newFlash($request);

        // Het token-record (met hash) nooit meesturen met de gebruiker; de app heeft het niet nodig.
        Auth::user()?->withAccessToken(null);

        if ($response instanceof RedirectResponse) {
            return $this->answer([
                'type' => 'redirect',
                'url' => $this->relative($response->getTargetUrl()),
                'flash' => $this->pack($flash),
            ]);
        }

        if ($response instanceof JsonResponse) {
            return $this->answer([
                'type' => 'json',
                'status' => $response->getStatusCode(),
                'body' => $response->getData(true),
            ]);
        }

        $view = $response->original ?? null;

        if ($view instanceof View) {
            /** @var User|null $user */
            $user = Auth::user();

            return $this->answer([
                'type' => 'view',
                'status' => $response->getStatusCode(),
                'view' => $view->name(),
                'data' => $this->pack($this->prepare($view->getData())),
                // Na de actie opnieuw laden (bijvoorbeeld meer XP); de app gebruikt dit als auth()->user().
                'user' => $user === null ? null : $this->pack($user->refresh()),
                'globals' => ViewGlobals::for($user),
                'flash' => $this->pack($flash),
            ]);
        }

        return $this->answer([
            'type' => 'status',
            'status' => $response->getStatusCode(),
        ], $response->getStatusCode() >= 400 ? $response->getStatusCode() : 200);
    }

    /**
     * JSON-antwoord met Content-Length: zonder die lengte kapt de HTTP-laag op Android het
     * einde van grote antwoorden soms af.
     *
     * @param  array<string, mixed>  $body
     */
    private function answer(array $body, int $status = 200): JsonResponse
    {
        $response = response()->json($body, $status);
        $response->headers->set('Content-Length', (string) strlen((string) $response->getContent()));

        return $response;
    }

    /**
     * Waarden die alleen de site kan uitrekenen (bijvoorbeeld een ondertekende afbeeldings-URL)
     * vooraf in de modellen zetten: zie bridgeAttributes() in de modellen.
     */
    private function prepare(mixed $value): mixed
    {
        if ($value instanceof AbstractPaginator) {
            $this->prepare($value->getCollection());
        } elseif ($value instanceof Model) {
            if (method_exists($value, 'bridgeAttributes')) {
                foreach ($value->bridgeAttributes() as $key => $attribute) {
                    $value->setAttribute($key, $attribute);
                }
            }

            foreach ($value->getRelations() as $relation) {
                $this->prepare($relation);
            }
        } elseif ($value instanceof Collection || is_array($value)) {
            foreach ($value as $item) {
                $this->prepare($item);
            }
        }

        return $value;
    }

    private function pack(mixed $value): string
    {
        return base64_encode(serialize($value));
    }

    /**
     * @return array<string, mixed>
     */
    private function newFlash(Request $request): array
    {
        $session = $request->session();
        $flash = [];

        foreach ((array) $session->get('_flash.new', []) as $key) {
            $flash[$key] = $session->get($key);
        }

        return $flash;
    }

    /**
     * @return array<string, mixed>
     */
    private function flashFromApp(Request $request): array
    {
        $header = (string) $request->header('X-UpMove-Flash', '');
        $decoded = $header === '' ? null : json_decode((string) base64_decode($header, true), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Basisadres van de app (bijvoorbeeld http://127.0.0.1). Alleen http(s) zonder pad.
     */
    private function appRoot(Request $request): string
    {
        $root = (string) $request->header('X-UpMove-Root', '');
        $parts = parse_url($root);

        if (! is_array($parts) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || ! isset($parts['host'])) {
            return 'http://127.0.0.1';
        }

        return $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
    }

    /**
     * Pad + query van een adres van de app (redirects gaan altijd binnen de app).
     */
    private function relative(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = (string) parse_url($url, PHP_URL_QUERY);

        return ($path === '' ? '/' : $path).($query === '' ? '' : '?'.$query);
    }
}
