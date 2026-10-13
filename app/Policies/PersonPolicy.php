<?php

namespace App\Policies;

use App\Models\Person;
use App\Models\User;
use App\Policies\Concerns\OwnsResource;
use Illuminate\Auth\Access\Response;

class PersonPolicy
{
    use OwnsResource;

    public function view(User $user, Person $person): Response
    {
        return $this->owns($user, $person);
    }

    public function update(User $user, Person $person): Response
    {
        return $this->owns($user, $person);
    }

    public function delete(User $user, Person $person): Response
    {
        return $this->owns($user, $person);
    }
}
