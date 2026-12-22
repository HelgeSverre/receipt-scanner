<?php

use HelgeSverre\ReceiptScanner\Data\Receipt;
use HelgeSverre\ReceiptScanner\Exceptions\InvalidJsonReturnedError;

it('repairs values the model returned in the wrong shape', function (array $json, string $field, mixed $expected) {
    expect(data_get(Receipt::fromJson($json)->toArray(), $field))->toBe($expected);
})->with([
    'address object' => [
        ['merchant' => ['address' => ['building' => 'B', 'street' => 'Strandgaten 12', 'floor' => null, 'city' => 'Bergen']]],
        'merchant.address', 'B, Strandgaten 12, Bergen',
    ],
    'address list' => [['merchant' => ['address' => ['1 Main St', 'New York']]], 'merchant.address', '1 Main St, New York'],
    'list of address objects' => [
        ['merchant' => ['address' => [['street' => '1 Main St'], ['street' => '2 Side St']]]],
        'merchant.address', '1 Main St, 2 Side St',
    ],
    'empty address' => [['merchant' => ['address' => []]], 'merchant.address', null],
    'plain address is unchanged' => [['merchant' => ['address' => '1 Main St, New York']], 'merchant.address', '1 Main St, New York'],
    'phone list' => [['merchant' => ['phone' => ['1', '2']]], 'merchant.phone', '1, 2'],
    'merchant as a string' => [['merchant' => 'Walmart'], 'merchant.name', 'Walmart'],
    'merchant as a list' => [['merchant' => [['name' => 'Walmart']]], 'merchant.name', 'Walmart'],
    'no merchant' => [['merchant' => null], 'merchant.name', null],
    'order ref list' => [['orderRef' => ['A1', 'B2']], 'orderRef', 'A1, B2'],
    'order ref number' => [['orderRef' => 66907], 'orderRef', '66907'],
    'date list' => [['date' => ['2024-01-02']], 'date', '2024-01-02 00:00:00'],
    'lowercase currency' => [['currency' => 'usd'], 'currency', 'USD'],
    'currency list' => [['currency' => ['USD']], 'currency', 'USD'],
    'no currency' => [['currency' => null], 'currency', null],
    'total object' => [['totalAmount' => ['amount' => 12.5, 'currency' => 'USD']], 'totalAmount', 12.5],
    'tax list with one entry' => [['taxAmount' => [['rate' => '15%', 'amount' => 1.5]]], 'taxAmount', 1.5],
    'line item price object' => [['lineItems' => [['text' => 'Milk', 'price' => ['value' => 2.5]]]], 'lineItems.0.price', 2.5],
    'line item text list' => [['lineItems' => [['text' => ['Milk', '1L'], 'price' => 2]]], 'lineItems.0.text', 'Milk, 1L'],
    'single line item' => [['lineItems' => ['text' => 'Milk', 'price' => 2.5]], 'lineItems.0.price', 2.5],
    'line item as a string' => [['lineItems' => ['Milk']], 'lineItems.0.text', 'Milk'],
    'no line items' => [['lineItems' => null], 'lineItems', []],
]);

it('fails instead of guessing when an amount is ambiguous', function (mixed $amount, bool $forgiving) {
    config()->set('receipt-scanner.use_forgiving_number_parser', $forgiving);

    Receipt::fromJson(['totalAmount' => $amount]);
})->with([
    'several amounts' => [[10.0, 12.5]],
    'unknown keys' => [['net' => 10.0, 'gross' => 12.5]],
])->with([true, false])->throws(InvalidJsonReturnedError::class);
