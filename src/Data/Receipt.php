<?php

namespace HelgeSverre\ReceiptScanner\Data;

use Carbon\Carbon;
use HelgeSverre\ReceiptScanner\NumberParser;
use Illuminate\Support\Arr;
use PrinsFrank\Standards\Currency\CurrencyAlpha3;

/**
 * @property-read LineItem[] $lineItems
 */
class Receipt
{
    public function __construct(
        public ?string $orderRef,
        public ?Carbon $date,
        public ?float $taxAmount,
        public ?float $totalAmount,
        public ?CurrencyAlpha3 $currency,
        public ?Merchant $merchant,
        public ?array $lineItems,
    ) {
    }

    public static function fromJson(array $json): self
    {
        $merchant = JsonRepair::merchant(Arr::get($json, 'merchant'));

        return new self(
            orderRef: JsonRepair::string(Arr::get($json, 'orderRef')),
            date: rescue(fn () => ($date = JsonRepair::string(Arr::get($json, 'date'))) ? Carbon::parse($date) : null, report: false),
            taxAmount: NumberParser::parse(JsonRepair::number(Arr::get($json, 'taxAmount', 0))) ?? 0,
            totalAmount: NumberParser::parse(JsonRepair::number(Arr::get($json, 'totalAmount', 0))) ?? 0,
            currency: CurrencyAlpha3::tryFrom(strtoupper(JsonRepair::string(Arr::get($json, 'currency')) ?? '')),
            merchant: new Merchant(
                name: JsonRepair::string(Arr::get($merchant, 'name')),
                vatId: JsonRepair::string(Arr::get($merchant, 'vatId')),
                address: JsonRepair::string(Arr::get($merchant, 'address')),

                city: JsonRepair::string(Arr::get($merchant, 'city')),
                zip: JsonRepair::string(Arr::get($merchant, 'zip')),
                country: JsonRepair::string(Arr::get($merchant, 'country')),
                website: JsonRepair::string(Arr::get($merchant, 'website')),
                email: JsonRepair::string(Arr::get($merchant, 'email')),
                phone: JsonRepair::string(Arr::get($merchant, 'phone')),
            ),
            lineItems: collect(JsonRepair::lineItems(Arr::get($json, 'lineItems')))
                ->map(fn ($item) => new LineItem(
                    text: JsonRepair::string(Arr::get($item, 'text')),
                    sku: JsonRepair::string(Arr::get($item, 'sku')),
                    qty: NumberParser::parse(JsonRepair::number(Arr::get($item, 'qty'))) ?? 1,
                    price: NumberParser::parse(JsonRepair::number(Arr::get($item, 'price'))) ?? 0,
                ))
                ->toArray(),
        );
    }

    public function toArray(): array
    {
        return [
            'orderRef' => $this->orderRef,
            'date' => $this->date?->toDateTimeString(),
            'taxAmount' => $this->taxAmount,
            'totalAmount' => $this->totalAmount,
            'currency' => $this->currency?->value,
            'merchant' => $this->merchant?->toArray(),
            'lineItems' => array_map(
                fn (LineItem $item) => $item->toArray(),
                $this->lineItems ?? []
            ),
        ];
    }
}
