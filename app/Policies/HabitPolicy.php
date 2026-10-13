<?php

namespace App\Policies;

use App\Models\Habit;
use App\Models\User;
use App\Policies\Concerns\OwnsResource;
use Illuminate\Auth\Access\Response;

class HabitPolicy
{
    use OwnsResource;

    public function view(User $user, Habit $habit): Response
    {
        return $this->owns($user, $habit);
    }

    public function update(User $user, Habit $habit): Response
    {
        return $this->owns($user, $habit);
    }

    public function delete(User $user, Habit $habit): Response
    {
        return $this->owns($user, $habit);
    }
}
