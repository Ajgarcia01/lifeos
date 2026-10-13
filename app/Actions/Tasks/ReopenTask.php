<?php

namespace App\Actions\Tasks;

use App\Models\PersonalTask;

class ReopenTask
{
    public function handle(PersonalTask $task): PersonalTask
    {
        $task->forceFill(['completed_at' => null])->save();

        return $task;
    }
}
