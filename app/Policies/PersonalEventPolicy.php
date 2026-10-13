<?php

namespace App\Policies;

use App\Models\PersonalEvent;
use App\Models\User;
use App\Policies\Concerns\OwnsResource;
use Illuminate\Auth\Access\Response;

class PersonalEventPolicy
{
    use OwnsResource;

    public function view(User $user, PersonalEvent $event): Response
    {
        return $this->owns($user, $event);
    }

    /**
     * Google events are read-only in V1.
     */
    public function update(User $user, PersonalEvent $event): Response
    {
        $ownership = $this->owns($user, $event);

        if ($ownership->denied()) {
            return $ownership;
        }

        return $event->isEditable()
            ? Response::allow()
            : Response::deny(__('Google Calendar events are read-only.'));
    }

    public function delete(User $user, PersonalEvent $event): Response
    {
        return $this->update($user, $event);
    }
}
