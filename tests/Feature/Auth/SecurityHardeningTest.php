<?php

use App\Models\User;
use Illuminate\Support\Facades\Log;

it('gives the same answer for unknown and known reset addresses', function () {
    $user = User::factory()->create();
    foreach ([$user->email, 'nobody@example.invalid'] as $email) {
        $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])
            ->assertSessionHasNoErrors()->assertSessionHas('status', __('passwords.sent'));
    }
});

it('limits repeated registrations and login sprays from one address', function () {
    foreach (range(1, 5) as $i) $this->post('/register', [])->assertStatus(302);
    $this->post('/register', [])->assertTooManyRequests();

    foreach (range(1, 30) as $i) $this->post('/login', ['email' => "u$i@example.invalid", 'password' => 'x'])->assertStatus(302);
    $this->post('/login', ['email' => 'u31@example.invalid', 'password' => 'x'])->assertTooManyRequests();
});

it('records failed sign-ins without the password', function () {
    Log::shouldReceive('channel')->with('security')->andReturnSelf();
    Log::shouldReceive('info')->once()->withArgs(fn ($name, $context) => $name === 'login_failed'
        && $context['email'] === 'x@example.invalid' && ! str_contains(json_encode($context), 'secret-value'));

    $this->post('/login', ['email' => 'x@example.invalid', 'password' => 'secret-value']);
});
