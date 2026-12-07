<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasLabel as FilamentLabel;

enum VacancyKind: string implements FilamentLabel
{
    use HasLabel;

    case Offer = 'offer';
    case Seeking = 'seeking';
}
