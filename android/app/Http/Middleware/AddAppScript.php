<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zet resources/app-js/webview-fixes.js in elke HTML-pagina van de app, direct na <head>.
 *
 * De views komen ongewijzigd van de site (scripts/sync-site.php); zo hoeven we daar niets aan
 * te veranderen voor dingen die alleen in de WebView van de app nodig zijn.
 */
class AddAppScript
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response instanceof HttpResponse
            || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $html = (string) $response->getContent();
        $position = stripos($html, '<head>');

        if ($position === false) {
            return $response;
        }

        $script = '<script>'.file_get_contents(resource_path('app-js/webview-fixes.js')).'</script>';
        $position += strlen('<head>');

        return $response->setContent(substr($html, 0, $position).$script.substr($html, $position));
    }
}
