<?php

namespace App\Policies;

use App\Models\HealthGoal;
use App\Models\User;
use App\Policies\Concerns\OwnsResource;
use Illuminate\Auth\Access\Response;

class HealthGoalPolicy
{
    use OwnsResource;

    public function view(User $user, HealthGoal $goal): Response
    {
        return $this->owns($user, $goal);
    }

    public function update(User $user, HealthGoal $goal): Response
    {
        return $this->owns($user, $goal);
    }

    public function delete(User $user, HealthGoal $goal): Response
    {
        return $this->owns($user, $goal);
    }
}
