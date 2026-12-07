<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

it('gives every activity-logged model a morph alias', function () {
    $missing = [];

    foreach (glob(app_path('Models/*.php')) ?: [] as $file) {
        $class = 'App\\Models\\'.basename($file, '.php');

        if (! class_exists($class) || ! is_subclass_of($class, Model::class)) {
            continue;
        }

        $uses = class_uses_recursive($class);

        if (! in_array(LogsActivity::class, $uses, true)) {
            continue;
        }

        /** @var Model $model */
        $model = new $class;
        $alias = $model->getMorphClass();

        if ($alias === $class || Relation::getMorphedModel($alias) !== $class) {
            $missing[] = $class;
        }
    }

    expect($missing)->toBe([]);
});
