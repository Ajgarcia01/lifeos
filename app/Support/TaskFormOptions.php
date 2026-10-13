<?php

namespace App\Support;

use App\Enums\TaskCategory;
use App\Enums\TaskPriority;
use App\Models\User;

/**
 * Choices needed by the task form wherever tasks can be created or edited.
 */
class TaskFormOptions
{
    /**
     * @return array<string, mixed>
     */
    public static function for(User $user): array
    {
        return [
            'priorities' => array_column(TaskPriority::cases(), 'value'),
            'categories' => array_column(TaskCategory::cases(), 'value'),
            'related' => TaskRelations::optionsFor($user),
        ];
    }
}
