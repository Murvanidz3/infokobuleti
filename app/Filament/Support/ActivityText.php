<?php

namespace App\Filament\Support;

use App\Enums\ListingStatus;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use Illuminate\Support\Facades\Lang;
use Spatie\Activitylog\Models\Activity;

/**
 * Staff history as a sentence: the verb, the fields that changed, and status names
 * in the admin language. Older rows keep the English description in the database;
 * this reads it (and the stored diff) at display time.
 */
final class ActivityText
{
    public static function event(?string $event): string
    {
        $event = (string) $event;
        $key = 'admin.activity.events.'.$event;

        return $event !== '' && Lang::has($key) ? __($key) : $event;
    }

    public static function description(Activity $activity): string
    {
        $description = (string) $activity->description;
        $properties = $activity->properties?->toArray() ?? [];

        if ($activity->event === 'status_changed' || preg_match('/^status_changed:\s*([a-z_]+)\s*->\s*([a-z_]+)/', $description, $match) === 1) {
            $from = is_string($properties['from'] ?? null) ? $properties['from'] : ($match[1] ?? '');
            $to = is_string($properties['to'] ?? null) ? $properties['to'] : ($match[2] ?? '');

            return __('admin.activity.status_changed', [
                'from' => self::status($from),
                'to' => self::status($to),
            ]);
        }

        $fields = array_keys(ActivitiesRelationManager::flattenChanges($activity));

        if ($fields !== [] && in_array($activity->event, ['created', 'updated'], true)) {
            $labels = array_map(
                fn (string $field): string => Lang::has('admin.fields.'.$field) ? __('admin.fields.'.$field) : $field,
                array_slice($fields, 0, 4),
            );
            $text = implode(', ', $labels);

            if (count($fields) > 4) {
                $text .= ' +'.(count($fields) - 4);
            }

            return __('admin.activity.changed_fields', ['fields' => $text]);
        }

        $key = 'admin.activity.events.'.$description;

        return Lang::has($key) ? __($key) : $description;
    }

    private static function status(string $value): string
    {
        $status = ListingStatus::tryFrom($value);

        return $status !== null ? (string) $status->getLabel() : $value;
    }
}
