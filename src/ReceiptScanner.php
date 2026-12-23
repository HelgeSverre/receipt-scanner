<?php

namespace HelgeSverre\ReceiptScanner;

use HelgeSverre\ReceiptScanner\Data\Receipt;
use HelgeSverre\ReceiptScanner\Exceptions\InvalidJsonReturnedError;
use Illuminate\Support\Str;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Responses\Chat\CreateResponse;

class ReceiptScanner
{
    /**
     * @param  array|null  $schema  A strict JSON schema for the response, defaults to the one configured for the template
     *
     * @throws InvalidJsonReturnedError
     */
    public function raw(
        array $data = [],
        string $model = ModelNames::DEFAULT,
        int $maxTokens = 2000,
        ?float $temperature = null,
        string $template = 'receipt',
        ?string $reasoningEffort = null,
        ?array $schema = null,
    ): array {
        $schema ??= $this->defaultSchema($template);

        return $this->parseResponse($this->sendRequest(
            prompt: Prompt::load($template, $data),
            params: [
                ...$this->buildParams($model, $maxTokens, $temperature, $reasoningEffort),
                ...($schema ? ['response_format' => $this->schemaFormat($schema)] : []),
            ],
        ));
    }

    /**
     * @param  array|null  $schema  A strict JSON schema for the response, defaults to the one configured for the template
     *
     * @throws InvalidJsonReturnedError
     */
    public function scan(
        TextContent|string $text,
        string $model = ModelNames::DEFAULT,
        int $maxTokens = 2000,
        ?float $temperature = null,
        string $template = 'receipt',
        bool $asArray = false,
        ?string $reasoningEffort = null,
        ?array $schema = null,
    ): Receipt|array {
        $schema ??= $this->defaultSchema($template);

        $data = $this->parseResponse($this->sendRequest(
            prompt: Prompt::load($template, ['context' => $text]),
            params: [
                ...$this->buildParams($model, $maxTokens, $temperature, $reasoningEffort),
                'response_format' => $schema ? $this->schemaFormat($schema) : ['type' => 'json_object'],
            ],
        ));

        return $asArray ? $data : Receipt::fromJson($data);
    }

    protected function defaultSchema(string $template): ?array
    {
        return config('receipt-scanner.schemas', [])[$template]
            ?? ($template === 'receipt' ? ReceiptSchema::make() : null);
    }

    protected function schemaFormat(array $schema): array
    {
        return [
            'type' => 'json_schema',
            'json_schema' => ['name' => 'receipt', 'strict' => true, 'schema' => $schema],
        ];
    }

    protected function buildParams(string $model, int $maxTokens, ?float $temperature, ?string $reasoningEffort): array
    {
        $reasoningEffort ??= ModelNames::defaultReasoningEffort($model);
        $temperature ??= ModelNames::defaultTemperature($model, $reasoningEffort);

        return array_filter([
            'model' => $model,
            'max_completion_tokens' => $maxTokens,
            'temperature' => $temperature,
            'reasoning_effort' => $reasoningEffort,
        ], fn ($value) => $value !== null);
    }

    protected function sendRequest(string $prompt, array $params): CreateResponse
    {
        return OpenAI::chat()->create([
            ...$params,
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ]);
    }

    /**
     * @throws InvalidJsonReturnedError
     */
    protected function parseResponse(CreateResponse $response): array
    {
        // The content is empty when the model refuses to answer
        $text = $response->choices[0]->message->content ?? '';

        $data = json_decode($text, true) ?: json_decode(Str::between($text, '```json', '```'), true);

        if (! is_array($data) || $data === []) {
            throw new InvalidJsonReturnedError("Invalid JSON returned:\n$text");
        }

        return $data;
    }
}
