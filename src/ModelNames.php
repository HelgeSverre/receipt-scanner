<?php

namespace HelgeSverre\ReceiptScanner;

class ModelNames
{
    const DEFAULT = self::GPT6_LUNA;

    // Cheapest, for high-volume extraction
    const GPT6_LUNA = 'gpt-6-luna';

    // More capable, more expensive
    const GPT6_1_TERRA = 'gpt-6.1-terra';
    const GPT6_2_SOL = 'gpt-6.2-sol';

    /** @deprecated Shut down by OpenAI */
    const TURBO = 'gpt-3.5-turbo';

    /** @deprecated Shut down by OpenAI */
    const TURBO_INSTRUCT = 'gpt-3.5-turbo-instruct';

    /** @deprecated Shut down by OpenAI */
    const TURBO_1106 = 'gpt-3.5-turbo-1106';

    /** @deprecated Shut down by OpenAI */
    const TURBO_0125 = 'gpt-3.5-turbo-0125';

    /** @deprecated Shut down by OpenAI */
    const TURBO_16K = 'gpt-3.5-turbo-16k';

    /** @deprecated Shut down by OpenAI */
    const TURBO_0301 = 'gpt-3.5-turbo-0301';

    /** @deprecated Shut down by OpenAI */
    const GPT4_TURBO = 'gpt-4-turbo-preview';

    /** @deprecated Shut down by OpenAI */
    const GPT4_TURBO_0125 = 'gpt-4-0125-preview';

    /** @deprecated Shut down by OpenAI */
    const GPT4_TURBO_1106 = 'gpt-4-1106-preview';

    /** @deprecated Shut down by OpenAI */
    const GPT4 = 'gpt-4';

    /** @deprecated Shut down by OpenAI */
    const GPT4_32K = 'gpt-4-32k';

    /** @deprecated Shut down by OpenAI */
    const GPT4_32K_0613 = 'gpt-4-32k-0613';

    /** @deprecated Shut down by OpenAI */
    const GPT4_1106_PREVIEW = 'gpt-4-1106-preview';

    /** @deprecated Shut down by OpenAI */
    const GPT4_0314 = 'gpt-4-0314';

    /** @deprecated Shut down by OpenAI */
    const GPT4_32K_0314 = 'gpt-4-32k-0314';

    public static function isCompletionModel(string $modelName): bool
    {
        return match ($modelName) {
            self::TURBO_INSTRUCT => true,
            default => false,
        };
    }

    /**
     * Extraction does not need reasoning, so it is turned off for the models that allow it.
     */
    public static function defaultReasoningEffort(string $modelName): ?string
    {
        return match ($modelName) {
            self::GPT6_LUNA, self::GPT6_1_TERRA => 'none',
            default => null,
        };
    }

    /**
     * Reasoning models reject a custom temperature unless reasoning is turned off.
     */
    public static function defaultTemperature(string $modelName, ?string $reasoningEffort): ?float
    {
        $isReasoningModel = preg_match('/^(o\d|gpt-([5-9]|\d{2,}))/', $modelName) === 1;

        return $isReasoningModel && $reasoningEffort !== 'none' ? null : 0.1;
    }
}
