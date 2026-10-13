<?php

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('the demo seeder creates a usable account and is idempotent', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    $user = User::where('email', 'demo@lifeos.test')->sole();

    expect($user->tasks()->count())->toBe(7)
        ->and($user->trips()->count())->toBe(3)
        ->and($user->memories()->count())->toBe(4);

    $this->actingAs($user)
        ->get(route('today'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Today')
            ->has('today.alerts')
            ->has('today.events'));
});
