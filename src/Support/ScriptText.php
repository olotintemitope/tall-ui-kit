<?php

namespace TallUiKit\Support;

use Illuminate\Support\Carbon;

/**
 * The kit's sentences that scripts show, in the page's language, for x-ui.head to print (window.uiKitText, read by
 * resources/js/text.js). Which sentences: resources/lang-scripts.json, kept complete by TranslationsTest.
 */
final class ScriptText
{
    /** @return array<string, string>|null null when there is nothing to translate */
    public static function forPage(): ?array
    {
        if (app()->getLocale() === 'en') {
            return null;
        }

        $text = [];
        foreach (self::sentences() as $sentence) {
            $line = __($sentence);
            if (is_string($line) && $line !== $sentence) {
                $text[$sentence] = $line;
            }
        }

        // Months and days as Laravel writes them on the page, so a date reads the same before and after the script starts.
        for ($month = 1; $month <= 12; $month++) {
            $date = Carbon::create(2026, $month, 1);
            $text[$date->format('F')] = $date->translatedFormat('F');
            $text['short:'.$date->format('F')] = $date->translatedFormat('M');
        }
        for ($day = 0; $day < 7; $day++) {
            $date = Carbon::create(2026, 11, 1 + $day);
            $text[$date->format('l')] = $date->translatedFormat('l');
            $text['short:'.$date->format('l')] = $date->isoFormat('dd');
        }

        return $text;
    }

    /** @return list<string> */
    public static function sentences(): array
    {
        return json_decode((string) file_get_contents(dirname(__DIR__, 2).'/resources/lang-scripts.json'), true, flags: JSON_THROW_ON_ERROR);
    }
}
