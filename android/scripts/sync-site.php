<?php

/**
 * Kopieert de voorkant van de website (de map boven android/) naar de app, op dezelfde paden:
 * views, CSS, JavaScript, afbeeldingen, routes en de modellen/hulpklassen die de views nodig
 * hebben. Zo ziet en werkt de app precies als de site (zie ../docs/09-android-app.md).
 *
 * Draait vanzelf bij "npm run build" en "npm run dev" (package.json), dus elke app-build neemt
 * de laatste versie van de site mee. Handmatig: "composer sync-site".
 *
 * Waarom kopiëren en niet rechtstreeks verwijzen? Op de telefoon bestaat alleen de map
 * android/: alles wat de app nodig heeft, moet daarbinnen staan.
 *
 * De doelen hieronder zijn helemaal van de sync (ze staan in .gitignore): pas daar niets met
 * de hand aan, de wijziging verdwijnt bij de volgende sync. Eigen code van de app staat in
 * app/Native, app/Http, resources/app-views en routes/web.php.
 */
$app = dirname(__DIR__);
$site = dirname($app);

/** Pad op de site => pad in de app. */
$shared = [
    // Voorkant
    'resources/views' => 'resources/views',
    'resources/css' => 'resources/css',
    'resources/js' => 'resources/js',
    'public/js' => 'public/js',
    'public/images' => 'public/images',
    'public/favicon.ico' => 'public/favicon.ico',

    // Alle routes van de site (de app stuurt ze door via de app-brug, zie routes/web.php)
    'routes/web.php' => 'routes/site.php',

    // Klassen die de views gebruiken (modellen, constanten, hulpfuncties). In de app praten
    // ze nooit met een database: de gegevens komen via de app-brug van de site.
    'app/Models' => 'app/Models',
    'app/Support' => 'app/Support',
    'app/Services' => 'app/Services',

    // Admin-dashboard (map admin/ van de site): views, CSS en JS op dezelfde paden, zodat
    // @vite('admin/resources/…') werkt; de routes stuurt de app net als de rest door via de brug.
    'admin/resources/views' => 'admin/resources/views',
    'admin/resources/css' => 'admin/resources/css',
    'admin/resources/js' => 'admin/resources/js',
    'admin/routes.php' => 'routes/admin.php',
];

if (! is_file($site.'/artisan') || ! is_dir($site.'/resources')) {
    fwrite(STDERR, "sync-site: de website is niet gevonden in {$site}.\n");
    exit(1);
}

$remove = function (string $path) use (&$remove): void {
    if (is_file($path)) {
        unlink($path);

        return;
    }

    if (! is_dir($path)) {
        return;
    }

    foreach (scandir($path) ?: [] as $item) {
        if ($item !== '.' && $item !== '..') {
            $remove($path.'/'.$item);
        }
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

$total = 0;

foreach ($shared as $from => $to) {
    if (! file_exists($site.'/'.$from)) {
        fwrite(STDERR, "sync-site: {$from} bestaat niet op de site.\n");
        exit(1);
    }

    // Eerst weg, zodat bestanden die op de site zijn verwijderd ook hier verdwijnen.
    $remove($app.'/'.$to);
    $total += $copy($site.'/'.$from, $app.'/'.$to);
}

// Oude plek van de kopie (vóór december 2026).
$remove($app.'/resources/site');

echo "sync-site: {$total} bestanden van de website gekopieerd.\n";
