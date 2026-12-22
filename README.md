<p align="center"><img src=".github/header.png"></p>

> *Need more flexibility?* Try the [Extractor](https://github.com/HelgeSverre/extractor) package instead, a AI-Powered
> data extraction library for Laravel

# AI-Powered Receipt and Invoice Scanner for Laravel

![Latest Version on Packagist](https://img.shields.io/packagist/v/helgesverre/receipt-scanner.svg?style=flat-square)
![Total Downloads](https://img.shields.io/packagist/dt/helgesverre/receipt-scanner.svg?style=flat-square)

Easily extract structured receipt data from images, PDFs, and emails within your Laravel application using OpenAI.

## Features

- Light wrapper around OpenAI Chat and Completion endpoints.
- Accepts text as input and returns structured receipt information.
- Includes a well-tuned prompt for parsing receipts.
- Supports various input formats including Plain Text, PDF, Images, Word documents, and Web content.
- Integrates with [Textract](https://aws.amazon.com/textract/) for OCR functionality.

## Installation

Install the package via composer:

```bash
composer require helgesverre/receipt-scanner
```

Supports Laravel 10, 11, 12 and 13.

New Laravel 13 applications lock Guzzle 8, but `openai-php/laravel` requires Guzzle 7. If Composer reports a conflict, let
it change the locked version:

```bash
composer require helgesverre/receipt-scanner -W
```

Publish the config file:

```bash
php artisan vendor:publish --tag="receipt-scanner-config"
```

All the configuration options are documented in the configuration file.

Since this package uses the [OpenAI Laravel Package](https://github.com/openai-php/laravel), so you also need to publish
their config and add the `OPENAI_API_KEY` to your `.env` file:

```shell
php artisan vendor:publish --provider="OpenAI\Laravel\ServiceProvider"
```

```dotenv
OPENAI_API_KEY="your-key-here
```

## Usage

### Extracting receipt data from Plain Text

Plain text scanning is useful when you already have the textual representation of a receipt or invoice.

The example is from a Paddle.com receipt email, where I copied all the text in the email, and removed all the empty
lines.

```php
$text = <<<RECEIPT
Liseth Solutions AS
via software reseller Paddle.com
Thank you for your purchase!
Your full invoice is attached to this email.
Amount paid
Payment method
NOK 2,498.75
visa
ending in 4242
Test: SaaS Subscription - Pro Plan
September 22, 2023 11:04 am UTC - October 22, 2023 11:04 am UTC
NOK 1,999.00
QTY: 1
Subtotal
NOK 1,999.00
VAT
NOK 499.75
Amount paid*
NOK 2,498.75
*This payment will appear on your statement as: PADDLE.NET* EXAMPLEINC
NEED HELP?
Need help with your purchase? Please contact us on paddle.net.
logo
Paddle.com Market Ltd, Judd House, 18-29 Mora Street, London EC1V 8BT
© 2023 Paddle. All rights reserved.
RECEIPT;


ReceiptScanner::scan($text);
```

### Extracting data from other formats

```php
use HelgeSverre\ReceiptScanner\Facades\Text;

$textPlainText = Text::text(file_get_contents('./receipt.txt'));
$textPdf = Text::pdf(file_get_contents('./receipt.pdf'));
$textImageOcr = Text::textract(file_get_contents('./receipt.jpg'));
$textPdfOcr = Text::textractUsingS3Upload(file_get_contents('./receipt.pdf'));
$textWord = Text::word(file_get_contents('./receipt.doc'));
$textWeb = Text::web('https://example.com');
$textHtml = Text::html(file_get_contents('./receipt.html'));
```

After loading, you can pass the `TextContent` or the plain text (which can be retrieved by calling `->toString()`) into
the `ReceiptScanner::scan()` method.

```php
use HelgeSverre\ReceiptScanner\Facades\ReceiptScanner;

ReceiptScanner::scan($textPlainText)
ReceiptScanner::scan($textPdf)
ReceiptScanner::scan($textImageOcr)
ReceiptScanner::scan($textPdfOcr)
ReceiptScanner::scan($textWord)
ReceiptScanner::scan($textWeb)
ReceiptScanner::scan($textHtml)
```

## Receipt Data Model

The scanned receipt is parsed into a DTO which consists of a main `Receipt` class, which contains the receipt metadata,
and a `Merchant` dto, representing the seller on the receipt or invoice, and an array of `LineItem` DTOs holding each
individual line item.

- `HelgeSverre\ReceiptScanner\Data\Receipt`
- `HelgeSverre\ReceiptScanner\Data\Merchant`
- `HelgeSverre\ReceiptScanner\Data\LineItem`

The DTO has a `toArray()` method, which will result in a structure like this:

For flexibility, all fields are nullable.

```php
[
    "orderRef" => "string",
    "date" => "date",
    "taxAmount" => "number",
    "totalAmount" => "number",
    "currency" => "string",
    "merchant" => [
        "name" => "string",
        "vatId" => "string",
        "address" => "string",
        "city" => "string",
        "zip" => "string",
        "country" => "string",
        "website" => "string",
        "email" => "string",
        "phone" => "string",
    ],
    "lineItems" => [
        [
            "text" => "string",
            "sku" => "string",
            "qty" => "number",
            "price" => "number",
        ],
    ],
];
```

## Returning an Array instead of a DTO

If you prefer to work with an array instead of the built-in DTO, you can specify `asArray: true` when calling `scan()`

```php
use HelgeSverre\ReceiptScanner\Facades\ReceiptScanner;

ReceiptScanner::scan(
    $textPlainText
    asArray: true
)
```

## Specifying the model

To use a different model, you can specify the model name to use with the `model` named argument when calling
the `scan()` method.

```php
use HelgeSverre\ReceiptScanner\Facades\ReceiptScanner;
use HelgeSverre\ReceiptScanner\ModelNames;

// With the ModelNames class
ReceiptScanner::scan($content, model: ModelNames::GPT6_2_SOL)

// With a string
ReceiptScanner::scan($content, model: 'gpt-6.2-sol')
```

## All parameters and what they do

**`$text` (TextContent|string)**

The input text from the receipt or invoice that needs to be parsed. It accepts either a `TextContent` object or a
string.

**`$model` (string)

This parameter specifies the OpenAI model used for the extraction process.

`HelgeSverre\ReceiptScanner\ModelNames` is a class containing constants for each model, provided for convenience.
However, you can also directly
use a string to specify the model if you prefer.

Different models have different speed/accuracy characteristics.

The default model is `ModelNames::GPT6_LUNA`, the cheapest of the three below. The model must support
[structured outputs](https://developers.openai.com/api/docs/guides/structured-outputs).

| `ModelNames` Constant      | Value           |
|----------------------------|-----------------|
| `ModelNames::GPT6_LUNA`    | `gpt-6-luna`    |
| `ModelNames::GPT6_1_TERRA` | `gpt-6.1-terra` |
| `ModelNames::GPT6_2_SOL`   | `gpt-6.2-sol`   |

**`$maxTokens` (int)**

The maximum number of tokens the model may generate, including reasoning tokens.
The default value is `2000`, adjusting this value may be necessary for very long text, but 2000 is "usually" fairly
good.

**`$temperature` (float|null)**

Controls the randomness/creativity of the model's output.

A higher value (e.g., 0.8) makes the output more random, which is usually not what we want in this scenario, I usually
go with 0.1 or 0.2, anything over 0.5 becomes useless.

Defaults to `0.1`, or to the model's own default when reasoning is enabled, because OpenAI rejects a custom temperature
for reasoning models.

**`$reasoningEffort` (string)**

How much the model reasons before answering, for example `none`, `low` or `medium`. Defaults to `none` for
`gpt-6-luna` and `gpt-6.1-terra`, and to the model's own default for other models.

**`$template` (string)**

This parameter specifies the template used for the prompt.

The default template is `'receipt'`. You can create and use
additional templates by adding new blade files in the `resources/views/vendor/receipt-scanner/` directory and specifying
the file name (without extension) as the `$template` value (eg: `"minimal_invoice"`.

**`$asArray` (bool)**

If true, returns the response from the AI model as an array instead of as a DTO, useful if you need to modifythe default
DTO to have more/less fields or want to convert the response into your own DTO, defaults to `false`

**`$schema` (array|null)**

A strict JSON schema the response must follow. The `receipt` template uses a built-in schema that matches the `Receipt`
DTO. For other templates, see [Extracting your own fields](#extracting-your-own-fields).

### Example Usage:

```php
use HelgeSverre\ReceiptScanner\Facades\ReceiptScanner;

$parsedReceipt = ReceiptScanner::scan(
    text: $textInput,
    model: ModelNames::GPT6_LUNA,
    maxTokens: 500,
    temperature: 0.2,
    template: 'minimal_invoice',
    asArray: true,
);
```

## OCR Configuration with AWS Textract

To use AWS Textract for extracting text from large images and multi-page PDFs,
the package needs to upload the file to S3 and pass the s3 object location along to the textract service.

So you need to configure your AWS Credentials in the `config/receipt-scanner.php` file as follows:

```dotenv
TEXTRACT_KEY="your-aws-access-key"
TEXTRACT_SECRET="your-aws-security"
TEXTRACT_REGION="your-textract-region"

# Can be omitted
TEXTRACT_VERSION="2018-06-27"
```

You also need to configure a seperate Textract disk where the files will be stored,
open your  `config/filesystems.php` configuration file and add the following:

```php
'textract' => [
    'driver' => 's3',
    'key' => env('TEXTRACT_KEY'),
    'secret' => env('TEXTRACT_SECRET'),
    'region' => env('TEXTRACT_REGION'),
    'bucket' => env('TEXTRACT_BUCKET'),
],
```

Ensure the `textract_disk` setting in `config/receipt-scanner.php` is the same as your disk name in
the `filesystems.php`
config, you can change it with the .env value `TEXTRACT_DISK`.

```php
return [
    "textract_disk" => env("TEXTRACT_DISK")
];
```

`.env`

```dotenv
TEXTRACT_DISK="uploads"
```

**Note**

Textract is not available in all regions:

> Q: In which AWS regions is Amazon Textract available?
> Amazon Textract is currently available in the US East (Northern Virginia), US East (Ohio), US West (Oregon), US West (
> N. California), AWS GovCloud (US-West), AWS GovCloud (US-East), Canada (Central), EU (Ireland), EU (London), EU (
> Frankfurt), EU (Paris), Asia Pacific (Singapore), Asia Pacific (Sydney), Asia Pacific (Seoul), and Asia Pacific (
> Mumbai)
> Regions.

See: https://aws.amazon.com/textract/faqs/

## Extracting your own fields

To extract other fields than the ones in the `Receipt` DTO, add a template and a schema for it.

**1. Create the prompt** in `resources/views/vendor/receipt-scanner/minimal_invoice.blade.php`. The `{{ $context }}`
variable is replaced by the text you pass to `scan()`:

```blade
Extract the data from this invoice. Use null for anything the text does not state.

{{ $context }}
```

**2. Add the schema** to `config/receipt-scanner.php`, under the name of the template. Every property must be listed in
`required`, and `additionalProperties` must be `false`:

```php
'schemas' => [
    'minimal_invoice' => [
        'type' => 'object',
        'properties' => [
            'date' => ['type' => ['string', 'null'], 'description' => 'Invoice date as YYYY-MM-DD'],
            'total_amount' => ['type' => ['number', 'null']],
            'vendor_name' => ['type' => ['string', 'null'], 'description' => 'Company name'],
        ],
        'required' => ['date', 'total_amount', 'vendor_name'],
        'additionalProperties' => false,
    ],
],
```

**3. Scan with the template.** Use `asArray: true`, since the result does not match the `Receipt` DTO:

```php
use HelgeSverre\ReceiptScanner\Facades\ReceiptScanner;

$invoice = ReceiptScanner::scan(
    text: "Your invoice here",
    template: 'minimal_invoice',
    asArray: true,
);
```

You can also pass the schema directly with the `schema` argument, which takes priority over the config. A template without
a schema uses plain JSON mode. Its prompt must then list the fields and contain the word "JSON", or OpenAI rejects the
request.

### Changing the built-in receipt template

Publish the prompt to change its instructions:

```bash
php artisan vendor:publish --tag="receipt-scanner-prompts"
```

The fields come from the schema, not the prompt. To change them, add a `receipt` entry to `schemas` in the config. Fields
that are not in the `Receipt` DTO are only returned with `asArray: true`.

## License

This package is licensed under the MIT License. For more details, refer to the [License File](LICENSE.md).
