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
