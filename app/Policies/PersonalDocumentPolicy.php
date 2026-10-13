<?php

namespace App\Policies;

use App\Models\PersonalDocument;
use App\Models\User;
use App\Policies\Concerns\OwnsResource;
use Illuminate\Auth\Access\Response;

class PersonalDocumentPolicy
{
    use OwnsResource;

    public function view(User $user, PersonalDocument $document): Response
    {
        return $this->owns($user, $document);
    }

    public function update(User $user, PersonalDocument $document): Response
    {
        return $this->owns($user, $document);
    }

    public function delete(User $user, PersonalDocument $document): Response
    {
        return $this->owns($user, $document);
    }
}
