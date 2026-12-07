<?php

namespace App\Listings\Definitions;

use App\Enums\PricePeriod;

final class ClassifiedServiceDefinition extends AbstractClassifiedDefinition
{
    public function key(): string
    {
        return 'classified.service';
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
        return PricePeriod::values();
    }
}
