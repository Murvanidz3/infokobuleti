<?php

namespace App\Listings\Definitions;

use App\Enums\PricePeriod;

final class ClassifiedRentalDefinition extends AbstractClassifiedDefinition
{
    public function key(): string
    {
        return 'classified.rental';
    }

    protected function asksForCondition(): bool
    {
        return false;
    }

    /**
     * @return list<string>
     */
    protected function pricePeriodValues(): array
    {
        return [
            PricePeriod::Hour->value,
            PricePeriod::Day->value,
            PricePeriod::Week->value,
            PricePeriod::Month->value,
        ];
    }
}
