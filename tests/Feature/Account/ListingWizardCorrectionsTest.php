<?php

use App\Enums\AmenityScope;
use App\Enums\ApplyMethod;
use App\Enums\CategoryModule;
use App\Enums\ClassifiedOffer;
use App\Enums\ItemCondition;
use App\Enums\PricePeriod;
use App\Enums\PropertyDeal;
use App\Enums\PropertyType;
use App\Enums\VacancyBenefit;
use App\Livewire\ListingWizard;
use App\Models\Amenity;
use App\Models\Category;
use App\Models\Classified;
use App\Models\ListingDraft;
use App\Models\Location;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\DateFormatter;
use App\Services\PriceFormatter;
use App\Support\AttributeValue;
use App\Support\Listings\CardPresenter;
use App\Support\Listings\ListingForm;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    Storage::fake('public');
    $this->user = User::factory()->create(['phone' => '+995599123456', 'phone_verified_at' => now(), 'email' => 'owner@example.com']);
    $parent = Location::factory()->create(['parent_id' => null]);
    $this->location = Location::factory()->create(['parent_id' => $parent->id]);
});

/**
 * @return array<string, mixed>
 */
function carAttributes(): array
{
    return [
        'make' => 'toyota',
        'model' => 'Camry',
        'year' => '2018',
        'mileage' => '45000',
        'fuel' => 'petrol',
        'transmission' => 'automatic',
        'steering' => 'left',
        'customs_cleared' => true,
    ];
}

function carCategory(): Category
{
    $root = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => null,
        'slug' => 'transport',
    ]);

    return Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => $root->id,
        'slug' => 'cars',
        'attribute_schema' => [
            ['key' => 'make', 'type' => 'select', 'label' => ['ka' => 'მარკა'], 'options' => [['value' => 'toyota', 'label' => ['ka' => 'Toyota']]]],
            ['key' => 'model', 'type' => 'text', 'label' => ['ka' => 'მოდელი']],
            ['key' => 'year', 'type' => 'number', 'label' => ['ka' => 'წელი']],
            ['key' => 'mileage', 'type' => 'number', 'label' => ['ka' => 'გარბენი']],
            ['key' => 'fuel', 'type' => 'select', 'label' => ['ka' => 'საწვავი'], 'options' => [['value' => 'petrol', 'label' => ['ka' => 'ბენზინი']]]],
            ['key' => 'transmission', 'type' => 'select', 'label' => ['ka' => 'გადაცემათა კოლოფი'], 'options' => [['value' => 'automatic', 'label' => ['ka' => 'ავტომატიკა']]]],
            ['key' => 'steering', 'type' => 'select', 'label' => ['ka' => 'საჭე'], 'options' => [['value' => 'left', 'label' => ['ka' => 'მარცხენა']]]],
            ['key' => 'customs_cleared', 'type' => 'boolean', 'label' => ['ka' => 'განბაჟებული']],
        ],
    ]);
}

it('keeps every car attribute when they are set together and one after another', function () {
    $cars = carCategory();
    $values = carAttributes();

    $together = Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseType', 'classified')
        ->set('form.parent_category_id', (string) $cars->parent_id)
        ->set('form.category_id', (string) $cars->id)
        ->set('form.attribute_values', $values)
        ->set('form.condition', ItemCondition::Used->value)
        ->set('form.parent_category_id', (string) $cars->parent_id);

    expect($together->get('form.attribute_values'))->toMatchArray($values)
        ->and($together->get('form.condition'))->toBe(ItemCondition::Used->value);

    $draft = ListingDraft::query()->where('user_id', $this->user->id)->sole();
    expect($draft->data['attribute_values'])->toMatchArray($values);

    $sequential = Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseType', 'classified')
        ->set('form.parent_category_id', (string) $cars->parent_id)
        ->set('form.category_id', (string) $cars->id);

    foreach ($values as $key => $value) {
        $sequential->set('form.attribute_values.'.$key, $value);
    }

    $sequential->set('form.condition', ItemCondition::New->value)
        ->assertSet('form.attribute_values.fuel', 'petrol')
        ->assertSet('form.attribute_values.transmission', 'automatic')
        ->assertSet('form.attribute_values.steering', 'left')
        ->assertSet('form.attribute_values.model', 'Camry')
        ->assertSet('form.attribute_values.customs_cleared', true)
        ->call('next')
        ->assertSee('wire:model="form.attribute_values.fuel"', false)
        ->assertDontSee('wire:model.live="form.attribute_values', false)
        ->set('form.title.ka', 'ტოიოტა ქემრი')
        ->set('form.title.en', 'Toyota Camry')
        ->set('form.description.ka', 'მეორადი ავტომობილი სრული ისტორიით და სერვისის წიგნაკით.')
        ->set('form.description.en', 'Used car with a full service history and book.')
        ->call('next')
        ->set('form.location_id', (string) $this->location->id)
        ->call('next')
        ->set('upload', UploadedFile::fake()->image('car.jpg', 1200, 900))
        ->call('next')
        ->call('next')
        ->assertSee('Toyota Camry')
        ->assertSee('Used car with a full service history and book.')
        ->assertSee(__('site.filters.yes'))
        ->assertSee('<img', false)
        ->call('submit')
        ->assertHasNoErrors();

    $classified = Classified::query()->sole();

    expect($classified->attribute_values)->toMatchArray($values)
        ->and($classified->condition)->toBe(ItemCondition::New);
});

it('drops classified attributes only when the category actually changes', function () {
    $cars = carCategory();
    $other = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => $cars->parent_id,
        'slug' => 'parts',
    ]);

    Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseType', 'classified')
        ->set('form.parent_category_id', (string) $cars->parent_id)
        ->set('form.category_id', (string) $cars->id)
        ->set('form.attribute_values', carAttributes())
        ->set('form.category_id', (string) $other->id)
        ->assertSet('form.attribute_values', []);
});

it('hides condition for service and rental categories and stores a price period', function (ClassifiedOffer $offer, string $period, bool $allowsFixed) {
    $root = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => null,
        'slug' => $offer->value.'-root',
        'name' => ['ka' => 'ფესვი', 'en' => 'Root', 'ru' => 'Корень'],
        'classified_offer' => $offer->value,
    ]);
    $child = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => $root->id,
        'slug' => $offer->value.'-child',
    ]);

    $wizard = Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseType', 'classified')
        ->set('form.parent_category_id', (string) $root->id)
        ->set('form.category_id', (string) $child->id)
        ->call('next')
        ->assertDontSee(__('account.wizard.fields.condition'));

    $periods = $wizard->viewData('options')['pricePeriods'];
    expect(array_key_exists(PricePeriod::Fixed->value, $periods))->toBe($allowsFixed)
        ->and($periods)->toHaveKey(PricePeriod::Day->value);

    $wizard->set('form.title.ka', 'განცხადება მომსახურებაზე')
        ->set('form.description.ka', 'დეტალური აღწერა, რომელიც აკმაყოფილებს მინიმალურ სიგრძეს.')
        ->set('form.condition', ItemCondition::Used->value)
        ->call('next')
        ->set('form.location_id', (string) $this->location->id)
        ->call('next')
        ->call('next')
        ->set('form.price', '60')
        ->call('next')
        ->assertHasErrors('form.price_period')
        ->assertSee(__('validation.required', ['attribute' => __('account.wizard.fields.price_period')]), false)
        ->set('form.price_period', $period)
        ->call('next')
        ->assertHasNoErrors()
        ->assertSee('60')
        ->assertSee(__('listing.per_'.$period))
        ->assertDontSee(__('account.wizard.fields.price_period'))
        ->call('submit')
        ->assertHasNoErrors();

    $classified = Classified::query()->sole();

    expect($classified->condition)->toBeNull()
        ->and($classified->price_period)->toBe(PricePeriod::from($period));
})->with([
    'service' => [ClassifiedOffer::Service, PricePeriod::Fixed->value, true],
    'rental' => [ClassifiedOffer::Rental, PricePeriod::Day->value, false],
]);

it('shows a vacancy offer, contact, apply address and a formatted deadline on review', function () {
    $category = Category::factory()->module(CategoryModule::Vacancies)->create();
    $deadline = '2027-01-31';
    $formatted = app(DateFormatter::class)->date(Carbon::parse($deadline));

    Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseType', 'vacancy')
        ->set('form.category_id', (string) $category->id)
        ->set('form.kind', 'offer')
        ->set('form.employment_type', 'full_time')
        ->call('next')
        ->set('form.title.ka', 'მიმტანი სეზონზე')
        ->set('form.title.ru', 'Официант на сезон')
        ->set('form.description.ka', 'ვეძებთ მიმტანს სასტუმროს რესტორანში, გამოცდილება სასურველია.')
        ->set('form.description.ru', 'Ищем официанта в ресторан гостиницы, опыт желателен.')
        ->set('form.benefits', [VacancyBenefit::Meals->value])
        ->set('form.deadline', $deadline)
        ->call('next')
        ->set('form.location_id', (string) $this->location->id)
        ->call('next')
        ->set('upload', UploadedFile::fake()->image('team.jpg', 800, 600))
        ->call('next')
        ->set('form.contact_name', 'ნინო ბერიძე')
        ->set('form.apply_method', ApplyMethod::Email->value)
        ->set('form.apply_email', 'jobs@example.com')
        ->call('next')
        ->assertSee('Официант на сезон')
        ->assertSee('Ищем официанта в ресторан гостиницы, опыт желателен.')
        ->assertSee(__('site.jobs.benefits'))
        ->assertSee(VacancyBenefit::Meals->getLabel())
        ->assertSee('jobs@example.com')
        ->assertSee('ნინო ბერიძე')
        ->assertSee($formatted)
        ->assertDontSee($deadline)
        ->assertSee('<img', false)
        ->call('submit')
        ->assertHasNoErrors();

    expect(Vacancy::query()->sole()->contact_name)->toBe('ნინო ბერიძე');
});

it('labels a vacation draft as vacation', function () {
    ListingDraft::factory()->create([
        'user_id' => $this->user->id,
        'listing_type' => 'property',
        'listing_id' => null,
        'data' => ['title' => ['ka' => 'საზაფხულო სახლი'], 'rubric' => 'vacation'],
    ]);

    Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->assertSee(__('nav.hotels'))
        ->assertSee('საზაფხულო სახლი');
});

it('asks for a vacation price per night', function () {
    Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseVacation')
        ->set('form.vacation_type', 'apartment')
        ->call('next')
        ->set('form.title.ka', 'ბინა ზღვის პირას')
        ->set('form.description.ka', 'ნათელი ბინა, რომელიც ზღვიდან რამდენიმე წუთშია.')
        ->set('form.guests', '4')
        ->call('next')
        ->set('form.location_id', (string) $this->location->id)
        ->call('setPin', 41.82, 41.78)
        ->call('next')
        ->set('upload', UploadedFile::fake()->image('stay.jpg', 1200, 900))
        ->call('next')
        ->assertSee(__('account.wizard.fields.price_per_night'))
        ->assertDontSee('(/', false)
        ->assertDontSee(__('listing.per_day'));
});

it('lists each amenity once when hotel and property share a slug', function () {
    Amenity::factory()->scope(AmenityScope::Property)->create(['slug' => 'elevator', 'name' => ['ka' => 'ლიფტი', 'en' => 'Lift', 'ru' => 'Лифт'], 'sort' => 1]);
    Amenity::factory()->scope(AmenityScope::Hotel)->create(['slug' => 'elevator', 'name' => ['ka' => 'ლიფტი', 'en' => 'Lift', 'ru' => 'Лифт'], 'sort' => 2]);
    Amenity::factory()->scope(AmenityScope::Property)->create(['slug' => 'yard', 'name' => ['ka' => 'ეზო', 'en' => 'Yard', 'ru' => 'Двор'], 'sort' => 3]);

    $wizard = Livewire::actingAs($this->user)->test(ListingWizard::class)->call('chooseVacation');
    $names = array_values($wizard->viewData('options')['features']);

    expect(array_count_values($names)['ლიფტი'])->toBe(1)
        ->and($names)->toContain('ეზო');
});

it('uses the genitive of a Georgian attribute in format messages', function () {
    app()->setLocale('ka');

    $regex = Validator::make(
        ['cadastral_code' => 'ABC'],
        ['cadastral_code' => ['regex:/^[\d.\/-]+$/']],
        [],
        ['cadastral_code' => 'საკადასტრო კოდი'],
    );

    $dimensions = Validator::make(
        ['photo' => UploadedFile::fake()->image('tiny.jpg', 10, 10)],
        ['photo' => ['dimensions:min_width=100']],
        [],
        ['photo' => 'სურათი'],
    );

    expect($regex->errors()->first('cadastral_code'))->toBe('საკადასტრო კოდის ფორმატი არასწორია.')
        ->and($dimensions->errors()->first('photo'))->toBe('სურათის ზომები არასწორია.');
});

it('still requires a price period when a new listing injects another listing id', function () {
    $root = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => null,
        'slug' => 'spoof-services',
        'name' => ['ka' => 'მომსახურება', 'en' => 'Services', 'ru' => 'Услуги'],
        'classified_offer' => ClassifiedOffer::Service,
    ]);
    $child = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => $root->id,
        'slug' => 'spoof-cleaning',
    ]);
    $legacy = Classified::factory()->published()->for($this->user)->create([
        'category_id' => $child->id,
        'location_id' => $this->location->id,
        'price' => 40,
        'price_period' => null,
    ]);
    $spoofed = [
        'category_id' => (string) $child->id,
        'price' => '60',
        'price_period' => '',
        '_listing_id' => $legacy->id,
    ];
    $clean = ListingForm::withEditingContext($spoofed, null);

    expect($clean)->not->toHaveKey('_listing_id');

    $validator = Validator::make(['form' => $clean], ListingForm::rules('classified', 'price', $clean));

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('form.price_period'))->toBeTrue();

    Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseType', 'classified')
        ->set('form.parent_category_id', (string) $root->id)
        ->set('form.category_id', (string) $child->id)
        ->set('form._listing_id', $legacy->id)
        ->call('next')
        ->set('form.title.ka', 'განცხადება მომსახურებაზე')
        ->set('form.description.ka', 'დეტალური აღწერა, რომელიც აკმაყოფილებს მინიმალურ სიგრძეს.')
        ->call('next')
        ->set('form.location_id', (string) $this->location->id)
        ->call('next')
        ->call('next')
        ->set('form.price', '60')
        ->set('form._listing_id', $legacy->id)
        ->call('next')
        ->assertHasErrors('form.price_period');

    expect(ListingDraft::query()->where('user_id', $this->user->id)->whereNull('listing_id')->sole()->data)
        ->not->toHaveKey('_listing_id');
});

it('saves a priced service or rental that has no price period yet', function (ClassifiedOffer $offer) {
    $root = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => null,
        'slug' => $offer->value.'-legacy',
        'name' => ['ka' => 'ფესვი', 'en' => 'Root', 'ru' => 'Корень'],
        'classified_offer' => $offer->value,
    ]);
    $child = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => $root->id,
        'slug' => $offer->value.'-legacy-child',
    ]);
    $classified = Classified::factory()->published()->for($this->user)->create([
        'category_id' => $child->id,
        'location_id' => $this->location->id,
        'price' => 60,
        'price_period' => null,
        'condition' => ItemCondition::Used,
    ]);

    Livewire::actingAs($this->user)->test(ListingWizard::class, ['editType' => 'classified', 'editId' => $classified->id])
        ->assertSet('form.price_period', '')
        ->set('step', 5)
        ->call('next')
        ->assertHasNoErrors()
        ->call('submit')
        ->assertHasNoErrors();

    $saved = $classified->fresh();

    expect($saved->price_period)->toBeNull()
        ->and((float) $saved->price)->toBe(60.0)
        ->and(app(CardPresenter::class)->classifiedPrice($saved))->not->toContain('/');
})->with([
    'service' => ClassifiedOffer::Service,
    'rental' => ClassifiedOffer::Rental,
]);

it('opens a classified draft saved before price periods existed', function () {
    $category = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => null,
        'slug' => 'draft-services',
        'classified_offer' => ClassifiedOffer::Service,
    ]);
    $classified = Classified::factory()->published()->for($this->user)->create([
        'category_id' => $category->id,
        'location_id' => $this->location->id,
        'price' => 45,
        'price_period' => null,
    ]);
    $data = ListingForm::fromListing($classified);
    unset($data['price_period']);

    $draft = ListingDraft::factory()->create([
        'user_id' => $this->user->id,
        'listing_type' => 'classified',
        'listing_id' => null,
        'step' => 5,
        'data' => [...$data, '_reached' => 5],
    ]);

    Livewire::actingAs($this->user)->test(ListingWizard::class, ['draftId' => $draft->id])
        ->assertHasNoErrors()
        ->assertSet('step', 5)
        ->assertSet('form.price', '45')
        ->assertSet('form.price_period', '')
        ->assertSee(__('account.wizard.fields.price_period'));
});

it('saves an edit draft that has no price period key', function () {
    $category = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => null,
        'slug' => 'draft-rentals',
        'classified_offer' => ClassifiedOffer::Rental,
    ]);
    $classified = Classified::factory()->published()->for($this->user)->create([
        'category_id' => $category->id,
        'location_id' => $this->location->id,
        'price' => 80,
        'price_period' => null,
    ]);
    $data = ListingForm::fromListing($classified);
    unset($data['price_period']);

    ListingDraft::factory()->create([
        'user_id' => $this->user->id,
        'listing_type' => 'classified',
        'listing_id' => $classified->id,
        'step' => 6,
        'data' => [...$data, '_reached' => 6],
    ]);

    Livewire::actingAs($this->user)->test(ListingWizard::class, ['editType' => 'classified', 'editId' => $classified->id])
        ->assertSet('form.price_period', '')
        ->assertHasNoErrors()
        ->call('submit')
        ->assertHasNoErrors();

    expect($classified->fresh()->price_period)->toBeNull()
        ->and((float) $classified->fresh()->price)->toBe(80.0);
});

it('saves a vacation draft title and description without pressing next', function () {
    $wizard = Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseVacation')
        ->set('form.vacation_type', 'apartment')
        ->call('next')
        ->assertSee('wire:model.live.debounce.500ms="form.title.ka"', false)
        ->assertSee('wire:model.live.debounce.500ms="form.description.ka"', false)
        ->assertSee('wire:model.live.debounce.500ms="form.title.en"', false)
        ->set('form.title.ka', 'ზღვის ბინა')
        ->set('form.description.ka', 'ნათელი ბინა ზღვის პირას.');

    $wizard->set('form.title.ka', 'ზღვის ბინა');

    $drafts = ListingDraft::query()->where('user_id', $this->user->id)->whereNull('listing_id')->get();

    expect($drafts)->toHaveCount(1)
        ->and($drafts->sole()->data['title']['ka'])->toBe('ზღვის ბინა')
        ->and($drafts->sole()->data['description']['ka'])->toBe('ნათელი ბინა ზღვის პირას.');

    Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->assertSee('ზღვის ბინა')
        ->assertDontSee(__('account.listings.untitled'));
});

it('saves a classified draft title without pressing next', function () {
    $cars = carCategory();

    Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseType', 'classified')
        ->set('form.parent_category_id', (string) $cars->parent_id)
        ->set('form.category_id', (string) $cars->id)
        ->call('next')
        ->set('form.title.ka', 'ტოიოტა')
        ->set('form.description.ka', 'მეორადი ავტომობილი სრული ისტორიით.');

    $drafts = ListingDraft::query()->where('user_id', $this->user->id)->whereNull('listing_id')->get();

    expect($drafts)->toHaveCount(1)
        ->and($drafts->sole()->data['title']['ka'])->toBe('ტოიოტა')
        ->and($drafts->sole()->listing_type)->toBe('classified');
});

it('labels a monthly rent price without parentheses', function () {
    Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseType', 'property')
        ->set('form.deal', PropertyDeal::Rent->value)
        ->set('form.property_type', PropertyType::Apartment->value)
        ->call('next')
        ->set('form.title.ka', 'ბინა ქირით')
        ->set('form.description.ka', 'დეტალური აღწერა, რომელიც აკმაყოფილებს მინიმალურ სიგრძეს.')
        ->set('form.area_m2', '50')
        ->call('next')
        ->set('form.location_id', (string) $this->location->id)
        ->call('setPin', 41.82, 41.78)
        ->call('next')
        ->set('upload', UploadedFile::fake()->image('flat.jpg', 1200, 900))
        ->call('next')
        ->assertSee(__('account.wizard.fields.price_per_month'))
        ->assertDontSee('(/', false);
});

it('formats mileage on the review step', function () {
    $cars = Category::factory()->create([
        'module' => CategoryModule::Classifieds,
        'parent_id' => Category::factory()->create(['module' => CategoryModule::Classifieds, 'parent_id' => null])->id,
        'attribute_schema' => [
            ['key' => 'mileage', 'type' => 'number', 'label' => ['ka' => 'გარბენი', 'en' => 'Mileage', 'ru' => 'Пробег'], 'unit' => 'km'],
        ],
    ]);

    Livewire::actingAs($this->user)->test(ListingWizard::class)
        ->call('chooseType', 'classified')
        ->set('form.parent_category_id', (string) $cars->parent_id)
        ->set('form.category_id', (string) $cars->id)
        ->set('form.attribute_values.mileage', '98000')
        ->set('form.condition', ItemCondition::Used->value)
        ->call('next')
        ->assertSee('wire:model.live.debounce.500ms="form.title.ka"', false)
        ->set('form.title.ka', 'ჰონდა')
        ->set('form.description.ka', 'დეტალური აღწერა, რომელიც აკმაყოფილებს მინიმალურ სიგრძეს.')
        ->call('next')
        ->set('form.location_id', (string) $this->location->id)
        ->call('next')
        ->set('upload', UploadedFile::fake()->image('car.jpg', 1200, 900))
        ->call('next')
        ->call('next')
        ->assertSee(AttributeValue::text(98000, 'km'), false)
        ->assertDontSee('98000 km', false)
        ->assertSee(app(PriceFormatter::class)->number(98000).' '.__('units.km'), false);
});
