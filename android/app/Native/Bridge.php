<?php

namespace App\Native;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;

/**
 * De app-kant van de app-brug (de site-kant: ../app/Http/Middleware/AppBridge.php).
 *
 * Stuurt een verzoek van een scherm met het token door naar /api/v1/app/… op de site en maakt
 * van het antwoord weer een gewoon Laravel-antwoord: dezelfde view met dezelfde gegevens, een
 * redirect met meldingen, of JSON voor JavaScript.
 */
class Bridge
{
    /** Velden die de app zelf gebruikt en niet naar de site gaan. */
    private const LOCAL_FIELDS = ['_token', '_method'];

    public function __construct(private readonly TokenStore $tokens) {}

    public function forward(Request $request): Response
    {
        $token = $this->tokens->get();

        if ($token === null) {
            throw new ApiException('Je bent niet ingelogd.', 401);
        }

        try {
            $response = $this->send($this->client($request, $token), $request);
        } catch (ConnectionException $exception) {
            throw new ApiException('Geen verbinding met UpMove. Controleer je internet en probeer het opnieuw.', previous: $exception);
        }

        if ($response->status() === 401) {
            // Token verlopen of ingetrokken (bijvoorbeeld na een nieuw wachtwoord).
            $this->tokens->forget();

            throw new ApiException('Je bent uitgelogd. Log opnieuw in.', 401);
        }

        $answer = $response->json();

        if (! is_array($answer) || ! isset($answer['type'])) {
            Log::warning('App-brug: onverwacht antwoord van de site', [
                'status' => $response->status(),
                'content_type' => $response->header('Content-Type'),
                'bytes' => strlen($response->body()),
                'begin' => substr($response->body(), 0, 200),
                'einde' => substr($response->body(), -200),
            ]);

            throw new ApiException('Er ging iets mis. Probeer het later opnieuw.', $response->status());
        }

        return match ($answer['type']) {
            'view' => $this->view($request, $answer),
            'redirect' => $this->redirect($answer),
            'json' => response()->json($answer['body'], (int) $answer['status']),
            default => abort((int) ($answer['status'] ?? 500)),
        };
    }

    private function client(Request $request, string $token): PendingRequest
    {
        return Http::withToken($token)
            ->withHeaders([
                // Adressen in het antwoord (route(), redirects) horen bij de app.
                'X-UpMove-Root' => $request->root(),
                // Meldingen van het vorige scherm (session('…') in de controllers van de site).
                'X-UpMove-Flash' => base64_encode((string) json_encode($this->currentFlash($request))),
                // Voor redirect()->back() op de site.
                'Referer' => url()->previous(),
                'Accept' => $request->header('Accept', 'text/html'),
                'X-Requested-With' => (string) $request->header('X-Requested-With', ''),
            ])
            ->timeout((int) config('upmove.timeout'));
    }

    private function send(PendingRequest $client, Request $request): \Illuminate\Http\Client\Response
    {
        $url = config('upmove.api_url').'/app/'.ltrim($request->path(), '/');
        $method = strtolower($request->method());

        if ($method === 'get' || $method === 'head') {
            return $client->get($url, $request->query());
        }

        $target = $url.($request->getQueryString() ? '?'.$request->getQueryString() : '');
        $files = $request->allFiles();
        $fields = $request->except([...self::LOCAL_FIELDS, ...array_keys($files)]);

        if ($files !== []) {
            // Bestanden (foto bij een activiteit): multipart, zoals een gewoon formulier.
            foreach ($this->flatten($files) as $name => $file) {
                if ($file instanceof UploadedFile) {
                    $client = $client->attach($name, (string) file_get_contents($file->getRealPath()), $file->getClientOriginalName());
                }
            }

            return $client->{$method}($target, $this->flatten($fields));
        }

        $client = $request->isJson() ? $client->asJson() : $client->asForm();

        return $client->{$method}($target, $fields);
    }

    /**
     * @param  array<string, mixed>  $answer
     */
    private function view(Request $request, array $answer): Response
    {
        $data = $this->unpack($answer['data']);
        $user = $answer['user'] === null ? null : $this->unpack($answer['user']);

        if ($user !== null) {
            Auth::guard()->setUser($user);
        }

        View::share((array) ($answer['globals'] ?? []));
        $this->keepFlash($answer['flash'] ?? null);

        // Paginering: de links moeten naar het scherm in de app gaan, niet naar de site.
        $this->walk($data, function ($value) use ($request): void {
            if ($value instanceof AbstractPaginator) {
                $value->withPath($request->url());
            }
        });

        return response()->view($answer['view'], (array) $data, (int) $answer['status']);
    }

    /**
     * @param  array<string, mixed>  $answer
     */
    private function redirect(array $answer): Response
    {
        $this->keepFlash($answer['flash'] ?? null);

        // Account verwijderd of uitgelogd op de site: dan ook hier het token vergeten.
        if (parse_url((string) $answer['url'], PHP_URL_PATH) === parse_url(route('login'), PHP_URL_PATH)) {
            $this->tokens->forget();
        }

        return redirect((string) $answer['url']);
    }

    private function keepFlash(?string $packed): void
    {
        if ($packed === null) {
            return;
        }

        foreach ((array) $this->unpack($packed) as $key => $value) {
            session()->flash($key, $value);
        }
    }

    /**
     * Meldingen die nu beschikbaar zijn (vorige request geflasht), voor de site.
     *
     * @return array<string, mixed>
     */
    private function currentFlash(Request $request): array
    {
        $flash = [];

        foreach ((array) $request->session()->get('_flash.old', []) as $key) {
            $value = $request->session()->get($key);

            if (is_scalar($value) || is_array($value)) {
                $flash[$key] = $value;
            }
        }

        return $flash;
    }

    /**
     * Gegevens van de site terug naar PHP-objecten. Alleen klassen die in views voorkomen
     * mogen (modellen, collecties, paginering, datums, foutmeldingen): geen willekeurige code.
     */
    private function unpack(string $packed): mixed
    {
        $serialized = base64_decode($packed, true);

        if ($serialized === false) {
            throw new \RuntimeException('App-brug: de gegevens van de site zijn geen geldige base64 ('.strlen($packed).' tekens).');
        }

        $value = @unserialize($serialized, ['allowed_classes' => $this->allowedClasses()]);

        if ($value === false && $serialized !== serialize(false)) {
            throw new \RuntimeException('App-brug: de gegevens van de site konden niet worden uitgepakt ('.strlen($serialized).' bytes): '.(error_get_last()['message'] ?? 'onbekende fout'));
        }

        $this->walk($value, function ($item): void {
            if ($item instanceof \__PHP_Incomplete_Class) {
                throw new \RuntimeException('App-brug: onbekende klasse in de gegevens van de site: '.get_object_vars($item)['__PHP_Incomplete_Class_Name']);
            }
        });

        return $value;
    }

    /**
     * @return list<class-string>
     */
    private function allowedClasses(): array
    {
        $models = array_map(
            fn (string $file) => 'App\\Models\\'.basename($file, '.php'),
            glob(app_path('Models/*.php')) ?: [],
        );

        return [
            ...$models,
            \Illuminate\Database\Eloquent\Collection::class,
            Pivot::class,
            Collection::class,
            LengthAwarePaginator::class,
            Paginator::class,
            \Illuminate\Support\Carbon::class,
            Carbon::class,
            CarbonImmutable::class,
            ViewErrorBag::class,
            MessageBag::class,
            \DateTimeZone::class,
        ];
    }

    /**
     * Loopt door alle gegevens (arrays, collecties, paginering, modellen met relaties).
     */
    private function walk(mixed $value, callable $callback): void
    {
        $callback($value);

        if ($value instanceof AbstractPaginator) {
            $this->walk($value->getCollection(), $callback);
        } elseif ($value instanceof Model) {
            foreach ($value->getRelations() as $relation) {
                $this->walk($relation, $callback);
            }
        } elseif ($value instanceof Collection || is_array($value)) {
            foreach ($value as $item) {
                $this->walk($item, $callback);
            }
        }
    }

    /**
     * Geneste velden plat maken voor multipart: ['a' => ['b' => 1]] wordt ['a[b]' => 1].
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function flatten(array $values, string $prefix = ''): array
    {
        $flat = [];

        foreach ($values as $key => $value) {
            $name = $prefix === '' ? (string) $key : "{$prefix}[{$key}]";

            if (is_array($value)) {
                $flat += $this->flatten($value, $name);
            } elseif ($value !== null) {
                $flat[$name] = $value;
            }
        }

        return $flat;
    }
}
