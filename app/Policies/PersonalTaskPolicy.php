<?php

namespace App\Policies;

use App\Models\PersonalTask;
use App\Models\User;
use App\Policies\Concerns\OwnsResource;
use Illuminate\Auth\Access\Response;

class PersonalTaskPolicy
{
    use OwnsResource;

    public function view(User $user, PersonalTask $task): Response
    {
        return $this->owns($user, $task);
    }

    public function update(User $user, PersonalTask $task): Response
    {
        return $this->owns($user, $task);
    }

    public function delete(User $user, PersonalTask $task): Response
    {
        return $this->owns($user, $task);
    }
}
