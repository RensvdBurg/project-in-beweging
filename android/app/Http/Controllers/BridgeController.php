<?php

namespace App\Http\Controllers;

use App\Native\Bridge;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Elk scherm van de site in de app: doorsturen via de app-brug (zie App\Native\Bridge en
 * routes/web.php).
 */
class BridgeController extends Controller
{
    public function __invoke(Request $request, Bridge $bridge): Response
    {
        return $bridge->forward($request);
    }
}
