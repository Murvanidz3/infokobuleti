<?php

use App\Enums\CategoryModule;
use App\Enums\Role;
use App\Filament\Resources\Classifieds\Pages\EditClassified;
use App\Filament\Resources\Classifieds\Pages\ViewClassified;
use App\Models\Category;
use App\Models\Classified;
use App\Services\PriceFormatter;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\App;
use Livewire\Livewire;

/**
 * @return array{0: Category, 1: Classified}
 */
function yearClassified(): array
{
    $category = Category::factory()->module(CategoryModule::Classifieds)->withSchema([
        ['key' => 'year', 'type' => 'number', 'label' => ['ka' => 'გამოშვების წელი', 'en' => 'Year', 'ru' => 'Год выпуска']],
        ['key' => 'build_year', 'type' => 'number', 'label' => ['ka' => 'აშენების წელი', 'en' => 'Build year', 'ru' => 'Год постройки']],
        ['key' => 'mileage', 'type' => 'number', 'label' => ['ka' => 'გარბენი', 'en' => 'Mileage', 'ru' => 'Пробег'], 'unit' => 'km'],
    ])->create();

    $classified = Classified::factory()->published()->create([
        'category_id' => $category->id,
        'price' => 9000,
        'views_count' => 7,
        'title' => ['ka' => 'მანქანა', 'en' => 'Car', 'ru' => 'Машина'],
        'attribute_values' => ['year' => 2016, 'build_year' => 1998, 'mileage' => 120000],
    ]);

    return [$category, $classified];
}

it('does not group a year attribute on the public page', function (string $locale) {
    [, $classified] = yearClassified();

    $response = $this->get(localized_route('classifieds.show', [$classified], $locale));

    $response->assertOk();
    $html = $response->getContent();

    expect($html)->toContain('2016')
        ->and($html)->toContain('1998')
        ->and($html)->toContain(app(PriceFormatter::class)->number(120000, $locale))
        ->and($html)->not->toContain('2 016')
        ->and($html)->not->toContain("2\u{00A0}016")
        ->and($html)->not->toContain("2\u{202F}016")
        ->and($html)->not->toContain('2,016')
        ->and($html)->not->toContain('2.016')
        ->and($html)->not->toContain('1 998')
        ->and($html)->not->toContain("1\u{00A0}998")
        ->and($html)->not->toContain("1\u{202F}998")
        ->and($html)->not->toContain('1,998')
        ->and($html)->not->toContain('1.998');
})->with(['ka', 'en', 'ru']);

it('does not group a year attribute in the admin and keeps the stored number', function (string $locale) {
    App::setLocale($locale);
    [$admin] = staffMember(Role::SuperAdmin);
    $this->actingAs($admin);
    Filament::setServingStatus();

    [, $classified] = yearClassified();

    Livewire::test(ViewClassified::class, ['record' => $classified->getRouteKey()])
        ->assertSuccessful()
        ->assertSee('2016')
        ->assertSee('1998')
        ->assertDontSee('2 016')
        ->assertDontSee('2,016')
        ->assertDontSee('1 998')
        ->assertDontSee('1,998');

    Livewire::test(EditClassified::class, ['record' => $classified->getRouteKey()])
        ->assertSuccessful()
        ->assertDontSee('2 016')
        ->assertDontSee('2,016')
        ->call('save')
        ->assertHasNoFormErrors();

    $values = $classified->fresh()->attribute_values;

    expect($values['year'])->toBe(2016)
        ->and($values['build_year'])->toBe(1998)
        ->and($values['mileage'])->toBe(120000);
})->with(['ka', 'en', 'ru']);
