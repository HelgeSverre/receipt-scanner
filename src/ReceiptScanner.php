<?php

namespace HelgeSverre\ReceiptScanner;

use HelgeSverre\ReceiptScanner\Data\Receipt;
use HelgeSverre\ReceiptScanner\Exceptions\InvalidJsonReturnedError;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Responses\Chat\CreateResponse as ChatResponse;
use OpenAI\Responses\Completions\CreateResponse as CompletionResponse;

class ReceiptScanner
{
    public function raw(
        array $data = [],
        string $model = ModelNames::DEFAULT,
        int $maxTokens = 2000,
        ?float $temperature = null,
        string $template = 'receipt',
        ?string $reasoningEffort = null,
    ): array {
        $response = $this->sendRequest(
            prompt: Prompt::load($template, $data),
            params: $this->buildParams($model, $maxTokens, $temperature, $reasoningEffort),
            isCompletion: ModelNames::isCompletionModel($model),
        );

        return $this->parseResponse($response);
    }

    /**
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
    ): Receipt|array {
        $response = $this->sendRequest(
            prompt: Prompt::load($template, ['context' => $text]),
            params: [
                ...$this->buildParams($model, $maxTokens, $temperature, $reasoningEffort),
                'response_format' => ['type' => 'json_object'],
            ],
            isCompletion: ModelNames::isCompletionModel($model),
        );

        $data = $this->parseResponse($response);

        return $asArray ? $data : Receipt::fromJson($data);
    }

    protected function buildParams(string $model, int $maxTokens, ?float $temperature, ?string $reasoningEffort): array
    {
        if (ModelNames::isCompletionModel($model)) {
            return ['model' => $model, 'max_tokens' => $maxTokens, 'temperature' => $temperature ?? 0.1];
        }

        $reasoningEffort ??= ModelNames::defaultReasoningEffort($model);
        $temperature ??= ModelNames::defaultTemperature($model, $reasoningEffort);

        return array_filter([
            'model' => $model,
            'max_completion_tokens' => $maxTokens,
            'temperature' => $temperature,
            'reasoning_effort' => $reasoningEffort,
        ], fn ($value) => $value !== null);
    }

    protected function sendRequest(string $prompt, array $params, bool $isCompletion = false): ChatResponse|CompletionResponse
    {
        return $isCompletion
            ? OpenAI::completions()->create(array_merge(Arr::except($params, ['response_format']), ['prompt' => $prompt]))
            : OpenAI::chat()->create(array_merge($params, ['messages' => [['role' => 'user', 'content' => $prompt]]]));
    }

    /**
     * @throws InvalidJsonReturnedError
     */
    protected function parseResponse(ChatResponse|CompletionResponse $response): array
    {
        $text = $this->extractResponseText($response);

        if ($data = json_decode($text, true)) {
            return $data;
        }

        if ($maybeData = json_decode(Str::between($text, '```json', '```'), true)) {
            return $maybeData;
        }

        throw new InvalidJsonReturnedError("Invalid JSON returned:\n$text");
    }

    protected function extractResponseText(ChatResponse|CompletionResponse $response): string
    {
        return $response instanceof ChatResponse
            ? $response->choices[0]->message->content
            : $response->choices[0]->text;
    }
}
