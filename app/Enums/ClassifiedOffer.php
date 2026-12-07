<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasLabel as FilamentLabel;

enum ClassifiedOffer: string implements FilamentLabel
{
    use HasLabel;

    case Goods = 'goods';
    case Service = 'service';
    case Rental = 'rental';
}
