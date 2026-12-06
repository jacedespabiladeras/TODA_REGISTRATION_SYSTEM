<?php

use App\Models\Role;
use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('admin can log in, regenerate session, access admin dashboard, and log out', function () {
    $adminRole = Role::firstOrCreate(['id' => 1], ['name' => 'admin']);
    $admin = User::factory()->create(['role_id' => $adminRole->id]);

    $this->get('/login')->assertStatus(200);
    $initialSessionId = session()->getId();

    $loginResponse = $this->withServerVariables(['HTTP_X_FORWARDED_PROTO' => 'https'])
        ->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

    $this->assertAuthenticatedAs($admin);
    expect(session()->getId())->not->toBe($initialSessionId);
    $loginResponse->assertRedirect(route('dashboard', absolute: false));

    $dashboardRedirect = $this->get('/dashboard');
    $dashboardRedirect->assertRedirect(route('admin.dashboard'));

    $this->get('/admin')
        ->assertStatus(200)
        ->assertSee('Admin Dashboard');

    $logoutResponse = $this->post('/logout');
    $this->assertGuest();
    $logoutResponse->assertRedirect('/');
});

test('staff can log in, regenerate session, access staff dashboard, and log out', function () {
    $staffRole = Role::firstOrCreate(['id' => 2], ['name' => 'staff']);
    $staff = User::factory()->create(['role_id' => $staffRole->id]);

    $this->get('/login')->assertStatus(200);
    $initialSessionId = session()->getId();

    $loginResponse = $this->withServerVariables(['HTTP_X_FORWARDED_PROTO' => 'https'])
        ->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ]);

    $this->assertAuthenticatedAs($staff);
    expect(session()->getId())->not->toBe($initialSessionId);
    $loginResponse->assertRedirect(route('dashboard', absolute: false));

    $dashboardRedirect = $this->get('/dashboard');
    $dashboardRedirect->assertRedirect(route('staff.dashboard'));

    $this->get('/staff')
        ->assertStatus(200)
        ->assertSee('Staff Dashboard');

    $this->get('/admin')->assertStatus(403);

    $logoutResponse = $this->post('/logout');
    $this->assertGuest();
    $logoutResponse->assertRedirect('/');
});

test('reverse proxy https requests set secure session cookies and emit no leading output', function () {
    $response = $this->withServerVariables(['HTTP_X_FORWARDED_PROTO' => 'https'])
        ->get('/login');

    $response->assertStatus(200);
    expect(ltrim($response->getContent()))->toStartWith('<!DOCTYPE html>');
    expect($response->getContent())->toStartWith('<!DOCTYPE html>');

    $cookies = collect($response->headers->getCookies());
    $sessionCookie = $cookies->first(fn ($cookie) => $cookie->getName() === config('session.cookie'));

    expect($sessionCookie)->not->toBeNull();
    expect($sessionCookie->isSecure())->toBeTrue();
    expect($sessionCookie->isHttpOnly())->toBeTrue();
    expect($sessionCookie->getSameSite())->toBe('lax');
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
