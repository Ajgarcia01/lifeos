<?php

namespace App\Contracts;

/**
 * A user-owned record that personal tasks may optionally be linked to.
 */
interface RelatableToTask
{
    /**
     * Short human name shown next to linked tasks.
     */
    public function relationLabel(): string;
}
