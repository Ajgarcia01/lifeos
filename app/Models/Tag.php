<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Tags live in a private namespace per user.
 *
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $slug
 */
class Tag extends Model
{
    use BelongsToUser;

    protected $fillable = ['name', 'slug'];

    /**
     * @return BelongsToMany<Memory, $this>
     */
    public function memories(): BelongsToMany
    {
        return $this->belongsToMany(Memory::class);
    }
}
