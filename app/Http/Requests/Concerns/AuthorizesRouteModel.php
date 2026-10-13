<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Runs the ownership policy before validation, so requests for another
 * user's record answer 404 instead of revealing it through validation errors.
 */
trait AuthorizesRouteModel
{
    protected function authorizeRouteModel(string $parameter, string $ability = 'update'): Response
    {
        $model = $this->route($parameter);

        return $model instanceof Model
            ? Gate::forUser($this->user())->inspect($ability, $model)
            : Response::allow();
    }
}
