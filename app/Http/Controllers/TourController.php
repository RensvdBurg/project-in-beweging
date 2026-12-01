<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Tours;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Onthoudt dat een rondleiding is bekeken of weggeklikt (aangeroepen door resources/js/tour.js).
 */
class TourController extends Controller
{
    public function store(Request $request): Response
    {
        $tour = $request->validate([
            'tour' => ['required', 'string', Rule::in(Tours::all())],
        ])['tour'];

        // Vergrendelen, zodat twee pagina's tegelijk elkaars rondleiding niet overschrijven.
        DB::transaction(function () use ($request, $tour): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $seen = array_values(array_unique([...($user->seen_tours ?? []), $tour]));

            $user->forceFill(['seen_tours' => $seen])->save();
        });

        return response()->noContent();
    }
}
