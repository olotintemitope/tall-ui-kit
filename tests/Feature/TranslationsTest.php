<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Symfony\Component\Process\Process;
use TallUiKit\Support\DateInput;
use TallUiKit\Support\Exports\ExportRange;
use TallUiKit\Support\ScriptText;

/*
 * Every sentence the kit shows goes through __() or trans_choice() in views and classes, and t(), many() or $uiText() in
 * scripts, with the English sentence as its key. These tests collect them and check that each language file has them all.
 */

/** The sentences given to these functions: the string literals of the first argument, and for many() of the next two. */
function kitSentencesIn(string $code, string $functions): array
{
    $code = preg_replace(['/\{\{--.*?--\}\}/s', '#(?<=\s)/\*.*?\*/#s'], '', $code);
    preg_match_all('/(?<![\w$>]|[a-z)\]]\.)(?:'.$functions.')\(/', $code, $calls, PREG_OFFSET_CAPTURE);
    $found = [];
    foreach ($calls[0] as [$call, $at]) {
        $i = $at + strlen($call);
        $wanted = str_starts_with($call, 'many') ? [1, 2] : [0];
        for ($depth = 0, $argument = 0; $i < strlen($code); $i++) {
            $char = $code[$i];
            if ($char === "'") {
                for ($text = '', $i++; $code[$i] !== "'"; $i++) {
                    $text .= $code[$i] === '\\' ? $code[++$i] : $code[$i];
                }
                // 'year' in unit === 'year' is compared, not shown
                if ($depth === 0 && in_array($argument, $wanted, true) && ! preg_match('/(==|!=)=?\s*$/', substr($code, 0, $i - strlen($text) - 1))) {
                    $found[] = $text;
                }
            } elseif (str_contains('([{', $char)) {
                $depth++;
            } elseif (str_contains(')]}', $char)) {
                if ($depth-- === 0) {
                    break;
                }
            } elseif ($char === ',' && $depth === 0 && ++$argument > max($wanted)) {
                break;
            }
        }
    }

    return array_values(array_filter(array_unique($found), fn (string $text): bool => preg_match('/[A-Za-z]{2}/', $text) === 1 && ! str_starts_with($text, 'short:')));
}

/** @return array{scripts: list<string>, all: list<string>} */
function kitSentences(): array
{
    $files = fn (string $dir, string $ending): array => array_filter(array_map(
        fn (SplFileInfo $file): string => $file->getPathname(),
        iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(kit_path($dir), FilesystemIterator::SKIP_DOTS)), false),
    ), fn (string $path): bool => str_ends_with($path, $ending));

    // Words picked by a variable: the kind of value a date field takes.
    $scripts = ['date', 'date and time', 'time', 'month', 'week', 'dates', 'year'];
    foreach ($files('resources/js', '.js') as $file) {
        array_push($scripts, ...kitSentencesIn(file_get_contents($file), 't|many'));
    }
    // Named by a constant or a loop.
    $all = [...array_values(DateInput::PRESETS), ...array_values(ExportRange::PRESETS), 'Table', 'State', 'Columns', 'Filters', 'Actions'];
    foreach ([...$files('resources/views', '.php'), ...$files('src', '.php')] as $file) {
        $code = file_get_contents($file);
        array_push($scripts, ...kitSentencesIn(str_replace('$uiText(', ' uiText(', $code), 'uiText'));
        array_push($all, ...kitSentencesIn($code, '__|trans_choice'));
    }
    $scripts = array_values(array_unique($scripts));
    sort($scripts);
    $all = array_values(array_unique([...$all, ...$scripts]));
    sort($all);

    return ['scripts' => $scripts, 'all' => $all];
}

/** The slots and plural marks a translation has to keep. */
function kitSlots(string $text): array
{
    preg_match_all('/:[a-z]+/', $text, $slots);
    $slots = array_unique($slots[0]);
    sort($slots);

    return [$slots, array_map(fn (string $part): string => preg_match('/^\s*([\[{][^\]}]*[\]}])/', $part, $mark) ? $mark[1] : '', explode('|', $text))];
}

it('lists every sentence that scripts show', function () {
    if (getenv('KIT_WRITE_SENTENCES')) {
        file_put_contents(kit_path('resources/lang-scripts.json'), json_encode(kitSentences()['scripts'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        file_put_contents(getenv('KIT_WRITE_SENTENCES'), json_encode(kitSentences()['all'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    expect(ScriptText::sentences())->toBe(kitSentences()['scripts']);
});

it('has every sentence in every language, with its slots', function (string $locale) {
    $lines = json_decode(file_get_contents(kit_path("lang/{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);
    $sentences = kitSentences()['all'];

    expect(count($sentences))->toBeGreaterThan(400)
        ->and(array_values(array_diff($sentences, array_keys($lines))))->toBe([], "Missing from lang/{$locale}.json")
        ->and(array_values(array_diff(array_keys($lines), $sentences)))->toBe([], "No longer used in lang/{$locale}.json");
    foreach ($lines as $sentence => $line) {
        expect(kitSlots($line))->toBe(kitSlots($sentence), "{$locale}: {$sentence}");
    }
})->with(['es', 'fr', 'ha', 'ig', 'pcm', 'yo']);

it('leaves no English written straight into a view', function () {
    $left = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(kit_path('resources/views'), FilesystemIterator::SKIP_DOTS)) as $file) {
        $code = preg_replace(['/\{\{--.*?--\}\}/s', '#(?<=\s)/\*.*?\*/#s'], '', file_get_contents($file->getPathname()));
        // a label or title that starts with a word, and a line of text between two tags
        preg_match_all('/(?:aria-label|title|placeholder|alt|label)="[A-Z][a-z]+[^"]*"|(?<![-=?&])>\s*[A-Z][a-z]+(?: [a-z]+)*\s*(?:<\/|\{\{)/', $code, $found);
        foreach ($found[0] as $text) {
            $left[] = basename($file->getPathname()).': '.$text;
        }
    }

    expect($left)->toBe([]);
});

it('prints the script sentences in the head only when the page is not in English', function () {
    expect(ScriptText::forPage())->toBeNull()->and(Blade::render('<x-ui.head />'))->not->toContain('uiKitText');

    app()->setLocale('fr');
    Carbon::setLocale('fr');
    $text = ScriptText::forPage();
    expect($text)->toMatchArray(['No matches' => 'Aucun résultat', 'August' => 'août', 'short:August' => 'août', 'Monday' => 'lundi'])
        ->and(Blade::render('<x-ui.head />'))->toContain('window.uiKitText')->toContain('(function (root) {');
});

it('lets the app replace a sentence', function () {
    app()->setLocale('fr');
    app('translator')->addLines(['*.Search' => 'Chercher'], 'fr');

    expect(__('Search'))->toBe('Chercher');
});

it('writes the same date in the page and in the scripts', function (string $locale) {
    app()->setLocale($locale);
    Carbon::setLocale($locale);
    $values = array_map(fn (int $month): string => sprintf('2026-%02d-05', $month), range(1, 12));
    $script = 'globalThis.window = { uiKitText: '.json_encode(ScriptText::forPage()).' };'
        .'const D = await import('.json_encode('file://'.kit_path('resources/js/date-core.js')).');'
        .'const ref = D.make(2026, 0, 1);'
        .'console.log(JSON.stringify('.json_encode($values).'.map((v) => [D.formatDate(v), D.parse("date", D.formatDate(v), ref)])));';
    $process = new Process(['node', '--input-type=module', '-e', $script]);
    $process->mustRun();

    foreach (json_decode($process->getOutput(), true) as $i => [$shown, $parsed]) {
        expect($shown)->toBe(DateInput::display('date', $values[$i]))->and($parsed)->toBe($values[$i]);
    }
})->with(['en', 'es', 'fr', 'ha', 'ig', 'pcm', 'yo']);

afterEach(fn () => Carbon::setLocale('en'));

it('shows an apostrophe in a menu item as an apostrophe', function () {
    expect(Blade::render('<x-ui.sidebar.item href="/a">{{ $text }}</x-ui.sidebar.item>', ['text' => "Centres d'examen"]))
        ->toContain('Centres d&#039;examen')->not->toContain('&amp;#039;');
});
