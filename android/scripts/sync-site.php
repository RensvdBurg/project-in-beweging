<?php

/**
 * Kopieert gedeelde bestanden van de website (de map boven android/) naar
 * android/resources/site/, zodat de app dezelfde styling en schermen gebruikt.
 *
 * Draait vanzelf vóór "npm run build" en "npm run dev" (package.json), dus elke app-build
 * neemt de laatste versie van de site mee. Handmatig: "composer sync-site".
 *
 * Waarom kopiëren en niet rechtstreeks verwijzen? Op de telefoon bestaat alleen de map
 * android/: alles wat de app nodig heeft, moet daarbinnen staan.
 *
 * Pas resources/site/ nooit met de hand aan: de wijziging verdwijnt bij de volgende sync.
 * Wil de app iets anders dan de site, zet dan een eigen bestand met dezelfde naam in
 * android/resources/views (die gaat voor, zie AppServiceProvider).
 */
$app = dirname(__DIR__);
$site = dirname($app);
$target = $app.'/resources/site';

/** Bestanden en mappen van de site (pad vanaf de site) => pad in resources/site. */
$shared = [
    // Tailwind-thema en alle klassen van de site.
    'resources/css/app.css' => 'css/app.css',

    // Aanmelden en registreren.
    'resources/views/auth/login.blade.php' => 'views/auth/login.blade.php',
    'resources/views/auth/partials' => 'views/auth/partials',
    'resources/js/login.js' => 'js/login.js',
];

if (! is_file($site.'/artisan') || ! is_dir($site.'/resources')) {
    fwrite(STDERR, "sync-site: de website is niet gevonden in {$site}.\n");
    exit(1);
}

$removeDirectory = function (string $path) use (&$removeDirectory): void {
    foreach (scandir($path) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }

        $full = $path.'/'.$item;
        is_dir($full) ? $removeDirectory($full) : unlink($full);
    }

    rmdir($path);
};

$copy = function (string $from, string $to) use (&$copy): int {
    if (is_dir($from)) {
        $count = 0;

        foreach (scandir($from) ?: [] as $item) {
            if ($item !== '.' && $item !== '..') {
                $count += $copy($from.'/'.$item, $to.'/'.$item);
            }
        }

        return $count;
    }

    if (! is_dir(dirname($to))) {
        mkdir(dirname($to), 0777, true);
    }

    copy($from, $to);

    return 1;
};

// Eerst alles weg, zodat bestanden die op de site zijn verwijderd ook hier verdwijnen.
if (is_dir($target)) {
    $removeDirectory($target);
}

$total = 0;

foreach ($shared as $from => $to) {
    if (! file_exists($site.'/'.$from)) {
        fwrite(STDERR, "sync-site: {$from} bestaat niet op de site.\n");
        exit(1);
    }

    $total += $copy($site.'/'.$from, $target.'/'.$to);
}

file_put_contents($target.'/README.md', "Gekopieerd van de website door scripts/sync-site.php. Niet aanpassen.\n");

echo "sync-site: {$total} bestanden van de website gekopieerd naar resources/site.\n";
