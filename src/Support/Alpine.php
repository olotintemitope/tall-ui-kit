<?php

namespace TallUiKit\Support;

use JsonSerializable;
use Illuminate\Contracts\Support\Arrayable;

/**
 * A PHP value as a JavaScript literal that Alpine's CSP-safe build can read.
 *
 * Laravel's `@js` and `Js::from()` print arrays and objects as `JSON.parse('...')`, and the CSP build refuses
 * every global (JSON included) and evaluates no code it cannot parse itself. A plain literal (`{"a":1}`,
 * `["x"]`, `"text"`, `true`, `null`) is read by both builds. The result is not HTML-escaped: echo it with
 * `{{ }}` or `@uiJs()` inside an attribute (both escape), never raw.
 */
final class Alpine
{
    public static function literal(mixed $value): string
    {
        if ($value instanceof Arrayable && ! $value instanceof JsonSerializable) {
            $value = $value->toArray();
        }

        return json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR
        );
    }
}
