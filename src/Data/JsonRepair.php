<?php

namespace HelgeSverre\ReceiptScanner\Data;

use HelgeSverre\ReceiptScanner\Exceptions\InvalidJsonReturnedError;
use Illuminate\Support\Arr;

/**
 * Models sometimes return a list or an object where a plain value is expected,
 * like an address split into street and city. This turns those back into plain values.
 */
class JsonRepair
{
    public static function string(mixed $value): ?string
    {
        if (! is_array($value)) {
            return $value === null ? null : (string) $value;
        }

        $parts = array_filter(Arr::flatten($value), fn ($part) => $part !== null && $part !== '');

        return $parts === [] ? null : implode(', ', $parts);
    }

    /**
     * Only unwraps values with a single possible meaning, so that a wrong amount is never returned.
     *
     * @throws InvalidJsonReturnedError
     */
    public static function number(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if ($value === []) {
            return null;
        }

        if (array_is_list($value) && count($value) === 1) {
            return self::number($value[0]);
        }

        $amount = $value['amount'] ?? $value['value'] ?? null;

        if ($amount === null || is_array($amount)) {
            throw new InvalidJsonReturnedError('Expected a single number, got: '.json_encode($value));
        }

        return $amount;
    }

    public static function merchant(mixed $value): array
    {
        if (is_array($value) && $value !== [] && array_is_list($value)) {
            $value = $value[0];
        }

        return is_array($value) ? $value : ['name' => $value];
    }

    public static function lineItems(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        // A single line item that is not wrapped in a list
        if (array_key_exists('text', $value) || array_key_exists('price', $value)) {
            $value = [$value];
        }

        return array_map(fn ($item) => is_array($item) ? $item : ['text' => $item], $value);
    }
}
