<?php

use HelgeSverre\ReceiptScanner\Data\Receipt;
use HelgeSverre\ReceiptScanner\Exceptions\InvalidJsonReturnedError;
use HelgeSverre\ReceiptScanner\Facades\ReceiptScanner;
use HelgeSverre\ReceiptScanner\ModelNames;
use HelgeSverre\ReceiptScanner\Prompt;
use HelgeSverre\ReceiptScanner\ReceiptSchema;
use HelgeSverre\ReceiptScanner\TextContent;
use HelgeSverre\ReceiptScanner\TextLoader\TextractUsingS3Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat;
use OpenAI\Responses\Chat\CreateResponse as ChatResponse;

it('validates parsing of receipt data into dto', function () {
    OpenAI::fake([
        ChatResponse::fake([
            'model' => ModelNames::GPT6_LUNA,
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => 'assistant',
                        'content' => file_get_contents(__DIR__.'/samples/wolt-pizza-norwegian.json'),
                        'function_call' => null,
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
        ]),
    ]);

    $text = file_get_contents(__DIR__.'/samples/wolt-pizza-norwegian.txt');
    $result = ReceiptScanner::scan($text, model: ModelNames::GPT6_LUNA);

    expect($result)->toBeInstanceOf(Receipt::class)
        ->and($result->totalAmount)->toBe(568.00)
        ->and($result->orderRef)->toBe('61e4fb2646c424c5cbc9bc88')
        ->and($result->date->format('Y-m-d'))->toBe('2023-07-21')
        ->and($result->taxAmount)->toBe(74.08)
        ->and($result->currency->value)->toBe('NOK')
        ->and($result->merchant->name)->toBe('Minde Pizzeria')
        ->and($result->merchant->vatId)->toBe('921670362MVA')
        ->and($result->merchant->address)->toBe('Conrad Mohrs veg 5, 5068 Bergen, NOR');

    $expectedResult = json_decode(file_get_contents(__DIR__.'/samples/wolt-pizza-norwegian.json'), true);

    foreach ($result->lineItems as $index => $lineItem) {
        expect($lineItem->text)->toBe($expectedResult['lineItems'][$index]['text'], "was '{$lineItem->text}' instead")
            ->and((float) $lineItem->qty)->toBe((float) $expectedResult['lineItems'][$index]['qty'], "was '{$lineItem->qty}' instead")
            ->and($lineItem->price)->toBe($expectedResult['lineItems'][$index]['price'], "was '{$lineItem->price}' instead")
            ->and($lineItem->sku)->toBe($expectedResult['lineItems'][$index]['sku'], "was '{$lineItem->sku}' instead");
    }
});

it('validates returning parsed receipt as array', function () {
    OpenAI::fake([
        ChatResponse::fake(['choices' => [['message' => ['content' => file_get_contents(__DIR__.'/samples/wolt-pizza-norwegian.json')]]]]),
    ]);

    $text = file_get_contents(__DIR__.'/samples/wolt-pizza-norwegian.txt');
    $result = ReceiptScanner::scan($text, asArray: true);

    expect($result)->toBeArray()
        ->and($result['totalAmount'])->toBe(568.00)
        ->and($result['orderRef'])->toBe('61e4fb2646c424c5cbc9bc88')
        ->and($result['date'])->toBe('2023-07-21')
        ->and($result['taxAmount'])->toBe(74.08)
        ->and($result['currency'])->toBe('NOK')
        ->and($result['merchant']['name'])->toBe('Minde Pizzeria')
        ->and($result['merchant']['vatId'])->toBe('921670362MVA')
        ->and($result['merchant']['address'])->toBe('Conrad Mohrs veg 5, 5068 Bergen, NOR');
});

it('loads prompts and injects context into blade files', function () {
    $prompt = Prompt::load('receipt', ['context' => 'hello world']);
    expect($prompt)->toBeString()
        ->and(Str::contains($prompt, 'hello world'))->toBeTrue();
});

it('can load a pdf via s3', function () {
    $ocr = resolve(TextractUsingS3Upload::class);

    $pdfFile = file_get_contents(__DIR__.'/samples/wolt-food-delivery.pdf');

    $text = $ocr->load($pdfFile);

    expect($text)->toBeInstanceOf(TextContent::class)
        ->and(Str::contains($text, 'Helge Sverre Hessevik Liseth'))->toBeTrue()
        ->and(Str::contains($text, '651852288660ad9ab17636df'))->toBeTrue();

})->skip(fn () => ! env('TEXTRACT_KEY'), 'TEXTRACT_KEY is not set');

it('throws exception when storage operation fails', function () {
    Storage::shouldReceive('disk->put')->andReturn(false);

    $ocr = resolve(TextractUsingS3Upload::class);

    $file = UploadedFile::fake()->create('document.pdf');

    $this->expectException(Exception::class);
    $ocr->load($file);
});

it('sends parameters the model accepts', function (array $arguments, array $expected) {
    $json = file_get_contents(__DIR__.'/samples/wolt-pizza-norwegian.json');
    OpenAI::fake([ChatResponse::fake(['choices' => [['message' => ['content' => $json]]]])]);

    ReceiptScanner::scan('receipt', ...$arguments);

    OpenAI::assertSent(Chat::class, function (string $method, array $parameters) use ($expected) {
        unset($parameters['messages'], $parameters['response_format']);

        return $parameters === $expected;
    });
})->with([
    'default model' => [
        [],
        ['model' => 'gpt-6-luna', 'max_completion_tokens' => 2000, 'temperature' => 0.1, 'reasoning_effort' => 'none'],
    ],
    'reasoning enabled' => [
        ['reasoningEffort' => 'low'],
        ['model' => 'gpt-6-luna', 'max_completion_tokens' => 2000, 'reasoning_effort' => 'low'],
    ],
    'model without a default effort' => [
        ['model' => ModelNames::GPT6_2_SOL],
        ['model' => 'gpt-6.2-sol', 'max_completion_tokens' => 2000],
    ],
    'non-reasoning model' => [
        ['model' => 'gpt-4o-mini', 'maxTokens' => 500],
        ['model' => 'gpt-4o-mini', 'max_completion_tokens' => 500, 'temperature' => 0.1],
    ],
    'explicit temperature' => [
        ['temperature' => 0.3],
        ['model' => 'gpt-6-luna', 'max_completion_tokens' => 2000, 'temperature' => 0.3, 'reasoning_effort' => 'none'],
    ],
]);

it('keeps the date empty when the receipt has none', function () {
    expect(Receipt::fromJson(['date' => null])->date)->toBeNull()
        ->and(Receipt::fromJson([])->date)->toBeNull();
});

function fakeResponse(?string $content): void
{
    OpenAI::fake([ChatResponse::fake(['choices' => [['message' => ['content' => $content]]]])]);
}

function assertResponseFormat(array $expected): void
{
    OpenAI::assertSent(Chat::class, fn (string $method, array $parameters) => $parameters['response_format'] === $expected);
}

it('uses the receipt schema for the receipt template', function () {
    fakeResponse('{"orderRef": "1"}');

    ReceiptScanner::scan('receipt');

    assertResponseFormat([
        'type' => 'json_schema',
        'json_schema' => ['name' => 'receipt', 'strict' => true, 'schema' => ReceiptSchema::make()],
    ]);
});

it('uses json mode for other templates', function () {
    View::prependNamespace('receipt-scanner', __DIR__.'/prompts');
    fakeResponse('{"vendor_name": "Walmart"}');

    expect(ReceiptScanner::scan('receipt', template: 'minimal', asArray: true))->toBe(['vendor_name' => 'Walmart']);

    assertResponseFormat(['type' => 'json_object']);
});

it('accepts a custom schema', function () {
    View::prependNamespace('receipt-scanner', __DIR__.'/prompts');
    fakeResponse('{"vendor_name": "Walmart"}');
    $schema = [
        'type' => 'object',
        'properties' => ['vendor_name' => ['type' => 'string']],
        'required' => ['vendor_name'],
        'additionalProperties' => false,
    ];

    ReceiptScanner::scan('receipt', template: 'minimal', asArray: true, schema: $schema);

    assertResponseFormat([
        'type' => 'json_schema',
        'json_schema' => ['name' => 'receipt', 'strict' => true, 'schema' => $schema],
    ]);
});

it('has the same fields in the schema and the dto', function () {
    $schema = ReceiptSchema::make()['properties'];
    $receipt = Receipt::fromJson(['lineItems' => [['text' => 'Milk']]])->toArray();

    expect(array_keys($schema))->toEqualCanonicalizing(array_keys($receipt))
        ->and(array_keys($schema['merchant']['properties']))->toEqualCanonicalizing(array_keys($receipt['merchant']))
        ->and(array_keys($schema['lineItems']['items']['properties']))->toEqualCanonicalizing(array_keys($receipt['lineItems'][0]));
});

it('throws when the model returns no usable answer', function (?string $content) {
    fakeResponse($content);

    ReceiptScanner::scan('receipt');
})->with([null, '', '{"orderRef": "1", "lineIt'])->throws(InvalidJsonReturnedError::class);

it('uses the schema from the config', function (string $template) {
    View::prependNamespace('receipt-scanner', __DIR__.'/prompts');
    config()->set('receipt-scanner.schemas', [$template => ['type' => 'object', 'description' => 'config']]);
    fakeResponse('{"vendor_name": "Walmart"}');

    ReceiptScanner::scan('receipt', template: $template, asArray: true);

    assertResponseFormat([
        'type' => 'json_schema',
        'json_schema' => ['name' => 'receipt', 'strict' => true, 'schema' => ['type' => 'object', 'description' => 'config']],
    ]);
})->with(['minimal', 'receipt']);

it('prefers the schema argument over the config', function () {
    config()->set('receipt-scanner.schemas', ['receipt' => ['description' => 'config']]);
    fakeResponse('{"vendor_name": "Walmart"}');

    ReceiptScanner::scan('receipt', asArray: true, schema: ['description' => 'argument']);

    assertResponseFormat([
        'type' => 'json_schema',
        'json_schema' => ['name' => 'receipt', 'strict' => true, 'schema' => ['description' => 'argument']],
    ]);
});
