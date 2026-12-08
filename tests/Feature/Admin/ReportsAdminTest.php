<?php

use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Reports\Pages\ManageReports;
use App\Models\Property;
use App\Models\Report;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    [$this->admin] = staffMember(Role::SuperAdmin);
    $this->actingAs($this->admin);
    Filament::setServingStatus();
});

it('changes a report status and writes the activity log', function () {
    $report = Report::factory()->create();

    Livewire::test(ManageReports::class)
        ->callAction(TestAction::make('handle')->table($report), [
            'status' => ReportStatus::Dismissed->value,
            'resolution_note' => 'Not a violation',
        ])
        ->assertHasNoActionErrors();

    $report->refresh();

    expect($report->status)->toBe(ReportStatus::Dismissed)
        ->and($report->resolution_note)->toBe('Not a violation')
        ->and($report->handled_by)->toBe($this->admin->id)
        ->and(Activity::query()->where('subject_type', 'report')->where('subject_id', $report->id)->exists())->toBeTrue();
});

it('reopens a resolved report and logs the activity', function () {
    $report = Report::factory()->create();
    $report->forceFill([
        'status' => ReportStatus::Resolved,
        'resolution_note' => 'Done',
        'handled_by' => $this->admin->id,
        'handled_at' => now()->subDay(),
    ])->save();

    Livewire::test(ManageReports::class)
        ->removeTableFilters()
        ->callAction(TestAction::make('handle')->table($report), [
            'status' => ReportStatus::Open->value,
            'resolution_note' => 'Reopened',
        ])
        ->assertHasNoActionErrors();

    $report->refresh();

    expect($report->status)->toBe(ReportStatus::Open)
        ->and($report->resolution_note)->toBe('Reopened')
        ->and($report->handled_by)->toBeNull()
        ->and($report->handled_at)->toBeNull()
        ->and(Activity::query()->where('subject_type', 'report')->where('subject_id', $report->id)->where('event', 'updated')->exists())->toBeTrue();
});

it('links the reported listing to the admin editor and the public page', function () {
    $property = Property::factory()->published()->create();
    $report = Report::factory()->create([
        'reportable_type' => 'property',
        'reportable_id' => $property->id,
    ]);

    Livewire::test(ManageReports::class)
        ->assertSee(__('admin.reports.edit'))
        ->assertSee(PropertyResource::getUrl('edit', ['record' => $property]), false)
        ->assertSee(localized_route('real-estate.show', [$property]), false)
        ->assertSeeHtml('href="'.e(PropertyResource::getUrl('edit', ['record' => $property])).'"');

    expect($report->reportable)->toBeInstanceOf(Property::class);
});

it('deletes one report and a selection after confirmation', function () {
    $one = Report::factory()->create();
    $two = Report::factory()->create();
    $kept = Report::factory()->create();

    Livewire::test(ManageReports::class)
        ->assertActionExists(TestAction::make('delete')->table($one))
        ->callAction(TestAction::make('delete')->table($one))
        ->assertHasNoActionErrors();

    expect(Report::query()->find($one->id))->toBeNull();

    Livewire::test(ManageReports::class)
        ->selectTableRecords([$two->id])
        ->callAction(TestAction::make('delete')->table()->bulk())
        ->assertHasNoActionErrors();

    expect(Report::query()->find($two->id))->toBeNull()
        ->and(Report::query()->find($kept->id))->not->toBeNull();
});

it('refuses the reports screen without the moderation permission', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(ManageReports::class)->assertForbidden();
});

it('lets a moderator delete a report', function () {
    $moderator = User::factory()->staff()->create(['email' => 'moderator@example.com']);
    $moderator->assignRole(Role::Moderator->value);
    $this->actingAs($moderator);
    $report = Report::factory()->create();

    Livewire::test(ManageReports::class)
        ->callAction(TestAction::make('delete')->table($report))
        ->assertHasNoActionErrors();

    expect(Report::query()->find($report->id))->toBeNull();
});
