<?php

namespace App\Actions\Tasks;

use App\Models\PersonalTask;

class CompleteTask
{
    public function handle(PersonalTask $task): PersonalTask
    {
        if (! $task->isCompleted()) {
            $task->forceFill(['completed_at' => now()])->save();
        }

        return $task;
    }
}
