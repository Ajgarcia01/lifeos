<?php

namespace App\Http\Resources;

use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Person
 */
class PersonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $today = $request->user()->localToday();
        $next = $this->nextBirthday($today);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'relationship' => $this->relationship,
            'birthday_month' => $this->birthday_month,
            'birthday_day' => $this->birthday_day,
            'birth_year' => $this->birth_year,
            'phone' => $this->phone,
            'email' => $this->email,
            'notes' => $this->notes,
            'last_seen_on' => $this->last_seen_on?->toDateString(),
            'next_birthday' => $next?->toDateString(),
            'turning' => $this->turningAge($today),
        ];
    }
}
