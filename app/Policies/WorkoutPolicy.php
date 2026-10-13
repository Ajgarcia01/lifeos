<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workout;
use App\Policies\Concerns\OwnsResource;
use Illuminate\Auth\Access\Response;

class WorkoutPolicy
{
    use OwnsResource;

    public function view(User $user, Workout $workout): Response
    {
        return $this->owns($user, $workout);
    }

    public function update(User $user, Workout $workout): Response
    {
        return $this->owns($user, $workout);
    }

    public function delete(User $user, Workout $workout): Response
    {
        return $this->owns($user, $workout);
    }
}
