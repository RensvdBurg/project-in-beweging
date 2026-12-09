<?php

namespace App\Http\Controllers;

use App\Services\UpMoveApi;
use Illuminate\View\View;

/**
 * Startscherm van de app. Voorlopig alleen de ingelogde gebruiker (GET /api/v1/me);
 * de echte schermen van de site volgen per onderdeel.
 */
class HomeController extends Controller
{
    public function __invoke(UpMoveApi $api): View
    {
        return view('home', ['user' => $api->me()]);
    }
}
