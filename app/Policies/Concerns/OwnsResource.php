<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Records owned by another user are reported as "not found" so their
 * existence is never revealed.
 */
trait OwnsResource
{
    protected function owns(User $user, Model $model): Response
    {
        return (int) $model->getAttribute('user_id') === (int) $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
