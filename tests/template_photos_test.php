<?php
declare(strict_types=1);

/**
 * Template photos: every photo that replaces a drawn image is in place, used, credited and sized right.
 *
 *   php tests/template_photos_test.php [/path/to/builder]
 *
 * Runs on the files only (no server needed).
 */

require __DIR__ . '/support.php';

$root = rtrim($argv[1] ?? dirname(__DIR__), '/');
$pass = $fail = 0;
$dirs = glob("$root/templates/*/*_template_[0-9][0-9]", GLOB_ONLYDIR) ?: [];
check('100 templates found', count($dirs) === 100, (string) count($dirs));

$photos = $noSvg = $svgLeft = $broken = $uncredited = $tooWide = $badFile = 0;
$examples = [];
foreach ($dirs as $d) {
    $img = "$d/assets/images";
    $webps = glob("$img/*.webp") ?: [];
    $names = array_map(static fn ($p) => basename($p, '.webp'), $webps);
    $photos += count($webps);
    // Credits
    $credits = [];
    if (is_file("$img/photo-credits.csv") && ($fh = fopen("$img/photo-credits.csv", 'r'))) {
        $head = fgetcsv($fh, null, ',', '"', '');
        while (($row = fgetcsv($fh, null, ',', '"', '')) !== false) {
            $r = array_combine($head, $row);
            $credits[$r['File']] = $r;
        }
        fclose($fh);
    }
    foreach ($webps as $p) {
        $n = basename($p, '.webp');
        if (!is_file("$img/$n.svg")) {
            $noSvg++;
        }
        $info = @getimagesize($p);
        if (!$info || $info['mime'] !== 'image/webp') {
            $badFile++;
            $examples[] = "not WebP: $p";
            continue;
        }
        $max = preg_match('/^(hero|banner|cta)(-|$)/', $n) ? 1920 : (str_starts_with($n, 'about') ? 1400 : (preg_match('/^(team|doctor|chef|guide|agent|host|faculty)-\d+$/', $n) ? 800 : 1200));
        if ($info[0] > $max) {
            $tooWide++;
        }
        $c = $credits[basename($p)] ?? null;
        if (!$c || !str_starts_with((string) $c['Photo page'], 'https://') || trim((string) $c['License']) === '') {
            $uncredited++;
        }
    }
    // References: every photo is used, no reference still points at a drawing that has a photo, nothing broken
    $files = array_merge(["$d/demo.json"], glob("$d/{layouts,partials,sections}/*.php", GLOB_BRACE) ?: [], glob("$d/assets/css/*.css") ?: []);
    foreach ($files as $f) {
        preg_match_all('#images/([a-z0-9-]+)\.(svg|webp)\b#', (string) file_get_contents($f), $m, PREG_SET_ORDER);
        foreach ($m as [$_, $n, $ext]) {
            if ($ext === 'svg' && in_array($n, $names, true)) {
                $svgLeft++;
                $examples[] = basename($d) . ": $n.svg still used in " . basename($f);
            }
            if ($ext === 'webp' && !is_file("$img/$n.webp")) {
                $broken++;
                $examples[] = basename($d) . ": $n.webp missing";
            }
        }
    }
}
echo "  $photos photos in " . count($dirs) . " templates\n";
check('Photos are WebP files', $badFile === 0, implode('; ', array_slice($examples, 0, 3)));
check('Each photo sits next to the drawing it replaces (kept for websites created earlier)', $noSvg === 0, (string) $noSvg);
check('Templates use the photo wherever one exists', $svgLeft === 0, implode('; ', array_slice($examples, 0, 3)));
check('No reference to a missing photo', $broken === 0, implode('; ', array_slice($examples, 0, 3)));
check('Every photo is credited (photo page and licence) in photo-credits.csv', $uncredited === 0, (string) $uncredited);
check('No photo is wider than the template shows it', $tooWide === 0, (string) $tooWide);

$f = (string) file_get_contents("$root/tools/template-factory/factory.py");
check('Template factory keeps the photos when it rebuilds a template', str_contains($f, "assets/images/*.webp") && str_contains($f, 'template_photos.apply(dest)'));
check('Photo tool is in place', is_file("$root/tools/template-factory/photos.py"));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
