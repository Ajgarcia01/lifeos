<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the home page redirects guests to login', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('the home page redirects authenticated users to today', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertRedirect(route('today'));
});

test('guests are redirected away from today', function () {
    $this->get(route('today'))->assertRedirect(route('login'));
});

test('authenticated users can open today', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('today'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Today'));
});

test('users are sent to today after logging in', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('today'));
});

test('pages do not send preload link headers that overflow proxy buffers', function () {
    // A large Link header pushed responses past nginx's FastCGI header buffer (502).
    $this->actingAs(User::factory()->create())
        ->get(route('today'))
        ->assertOk()
        ->assertHeaderMissing('Link');
});
