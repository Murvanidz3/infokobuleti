<?php

namespace App\Filament\Resources\Properties;

use App\Enums\AmenityScope;
use App\Enums\BuildingStatus;
use App\Enums\CommercialSubtype;
use App\Enums\Currency;
use App\Enums\LandPurpose;
use App\Enums\ListedBy;
use App\Enums\PropertyCondition;
use App\Enums\PropertyDeal;
use App\Enums\PropertyType;
use App\Enums\VacationType;
use App\Filament\Resources\ListingResource;
use App\Filament\Support\ListingAdmin;
use App\Filament\Support\Translatable;
use App\Listings\Registry;
use App\Models\Amenity;
use App\Models\Property;
use App\Support\Units;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PropertyResource extends ListingResource
{
    protected static ?string $model = Property::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static ?int $navigationSort = 20;

    protected static function langKey(): string
    {
        return 'properties';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Translatable::tabs([
                'title' => fn (string $name) => TextInput::make($name)->maxLength(160),
                'description' => fn (string $name) => Textarea::make($name)->rows(6),
            ], required: ['title']),
            ListingAdmin::galleryField(),
            Section::make(__('admin.sections.details'))
                ->schema([
                    Select::make('deal')->options(PropertyDeal::class)->required()->live(),
                    Select::make('type')->options(PropertyType::class)->required()->live(),
                    Select::make('commercial_subtype')->options(CommercialSubtype::class)
                        ->visible(fn (callable $get): bool => in_array(self::value($get, 'type'), [PropertyType::Commercial->value, PropertyType::HotelBusiness->value], true)),
                    Select::make('vacation_type')->options(VacationType::class)->live()
                        ->visible(fn (callable $get): bool => self::showsVacationType($get)),
                    Select::make('purpose')->options(LandPurpose::class)
                        ->visible(fn (callable $get): bool => self::value($get, 'type') === PropertyType::Land->value),
                    TextInput::make('guests')->numeric()->minValue(1)->maxValue(100)
                        ->visible(fn (callable $get): bool => self::isVacationForm($get)),
                    TextInput::make('stars')->numeric()->minValue(1)->maxValue(5)
                        ->visible(fn (callable $get): bool => self::isVacationForm($get)),
                    TextInput::make('rooms_count')->numeric()->minValue(1)
                        ->visible(fn (callable $get): bool => self::isVacationForm($get)),
                    TextInput::make('check_in')->placeholder('14:00')
                        ->visible(fn (callable $get): bool => self::isVacationForm($get)),
                    TextInput::make('check_out')->placeholder('12:00')
                        ->visible(fn (callable $get): bool => self::isVacationForm($get)),
                    TextInput::make('website')->url()->maxLength(255)
                        ->visible(fn (callable $get): bool => self::isVacationForm($get)),
                    TextInput::make('price')->numeric()->minValue(0)->required(),
                    Select::make('currency')->options(Currency::class)->default(Currency::GEL->value)->required(),
                    TextInput::make('area_m2')->numeric()->minValue(0)->suffix(__('units.sqm')),
                    TextInput::make('land_area_m2')->numeric()->minValue(0)->suffix(__('units.sqm')),
                    TextInput::make('rooms')->numeric()->minValue(0)->visible(fn (callable $get): bool => $get('type') !== PropertyType::Land->value),
                    TextInput::make('bedrooms')->numeric()->minValue(0)->visible(fn (callable $get): bool => $get('type') !== PropertyType::Land->value),
                    TextInput::make('bathrooms')->numeric()->minValue(0)->visible(fn (callable $get): bool => $get('type') !== PropertyType::Land->value),
                    TextInput::make('floor')->numeric()->visible(fn (callable $get): bool => $get('type') !== PropertyType::Land->value),
                    TextInput::make('total_floors')->numeric()->minValue(0)->visible(fn (callable $get): bool => $get('type') !== PropertyType::Land->value),
                    TextInput::make('distance_to_sea_m')->numeric()->minValue(0)->suffix(__('units.m'))->live(onBlur: true)
                        ->helperText(fn (mixed $state): ?string => filled($state) ? Units::distance((int) $state) : null),
                    Select::make('condition')->options(PropertyCondition::class),
                    Select::make('building_status')->options(BuildingStatus::class),
                    Select::make('listed_by')->options(ListedBy::class)->default(ListedBy::Owner->value)->required(),
                    TextInput::make('cadastral_code')->maxLength(32),
                ])
                ->columns(4),
            Section::make(__('admin.sections.contacts'))
                ->schema([
                    TextInput::make('contact_name')->maxLength(120),
                    TextInput::make('contact_phone')->tel(),
                ])
                ->columns(2),
            Section::make(__('admin.fields.features'))
                ->schema([
                    CheckboxList::make('features')
                        ->hiddenLabel()
                        ->relationship('features', 'slug', fn (Builder $query) => $query->where('scope', AmenityScope::Property)->orderBy('sort'))
                        ->getOptionLabelFromRecordUsing(fn (Amenity $amenity): string => Translatable::of($amenity, 'name'))
                        ->columns(4),
                ])
                ->collapsible(),
            ListingAdmin::ownerSection(),
            ListingAdmin::locationSection(),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return ListingAdmin::table($table, [
            TextColumn::make('deal')->badge()->color('gray'),
            TextColumn::make('type')->badge()->color('gray')->toggleable(),
            TextColumn::make('price')->formatStateUsing(fn ($state, Property $record): string => number_format((float) $state, 0, '.', ' ').' '.$record->currency->value)->sortable(),
            TextColumn::make('area_m2')->formatStateUsing(fn ($state): string => $state === null || $state === '' ? '—' : Units::area((float) $state))->sortable()->toggleable(),
            TextColumn::make('distance_to_sea_m')->formatStateUsing(fn ($state): string => filled($state) ? (string) Units::distance((int) $state) : '—')->toggleable(),
            TextColumn::make('rooms')->sortable()->toggleable(),
        ], [
            SelectFilter::make('deal')->options(PropertyDeal::class),
            SelectFilter::make('type')->options(PropertyType::class),
        ]);
    }

    protected static function detailEntries(): array
    {
        return [
            Section::make()
                ->schema([
                    TextEntry::make('title')->getStateUsing(fn (Property $record): string => Translatable::of($record, 'title'))->columnSpanFull(),
                    TextEntry::make('deal')->badge(),
                    TextEntry::make('type')->badge(),
                    TextEntry::make('price')->formatStateUsing(fn ($state, Property $record): string => number_format((float) $state, 0, '.', ' ').' '.$record->currency->value),
                    TextEntry::make('price_per_m2')->placeholder('—'),
                    TextEntry::make('area_m2')->formatStateUsing(fn ($state): string => filled($state) ? (string) Units::area((float) $state) : '—'),
                    TextEntry::make('distance_to_sea_m')->formatStateUsing(fn ($state): string => filled($state) ? (string) Units::distance((int) $state) : '—'),
                    TextEntry::make('rooms')->placeholder('—'),
                    TextEntry::make('user.name')->label(__('admin.fields.owner')),
                    TextEntry::make('contact_phone')->placeholder('—'),
                    TextEntry::make('description')->getStateUsing(fn (Property $record): string => Translatable::of($record, 'description'))->columnSpanFull()->prose(),
                ])
                ->columns(4),
        ];
    }

    /**
     * Selects store backed enums once the record is loaded. The registry compares string values.
     *
     * @param  callable(string): mixed  $get
     */
    private static function value(callable $get, string $key): string
    {
        $value = $get($key);

        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param  callable(string): mixed  $get
     */
    private static function isVacationForm(callable $get): bool
    {
        return app(Registry::class)->isVacation([
            'property_type' => self::value($get, 'type'),
            'deal' => self::value($get, 'deal'),
            'vacation_type' => self::value($get, 'vacation_type'),
        ]);
    }

    /**
     * Vacation type stays available on daily-rent and hotel listings so staff can mark them
     * as a stay; the other vacation fields appear once the registry agrees.
     *
     * @param  callable(string): mixed  $get
     */
    private static function showsVacationType(callable $get): bool
    {
        return self::isVacationForm($get)
            || self::value($get, 'deal') === PropertyDeal::DailyRent->value
            || self::value($get, 'type') === PropertyType::Hotel->value;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProperties::route('/'),
            'create' => Pages\CreateProperty::route('/create'),
            'view' => Pages\ViewProperty::route('/{record}'),
            'edit' => Pages\EditProperty::route('/{record}/edit'),
        ];
    }
}
