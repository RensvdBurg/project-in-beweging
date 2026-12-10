<?php

/*
|--------------------------------------------------------------------------
| Scheldwoordenfilter
|--------------------------------------------------------------------------
|
| Woorden die gebruikers niet mogen plaatsen (titels, beschrijvingen, reacties, "Over mij", namen en
| gebruikersnamen). Gebruikt door App\Rules\NoProfanity. Alles in kleine letters, zonder accenten.
|
| - "words": alleen als los woord. Voor korte of dubbelzinnige woorden: "lul" wordt geweigerd, maar
|   niet in "lullig"; "kanker" niet in "kankeronderzoek". Let op: een los woord
|   "kanker" (ook "sponsorloop tegen kanker") wordt wél geweigerd. Meervoud en vervoegingen apart
|   opnemen.
| - "fragments": ook midden in een woord ("fuck" in "motherfucking"). Alleen voor woorden die nooit
|   in een gewoon woord voorkomen.
|
| De filter maakt de tekst eerst gelijk: kleine letters, geen accenten, cijfers/tekens als letters
| (0→o, 1→i, 3→e, 4→a, 5→s, 7→t, @→a, $→s), herhaalde letters samengevoegd ("kuuut" → "kut") en
| leestekens als spatie ("k.u.t" is dus niet hetzelfde als "kut"; "kut_jan" wel een los woord "kut").
|
| Woorden die ook iets gewoons betekenen (zak, eikel, pik, nicht, teef, dick, cock, pussy, ...) staan
| er bewust niet in.
|
*/

return [
    'words' => [
        // Nederlands
        'kanker', 'kankeren', 'kut', 'kutten', 'tering', 'tyfus', 'tiefus', 'kolere', 'klere', 'godver',
        'godverdomme', 'gvd', 'lul', 'lullen', 'hoer', 'hoeren', 'slet', 'sletten', 'mongool', 'mongolen',
        'randdebiel', 'flikker', 'flikkers', 'nikker', 'nikkers', 'neger', 'negers', 'neuken', 'klootzak',
        'klootzakken', 'kankerlijer', 'teringlijer', 'tyfuslijer', 'klerelijer', 'kutwijf', 'kankerhoer',
        'teringhoer', 'hoerenzoon', 'spleetoog', 'spleetogen',

        // Engels
        'fuck', 'fucks', 'fucked', 'fucker', 'fuckers', 'fucking', 'shit', 'shitty', 'bullshit', 'bitch',
        'bitches', 'cunt', 'cunts', 'dickhead', 'asshole', 'assholes', 'whore', 'whores', 'slut', 'sluts',
        'nigger', 'niggers', 'nigga', 'niggas', 'faggot', 'faggots', 'retard', 'retarded', 'retards',
        'wanker', 'wankers', 'twat', 'twats', 'motherfucker', 'motherfuckers',
    ],

    'fragments' => [
        'fuck', 'nigger', 'nigga', 'faggot', 'kankerlijer', 'kankerhoer', 'kankermongool', 'teringlijer',
        'teringhoer', 'tyfuslijer', 'klerelijer', 'kutwijf', 'klootzak', 'godverdomme', 'hoerenzoon',
    ],
];
