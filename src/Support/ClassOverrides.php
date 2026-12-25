<?php

namespace TallUiKit\Support;

/**
 * Lets the classes a caller passes replace a component's own defaults.
 *
 * Blade's `$attributes->class()` only appends, so a component's `inline-flex` and a
 * caller's `block` both land on the element, and Tailwind's stylesheet order (not the
 * order in the attribute) decides which one wins. The component's defaults usually do,
 * and the caller's layout is silently ignored: a `w-full justify-between` header stays
 * centred, a `block` card link stays a row.
 *
 * `apply()` drops each default whose group the caller sets, without a variant prefix:
 * display, justify-content, align-items, text-align, gap, padding, width, height,
 * min-height. A prefixed caller class (`sm:block`) leaves the default in place, since it
 * only applies at that breakpoint or state.
 */
final class ClassOverrides
{
    private const DISPLAY = ['block', 'inline-block', 'inline', 'flex', 'inline-flex', 'grid', 'inline-grid', 'hidden', 'contents', 'table', 'flow-root'];

    /**
     * @param  array<int|string, mixed>|string  $defaults  class strings (empty ones skipped)
     * @return string the defaults the caller does not override, space-separated
     */
    public static function apply(array|string $defaults, ?string $callerClasses): string
    {
        $tokens = [];
        foreach ((array) $defaults as $chunk) {
            if (is_string($chunk) && $chunk !== '') {
                array_push($tokens, ...preg_split('/\s+/', trim($chunk)));
            }
        }

        $set = [];
        foreach (preg_split('/\s+/', trim((string) $callerClasses)) ?: [] as $class) {
            $group = self::group($class);
            if ($group !== null) {
                $set[$group] = true;
            }
        }

        if ($set === []) {
            return implode(' ', $tokens);
        }

        return implode(' ', array_filter($tokens, function (string $token) use ($set): bool {
            $group = self::group($token);
            if ($group === null) {
                return true;
            }

            // `p-*` covers both axes, so it also replaces a default px-* or py-*.
            if (($group === 'px' || $group === 'py') && isset($set['p'])) {
                return false;
            }

            return ! isset($set[$group]);
        }));
    }

    private static function group(string $class): ?string
    {
        if ($class === '' || str_contains($class, ':')) {
            return null;
        }

        $class = ltrim($class, '!');

        return match (true) {
            in_array($class, self::DISPLAY, true) => 'display',
            (bool) preg_match('/^justify-(start|end|center|between|around|evenly|stretch|normal)$/', $class) => 'justify',
            str_starts_with($class, 'items-') => 'items',
            (bool) preg_match('/^text-(left|right|center|justify|start|end)$/', $class) => 'text-align',
            (bool) preg_match('/^gap-[^xy]/', $class) => 'gap',
            str_starts_with($class, 'p-') => 'p',
            str_starts_with($class, 'px-') => 'px',
            str_starts_with($class, 'py-') => 'py',
            str_starts_with($class, 'min-h-') => 'min-h',
            str_starts_with($class, 'w-') => 'w',
            str_starts_with($class, 'h-') => 'h',
            default => null,
        };
    }
}
