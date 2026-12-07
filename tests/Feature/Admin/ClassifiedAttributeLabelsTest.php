<?php

use App\Enums\CategoryModule;
use App\Filament\Resources\Classifieds\ClassifiedResource;
use App\Models\Category;
use App\Models\Classified;
use App\Services\PriceFormatter;

it('shows classified attribute labels instead of stored keys', function () {
    app()->setLocale('ka');

    $category = Category::factory()->module(CategoryModule::Classifieds)->create([
        'attribute_schema' => [
            ['key' => 'fuel', 'type' => 'select', 'label' => ['ka' => 'საწვავი', 'en' => 'Fuel', 'ru' => 'Топливо'], 'options' => [
                ['value' => 'petrol', 'label' => ['ka' => 'ბენზინი', 'en' => 'Petrol', 'ru' => 'Бензин']],
            ]],
            ['key' => 'transmission', 'type' => 'select', 'label' => ['ka' => 'გადაცემათა კოლოფი', 'en' => 'Transmission', 'ru' => 'Коробка'], 'options' => [
                ['value' => 'automatic', 'label' => ['ka' => 'ავტომატიკა', 'en' => 'Automatic', 'ru' => 'Автомат']],
            ]],
            ['key' => 'mileage', 'type' => 'number', 'label' => ['ka' => 'გარბენი', 'en' => 'Mileage', 'ru' => 'Пробег'], 'unit' => 'km'],
        ],
    ]);
    $classified = Classified::factory()->create([
        'category_id' => $category->id,
        'attribute_values' => ['fuel' => 'petrol', 'transmission' => 'automatic', 'mileage' => 98000],
    ]);

    $labeled = ClassifiedResource::labeledAttributes($classified);

    expect($labeled)->toBe([
        'საწვავი' => 'ბენზინი',
        'გადაცემათა კოლოფი' => 'ავტომატიკა',
        'გარბენი' => app(PriceFormatter::class)->number(98000).' '.__('units.km'),
    ])->not->toHaveKey('fuel');
});
