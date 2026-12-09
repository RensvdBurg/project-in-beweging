<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Afbeelding van een activiteit (route activities.image). Het adres is door de site
 * ondertekend; de app haalt het bestand met PHP bij de site op. Zo werkt het ook lokaal
 * (http), waar de WebView van Android geen onversleutelde afbeeldingen mag laden.
 */
class SiteImageController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $site = preg_replace('~/api/v\d+$~', '', (string) config('upmove.api_url'));

        try {
            $image = Http::timeout((int) config('upmove.timeout'))->get($site.$request->getRequestUri());
        } catch (ConnectionException) {
            abort(404);
        }

        abort_unless($image->successful(), $image->status() === 403 ? 403 : 404);

        return response($image->body(), 200, [
            'Content-Type' => $image->header('Content-Type') ?: 'application/octet-stream',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
