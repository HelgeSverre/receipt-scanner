<?php

use HelgeSverre\ReceiptScanner\Data\Receipt;
use HelgeSverre\ReceiptScanner\Facades\ReceiptScanner;
use HelgeSverre\ReceiptScanner\Facades\Text;

/*
 * Calls the real OpenAI API with the default model.
 */
it('scans every sample with the default model', function (string $loader, string $file, array $expected) {
    if (! env('OPENAI_API_KEY') || ($loader === 'textract' && ! env('TEXTRACT_KEY'))) {
        $this->markTestSkipped('API credentials are not set');
    }

    $text = Text::{$loader}(file_get_contents(__DIR__."/samples/$file"));
    $result = ReceiptScanner::scan($text);

    expect([
        $result->orderRef,
        $result->date?->format('Y-m-d'),
        $result->taxAmount,
        $result->totalAmount,
        $result->currency?->value,
        round(array_sum(array_column($result->lineItems, 'price')), 2),
    ])->toBe(array_slice($expected, 0, 6));

    if ($expected[6] !== null) {
        expect($result->merchant->name)->toMatch($expected[6]);
    }
})->with([
    // loader, file, [orderRef, date, tax, total, currency, sum of line items, merchant]
    ['text', 'wolt-pizza-norwegian.txt', ['61e4fb2646c424c5cbc9bc88', '2023-07-21', 74.08, 568.0, 'NOK', 568.0, '/Minde Pizzeria/']],
    ['pdf', 'wolt-food-delivery.pdf', ['651852288660ad9ab17636df', '2023-09-30', 81.9, 648.0, 'NOK', 648.0, '/Fly Chicken/']],
    ['pdf', 'laravel-certification-invoice.pdf', ['0276', '2021-08-15', 0.0, 199.0, 'EUR', 199.0, '/Human Music|Laravel/']],
    ['html', 'paddle-fake-subscription.html', [null, '2023-09-21', 249.25, 1246.25, 'NOK', 997.0, '/Company Inc|Paddle/']],
    ['textract', 'grocery-receipt-norwegian-spar.jpg', ['66907', '2022-10-30', 109.73, 852.0, 'NOK', 852.0, '/SPAR/i']],
    ['text', 'multi-line-address.txt', ['20391', '2024-02-11', 353.57, 3300.0, 'NOK', 3300.0, '/Hotel Fjordgarden/']],
    ['word', 'word-document.doc', [null, null, 0.0, 0.0, null, 0.0, null]],
]);

// Contracts are not receipts, and which fields the model fills in varies between runs.
it('handles documents that are not receipts', function (string $loader, string $file) {
    $result = ReceiptScanner::scan(Text::{$loader}(file_get_contents(__DIR__."/samples/$file")));

    expect($result)->toBeInstanceOf(Receipt::class);
})->with([
    ['word', 'contract.docx'],
    ['rtf', 'contract.rtf'],
])->skip(fn () => ! env('OPENAI_API_KEY'), 'OPENAI_API_KEY is not set');
