<?php

namespace App\Filament\Support;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\BusinessProfiles\BusinessProfileResource;
use App\Filament\Resources\Classifieds\ClassifiedResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Places\PlaceResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Resources\Vacancies\VacancyResource;
use App\Models\Article;
use App\Models\BusinessProfile;
use App\Models\Classified;
use App\Models\Event;
use App\Models\Place;
use App\Models\Property;
use App\Models\Review;
use App\Models\User;
use App\Models\Vacancy;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

/**
 * Where a reported record lives: the admin editor and the public page, when each exists.
 */
final class ReportLinks
{
    public static function admin(?Model $record): ?string
    {
        if (! $record instanceof Model) {
            return null;
        }

        $resource = match ($record::class) {
            Property::class => PropertyResource::class,
            Classified::class => ClassifiedResource::class,
            Vacancy::class => VacancyResource::class,
            Place::class => PlaceResource::class,
            Event::class => EventResource::class,
            Article::class => ArticleResource::class,
            BusinessProfile::class => BusinessProfileResource::class,
            Review::class => ReviewResource::class,
            User::class => UserResource::class,
            default => null,
        };

        if ($resource === null) {
            return null;
        }

        $page = self::page($resource);

        return $page === 'index'
            ? $resource::getUrl('index')
            : $resource::getUrl($page, ['record' => $record]);
    }

    public static function public(?Model $record): ?string
    {
        if (! $record instanceof Model) {
            return null;
        }

        return match ($record->getMorphClass()) {
            'property' => localized_route('real-estate.show', [$record]),
            'classified' => localized_route('classifieds.show', [$record]),
            'vacancy' => localized_route('jobs.show', [$record]),
            'place' => localized_route('guide.show', [$record]),
            'event' => localized_route('events.show', [$record]),
            'article' => localized_route('news.show', [$record]),
            'business_profile' => localized_route('business.show', [$record]),
            default => null,
        };
    }

    /**
     * @param  class-string<resource>  $resource
     */
    private static function page(string $resource): string
    {
        $pages = $resource::getPages();

        if (isset($pages['edit'])) {
            return 'edit';
        }

        if (isset($pages['view'])) {
            return 'view';
        }

        return 'index';
    }
}
