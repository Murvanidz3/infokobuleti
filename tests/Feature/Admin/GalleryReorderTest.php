<?php

use App\Enums\ListingStatus;
use App\Enums\PropertyDeal;
use App\Enums\PropertyType;
use App\Enums\Role;
use App\Filament\Resources\Classifieds\Pages\EditClassified;
use App\Filament\Resources\Properties\Pages\EditProperty;
use App\Filament\Resources\Vacancies\Pages\EditVacancy;
use App\Models\Classified;
use App\Models\Property;
use App\Models\User;
use App\Models\Vacancy;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    [$this->admin] = staffMember(Role::SuperAdmin);
    $this->actingAs($this->admin);
    Filament::setServingStatus();
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);
});

/**
 * FilePond shows the stored files in reverse, and posts a drag back reversed, unless the
 * field appends files. See buildPondFiles() and the reorderfiles handler in
 * vendor/filament/forms/resources/js/components/file-upload.js.
 *
 * @param  list<int|string>  $stateKeys
 * @return list<string>
 */
function pondVisualKeys(array $stateKeys, bool $appendFiles): array
{
    $keys = array_map(strval(...), array_values($stateKeys));

    return $appendFiles ? $keys : array_values(array_reverse($keys));
}

/**
 * Keys FilePond sends to reorderUploadedFiles for the order the admin is looking at.
 *
 * @param  list<string>  $visualKeys
 * @return list<string>
 */
function pondReorderPayload(array $visualKeys, bool $appendFiles): array
{
    $keys = array_map(strval(...), $visualKeys);

    return $appendFiles ? $keys : array_values(array_reverse($keys));
}

function galleryUpload(Testable $page): FileUpload
{
    $field = $page->instance()->getSchema('form')?->getComponent(
        fn (mixed $component): bool => $component instanceof FileUpload && $component->getName() === 'gallery',
    );

    expect($field)->toBeInstanceOf(FileUpload::class);

    return $field;
}

/**
 * @param  array<array-key, string>  $state
 * @param  list<string>  $keys
 * @return list<string>
 */
function galleryStems(array $state, array $keys): array
{
    $paths = [];

    foreach ($state as $key => $path) {
        $paths[(string) $key] = $path;
    }

    return array_map(
        fn (string $key): string => pathinfo($paths[$key], PATHINFO_FILENAME),
        $keys,
    );
}

/**
 * @param  list<string>  $stems
 */
function expectStemsInOrder(string $html, array $stems): void
{
    $positions = [];

    foreach ($stems as $stem) {
        $position = strpos($html, $stem);

        expect($position)->not->toBeFalse();

        $positions[] = $position;
    }

    $sorted = $positions;
    sort($sorted);

    expect($positions)->toBe($sorted);
}

it('saves the admin gallery in the order the field shows on the preview, the public page, and the card', function (string $page, callable $make, string $showRoute, string $indexRoute) {
    $owner = User::factory()->create();
    /** @var Model&HasMedia $record */
    $record = $make($owner);

    $edit = Livewire::actingAs($this->admin)->test($page, ['record' => $record->getRouteKey()]);
    $upload = galleryUpload($edit);

    foreach (['ord-blue.jpg', 'ord-red.jpg', 'ord-house.jpg'] as $name) {
        $record->addMedia(UploadedFile::fake()->image($name))->toMediaCollection('gallery');
    }

    $paths = $record->fresh()->getMedia('gallery')
        ->map(fn (Media $media): string => $media->getPathRelativeToRoot())
        ->all();

    $edit->fillForm(['gallery' => $paths]);
    /** @var array<array-key, string> $state */
    $state = $edit->get('data.gallery');
    expect($state)->toHaveCount(3);

    $appends = $upload->shouldAppendFiles();
    $visualKeys = pondVisualKeys(array_keys($state), $appends);
    $dragged = $visualKeys;
    $last = array_pop($dragged);
    array_unshift($dragged, $last);
    $expected = galleryStems($state, $dragged);

    $edit->call(
        'callSchemaComponentMethod',
        (string) $upload->getKey(),
        'reorderUploadedFiles',
        ['fileKeys' => pondReorderPayload($dragged, $appends)],
    )->call('save')->assertHasNoFormErrors();

    $record->refresh();
    $ordered = $record->getMedia('gallery');

    expect($ordered->map(fn (Media $media): string => pathinfo((string) $media->file_name, PATHINFO_FILENAME))->all())->toBe($expected)
        ->and($ordered->pluck('order_column')->map(fn (mixed $order): int => (int) $order)->all())->toBe([1, 2, 3])
        ->and($record->coverUrl())->toContain($expected[0]);

    $preview = $this->actingAs($owner)->get(localized_route($showRoute, [$record]));

    $preview->assertOk();
    expectStemsInOrder($preview->getContent(), $expected);

    $this->actingAs($this->admin);
    $reopened = Livewire::actingAs($this->admin)->test($page, ['record' => $record->getRouteKey()]);
    $reopenedUpload = galleryUpload($reopened);
    $reopened->fillForm([
        'gallery' => $record->fresh()->getMedia('gallery')->map(fn (Media $media): string => $media->getPathRelativeToRoot())->all(),
    ]);
    /** @var array<array-key, string> $reopenedState */
    $reopenedState = $reopened->get('data.gallery');

    expect(galleryStems($reopenedState, pondVisualKeys(array_keys($reopenedState), $reopenedUpload->shouldAppendFiles())))->toBe($expected);

    $record->transitionTo(ListingStatus::Published, by: $this->admin);
    auth()->logout();

    $public = $this->get(localized_route($showRoute, [$record->fresh()]));

    $public->assertOk();
    expectStemsInOrder($public->getContent(), $expected);

    $index = $this->get(localized_route($indexRoute));

    $index->assertOk();

    // Job cards have no gallery photo. Property and classified cards show the cover only.
    if ($indexRoute !== 'jobs.index') {
        expect($index->getContent())->toContain($expected[0])
            ->and($index->getContent())->not->toContain($expected[1])
            ->and($index->getContent())->not->toContain($expected[2]);
    }
})->with([
    'property' => [
        EditProperty::class,
        fn (User $owner): Property => Property::factory()->pending()->type(PropertyType::Apartment, PropertyDeal::Sale)->create(['user_id' => $owner->id]),
        'real-estate.show',
        'real-estate.index',
    ],
    'classified' => [
        EditClassified::class,
        fn (User $owner): Classified => Classified::factory()->pending()->create(['user_id' => $owner->id]),
        'classifieds.show',
        'classifieds.index',
    ],
    'vacancy' => [
        EditVacancy::class,
        fn (User $owner): Vacancy => Vacancy::factory()->pending()->create(['user_id' => $owner->id]),
        'jobs.show',
        'jobs.index',
    ],
]);
