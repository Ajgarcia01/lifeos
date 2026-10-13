<?php

namespace App\Policies;

use App\Models\Memory;
use App\Models\User;
use App\Policies\Concerns\OwnsResource;
use Illuminate\Auth\Access\Response;

class MemoryPolicy
{
    use OwnsResource;

    public function view(User $user, Memory $memory): Response
    {
        return $this->owns($user, $memory);
    }

    public function update(User $user, Memory $memory): Response
    {
        return $this->owns($user, $memory);
    }

    public function delete(User $user, Memory $memory): Response
    {
        return $this->owns($user, $memory);
    }
}
