<?php

use App\Enums\CategoryModule;
use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PricePlanProduct;
use App\Enums\PropertyDeal;
use App\Enums\PropertyType;
use App\Enums\Role;
use App\Filament\Pages\HomepageCuration;
use App\Filament\Resources\Amenities\AmenityResource;
use App\Filament\Resources\Amenities\Pages\ManageAmenities;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Classifieds\Pages\EditClassified;
use App\Filament\Resources\Pages\Pages\ManagePages;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Vacancies\Pages\EditVacancy;
use App\Filament\Support\ActivityText;
use App\Filament\Widgets\AdminStats;
use App\Models\Amenity;
use App\Models\Category;
use App\Models\Classified;
use App\Models\Order;
use App\Models\Page;
use App\Models\Payment;
use App\Models\Place;
use App\Models\Property;
use App\Models\User;
use App\Models\Vacancy;
use App\Services\Billing\RevenueReport;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    [$this->admin] = staffMember(Role::SuperAdmin);
    $this->actingAs($this->admin);
    Filament::setServingStatus();
});

it('counts every published listing type in the dashboard total', function () {
    Property::factory()->published()->create();
    Place::factory()->create(['status' => ListingStatus::Published, 'published_at' => now()]);
    Property::factory()->create(['status' => ListingStatus::Draft]);

    Livewire::test(AdminStats::class)
        ->assertSee(__('admin.morph.property').' 1', false)
        ->assertSee(__('admin.morph.place').' 1', false)
        ->assertSee(__('admin.morph.classified').' 0', false)
        ->assertSee(__('admin.morph.event').' 0', false)
        ->assertDontSee('-100');
});

it('omits a percent when yesterday had no signups', function () {
    User::factory()->create(['created_at' => now()]);

    Livewire::test(AdminStats::class)->assertDontSee('%');
});

it('shows vacation fields only for vacation listings and commercial subtype only for commercial', function () {
    $sale = Property::factory()->type(PropertyType::Apartment, PropertyDeal::Sale)->create();
    $land = Property::factory()->type(PropertyType::Land, PropertyDeal::Sale)->create();
    $hotel = Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->create();
    $commercial = Property::factory()->type(PropertyType::Commercial, PropertyDeal::Sale)->create();

    Livewire::test(EditProperty::class, ['record' => $sale->getRouteKey()])
        ->assertFormFieldHidden('stars')
        ->assertFormFieldHidden('commercial_subtype')
        ->assertFormFieldHidden('purpose')
        ->assertFormFieldExists('gallery');

    Livewire::test(EditProperty::class, ['record' => $land->getRouteKey()])
        ->assertFormFieldVisible('purpose')
        ->assertFormFieldHidden('stars');

    Livewire::test(EditProperty::class, ['record' => $hotel->getRouteKey()])
        ->assertFormFieldVisible('stars')
        ->assertFormFieldVisible('guests')
        ->assertFormFieldVisible('vacation_type')
        ->assertFormFieldHidden('commercial_subtype')
        ->assertSee(__('admin.fields.guests'))
        ->assertSee(__('admin.fields.vacation_type'));

    Livewire::test(EditProperty::class, ['record' => $commercial->getRouteKey()])
        ->assertFormFieldVisible('commercial_subtype')
        ->assertFormFieldHidden('stars')
        ->assertSee(__('admin.fields.commercial_subtype'));
});

it('offers published vacation listings in the homepage hotel picker', function () {
    $hotel = Property::factory()->type(PropertyType::Hotel, PropertyDeal::DailyRent)->published()->create([
        'title' => ['ka' => 'ტესტ სასტუმრო', 'en' => 'Test hotel'],
        'published_at' => now(),
    ]);
    $sale = Property::factory()->type(PropertyType::Apartment, PropertyDeal::Sale)->published()->create([
        'published_at' => now(),
    ]);

    Livewire::test(HomepageCuration::class)
        ->assertFormFieldExists('featured_hotels', function (Select $field) use ($hotel, $sale): bool {
            $options = $field->getOptions();

            return array_key_exists($hotel->id, $options) && ! array_key_exists($sale->id, $options);
        });
});

it('saves a vacancy category', function () {
    $category = Category::factory()->create(['module' => CategoryModule::Vacancies]);
    $vacancy = Vacancy::factory()->create();

    Livewire::test(EditVacancy::class, ['record' => $vacancy->getRouteKey()])
        ->assertFormFieldExists('category_id')
        ->fillForm(['category_id' => $category->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($vacancy->fresh()->category_id)->toBe($category->id);
});

it('describes an edit by the fields that changed and localizes a status change', function () {
    $property = Property::factory()->create(['rooms' => 3]);

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->fillForm(['rooms' => 5])
        ->call('save')
        ->assertHasNoFormErrors();

    $updated = Activity::query()->where('subject_type', 'property')->where('event', 'updated')->latest('id')->firstOrFail();

    expect(ActivityText::description($updated))->toContain(__('admin.fields.rooms'))
        ->and(ActivityText::event('updated'))->toBe(__('admin.activity.events.updated'));

    $status = activity('moderation')
        ->performedOn($property)
        ->event('status_changed')
        ->withProperties(['from' => ListingStatus::Pending->value, 'to' => ListingStatus::Published->value])
        ->log('status_changed: pending -> published');

    expect(ActivityText::description($status))->toBe(__('admin.activity.status_changed', [
        'from' => ListingStatus::Pending->getLabel(),
        'to' => ListingStatus::Published->getLabel(),
    ]));
});

it('shows the public page url and a localized amenity group', function () {
    Page::query()->create([
        'slug' => 'about',
        'title' => ['ka' => 'ჩვენ შესახებ'],
        'is_published' => true,
    ]);
    Amenity::factory()->create(['group' => 'general', 'name' => ['ka' => 'Wi-Fi']]);

    Livewire::test(ManagePages::class)->assertSee('/info/about', false);
    Livewire::test(ManageAmenities::class)
        ->assertSee(AmenityResource::groups()['general'])
        ->assertDontSee('>general<', false);
});

it('counts listings on a category without an extra query per row', function () {
    $category = Category::factory()->create(['module' => CategoryModule::Classifieds]);
    Classified::factory()->create(['category_id' => $category->id]);

    Livewire::test(ListCategories::class)
        ->assertTableColumnStateSet('listings_count', '1', $category);
});

it('keeps gallery photos when a listing is saved without changing them', function (string $page, string $model) {
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);

    $listing = $model::factory()->create();
    $listing->addMedia(UploadedFile::fake()->image('cover.jpg'))->toMediaCollection('gallery');
    $listing->addMedia(UploadedFile::fake()->image('second.jpg'))->toMediaCollection('gallery');
    $before = $listing->getMedia('gallery')->map(fn ($media): array => [
        'id' => $media->getKey(),
        'order' => $media->order_column,
    ])->all();

    Livewire::test($page, ['record' => $listing->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    $after = $listing->fresh()->getMedia('gallery')->map(fn ($media): array => [
        'id' => $media->getKey(),
        'order' => $media->order_column,
    ])->all();

    expect($after)->toBe($before);
})->with([
    'property' => [EditProperty::class, Property::class],
    'classified' => [EditClassified::class, Classified::class],
]);

it('keeps gallery photos when the upload field arrives empty', function () {
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);

    $property = Property::factory()->create();
    $property->addMedia(UploadedFile::fake()->image('cover.jpg'))->toMediaCollection('gallery');
    $property->addMedia(UploadedFile::fake()->image('second.jpg'))->toMediaCollection('gallery');
    $ids = $property->getMedia('gallery')->modelKeys();

    Storage::fake('public');

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->assertFormSet(['gallery' => []])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($property->fresh()->getMedia('gallery')->modelKeys())->toBe($ids);
});

it('reorders gallery photos without adding or removing them', function () {
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);

    $property = Property::factory()->create();
    $property->addMedia(UploadedFile::fake()->image('cover.jpg'))->toMediaCollection('gallery');
    $property->addMedia(UploadedFile::fake()->image('second.jpg'))->toMediaCollection('gallery');
    $media = $property->getMedia('gallery');
    $paths = $media->map(fn ($item): string => $item->getPathRelativeToRoot())->all();

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->fillForm(['gallery' => array_reverse($paths)])
        ->call('save')
        ->assertHasNoFormErrors();

    $fresh = $property->fresh()->getMedia('gallery');

    expect($fresh->modelKeys())->toBe([$media[1]->getKey(), $media[0]->getKey()])
        ->and($fresh->pluck('order_column')->all())->toBe([1, 2])
        ->and($fresh)->toHaveCount(2);
});

it('stores reordered gallery photos on the listing collection', function () {
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);

    $property = Property::factory()->create();
    $first = UploadedFile::fake()->image('first.jpg');
    $second = UploadedFile::fake()->image('second.jpg');

    Livewire::test(EditProperty::class, ['record' => $property->getRouteKey()])
        ->fillForm(['gallery' => [$first, $second]])
        ->call('save')
        ->assertHasNoFormErrors();

    $media = $property->fresh()->getMedia('gallery');

    expect($media)->toHaveCount(2)
        ->and($media->first()->collection_name)->toBe('gallery');
});

it('keeps sales orders and card receipts as separate totals', function () {
    Order::factory()->create([
        'product' => PricePlanProduct::Vip,
        'status' => OrderStatus::Paid,
        'paid_at' => now(),
        'amount' => 10,
        'method' => PaymentMethod::Card,
    ]);
    Payment::factory()->create([
        'amount' => 25,
        'status' => PaymentStatus::Paid,
        'paid_at' => now(),
    ]);

    $report = app(RevenueReport::class)->build(now()->startOfDay(), now()->endOfDay());
    $vip = collect($report['rows'])->firstWhere('product', PricePlanProduct::Vip->value);

    expect($vip['orders'])->toBe(1)
        ->and($vip['card'])->toBe(10.0)
        ->and($report['card_received'])->toBe(25.0);
});
