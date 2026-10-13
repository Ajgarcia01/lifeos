<?php

namespace App\Models\Concerns;

use App\Models\PersonalTask;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Records that tasks can be linked to. Tasks outlive the record: deleting
 * it only removes the link.
 */
trait HasRelatedTasks
{
    public static function bootHasRelatedTasks(): void
    {
        static::deleting(function (self $model) {
            $model->relatedTasks()->update(['related_type' => null, 'related_id' => null]);
        });
    }

    /**
     * @return MorphMany<PersonalTask, $this>
     */
    public function relatedTasks(): MorphMany
    {
        return $this->morphMany(PersonalTask::class, 'related');
    }
}
