<?php

namespace HelgeSverre\ReceiptScanner;

/**
 * The JSON schema for the built-in receipt template. The fields match the Receipt DTO.
 */
class ReceiptSchema
{
    public static function make(): array
    {
        return self::object([
            'orderRef' => self::nullable('string', 'Order, invoice or receipt number'),
            'date' => self::nullable('string', 'Purchase date as YYYY-MM-DD'),
            'taxAmount' => self::nullable('number', 'Total tax'),
            'totalAmount' => self::nullable('number', 'Total amount, including tax'),
            'currency' => self::nullable('string', 'ISO 4217 code'),
            'merchant' => self::object([
                'name' => self::nullable('string', 'Store, restaurant or brand name, preferred over the legal entity'),
                'vatId' => self::nullable('string', 'VAT or organisation number'),
                'address' => self::nullable('string', 'Full address on one line, including zip code, city and country if stated'),
                'city' => self::nullable('string'),
                'zip' => self::nullable('string'),
                'country' => self::nullable('string'),
                'website' => self::nullable('string'),
                'email' => self::nullable('string'),
                'phone' => self::nullable('string'),
            ]),
            'lineItems' => [
                'type' => 'array',
                'items' => self::object([
                    'text' => self::nullable('string'),
                    'qty' => self::nullable('number'),
                    'price' => ['type' => 'number', 'description' => 'Price for the line'],
                    'sku' => self::nullable('string', 'Product number'),
                ]),
            ],
        ]);
    }

    // Strict mode requires every property to be listed as required, optional ones are nullable instead.
    protected static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }

    protected static function nullable(string $type, ?string $description = null): array
    {
        return array_filter(['type' => [$type, 'null'], 'description' => $description]);
    }
}
