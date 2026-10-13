<?php

namespace App\Support;

use App\Contracts\RelatableToTask;
use App\Models\HealthGoal;
use App\Models\Person;
use App\Models\PersonalDocument;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Entities a personal task may optionally be related to. Keys are the morph
 * aliases registered in AppServiceProvider; each model must be user-owned.
 */
class TaskRelations
{
    /**
     * @var array<string, class-string<Model&RelatableToTask>>
     */
    public const TYPES = [
        'trip' => Trip::class,
        'document' => PersonalDocument::class,
        'person' => Person::class,
        'health_goal' => HealthGoal::class,
    ];

    /**
     * @return list<string>
     */
    public static function aliases(): array
    {
        return array_keys(static::TYPES);
    }

    /**
     * Resolve a related record only when it belongs to the given user.
     */
    public static function find(User $user, string $type, int $id): ?Model
    {
        $class = static::TYPES[$type] ?? null;

        if ($class === null) {
            return null;
        }

        return $class::query()->whereKey($id)->where('user_id', $user->id)->first();
    }

    /**
     * Options for the task form: owned records grouped by type.
     *
     * @return array<string, list<array{id: int, label: string}>>
     */
    public static function optionsFor(User $user): array
    {
        $options = [];

        foreach (static::TYPES as $alias => $class) {
            $options[$alias] = [];

            /** @var iterable<Model&RelatableToTask> $records */
            $records = $class::query()->where('user_id', $user->id)->latest('id')->limit(100)->get();

            foreach ($records as $record) {
                $options[$alias][] = ['id' => (int) $record->getKey(), 'label' => $record->relationLabel()];
            }
        }

        return $options;
    }

    /**
     * Display label for a related record, if it supports one.
     */
    public static function label(?Model $model): ?string
    {
        return $model instanceof RelatableToTask ? $model->relationLabel() : null;
    }
}
