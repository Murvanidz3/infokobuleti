<?php

namespace App\Filament\Resources\Reports;

use App\Enums\Permission;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Filament\NavigationGroup;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Support\ChecksPermission;
use App\Filament\Support\ReportLinks;
use App\Models\Report;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Complaints about listings, reviews, profiles or users.
 */
class ReportResource extends Resource
{
    use ChecksPermission;

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $model = Report::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Moderation;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?int $navigationSort = 30;

    public static function requiredPermission(): Permission
    {
        return Permission::ModerateContent;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return static::canAccess();
    }

    public static function canDeleteAny(): bool
    {
        return static::canAccess();
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.reports.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.reports.plural');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = Report::query()->where('status', ReportStatus::Open)->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('reportable_type')->label(__('admin.fields.subject'))->formatStateUsing(fn ($state, Report $record): string => __('admin.morph.'.$state).': '.ReviewResource::subjectTitle($record->reportable)),
            TextEntry::make('reason')->badge(),
            TextEntry::make('user.name')->label(__('admin.fields.reporter'))->placeholder('—'),
            TextEntry::make('status')->badge(),
            TextEntry::make('comment')->placeholder('—')->columnSpanFull(),
            TextEntry::make('handler.name')->label(__('admin.fields.handled_by'))->placeholder('—'),
            TextEntry::make('resolution_note')->placeholder('—'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'reportable', 'handler']))
            ->columns([
                TextColumn::make('created_at')->dateTime('d.m.Y H:i')->sortable(),
                TextColumn::make('reportable_type')->label(__('admin.fields.subject'))
                    ->html()
                    ->formatStateUsing(fn ($state, Report $record): HtmlString => self::subjectLinks($state, $record)),
                TextColumn::make('reason')->badge()->color('gray'),
                TextColumn::make('comment')->limit(60)->wrap()->toggleable(),
                TextColumn::make('user.name')->label(__('admin.fields.reporter'))->placeholder('—')->toggleable(),
                TextColumn::make('status')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ReportStatus::class)->default(ReportStatus::Open->value),
                SelectFilter::make('reason')->options(ReportReason::class),
            ])
            ->recordActions([
                Action::make('handle')
                    ->label(__('admin.reports.handle'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('primary')
                    ->fillForm(fn (Report $record): array => [
                        'status' => $record->status->value,
                        'resolution_note' => $record->resolution_note,
                    ])
                    ->schema([
                        Select::make('status')->label(__('admin.fields.status'))->options(ReportStatus::class)->required(),
                        Textarea::make('resolution_note')->rows(3),
                    ])
                    ->action(function (Report $record, array $data): void {
                        $status = $data['status'] instanceof ReportStatus ? $data['status'] : ReportStatus::from((string) $data['status']);

                        DB::transaction(function () use ($record, $data, $status): void {
                            $record->forceFill([
                                'status' => $status,
                                'resolution_note' => $data['resolution_note'] ?? null,
                                'handled_by' => $status === ReportStatus::Open ? null : auth()->id(),
                                'handled_at' => $status === ReportStatus::Open ? null : now(),
                            ])->save();
                        });

                        Notification::make()->success()->title(__('admin.saved'))->send();
                    }),
                ViewAction::make(),
                DeleteAction::make()->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    private static function subjectLinks(mixed $state, Report $record): HtmlString
    {
        $label = e(__('admin.morph.'.$state).': '.ReviewResource::subjectTitle($record->reportable));
        $links = [];
        $admin = ReportLinks::admin($record->reportable);
        $public = ReportLinks::public($record->reportable);

        if ($admin !== null) {
            $links[] = '<a href="'.e($admin).'" class="text-primary-600 underline">'.e(__('admin.reports.edit')).'</a>';
        }

        if ($public !== null) {
            $links[] = '<a href="'.e($public).'" target="_blank" rel="noopener" class="text-primary-600 underline">'.e(__('admin.reports.view')).'</a>';
        }

        return new HtmlString($label.($links === [] ? '' : ' · '.implode(' · ', $links)));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageReports::route('/')];
    }
}
