<?php

namespace App\Policies;

use App\Models\Trip;
use App\Models\User;
use App\Policies\Concerns\OwnsResource;
use Illuminate\Auth\Access\Response;

/**
 * Trip items are authorized through their parent trip.
 */
class TripPolicy
{
    use OwnsResource;

    public function view(User $user, Trip $trip): Response
    {
        return $this->owns($user, $trip);
    }

    public function update(User $user, Trip $trip): Response
    {
        return $this->owns($user, $trip);
    }

    public function delete(User $user, Trip $trip): Response
    {
        return $this->owns($user, $trip);
    }
}
