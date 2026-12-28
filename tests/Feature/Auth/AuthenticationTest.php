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
        ->assertSee('Admin Dashboard')
        ->assertSee('event.persisted')
        ->assertHeader('Pragma', 'no-cache')
        ->assertHeader('Expires', '0');

    $logoutResponse = $this->post('/logout');
    $this->assertGuest();
    $logoutResponse->assertRedirect(route('login'));

    $this->get('/admin')->assertRedirect('/login');
    $this->get('/dashboard')->assertRedirect('/login');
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
        ->assertSee('Staff Dashboard')
        ->assertSee('event.persisted')
        ->assertHeader('Pragma', 'no-cache')
        ->assertHeader('Expires', '0');

    $this->get('/admin')->assertStatus(403);

    $logoutResponse = $this->post('/logout');
    $this->assertGuest();
    $logoutResponse->assertRedirect(route('login'));

    $this->get('/staff')->assertRedirect('/login');
    $this->get('/dashboard')->assertRedirect('/login');
});

test('protected pages send strict no-store cache headers and prevent access after logout for admin and staff', function () {
    $adminRole = Role::firstOrCreate(['id' => 1], ['name' => 'admin']);
    $staffRole = Role::firstOrCreate(['id' => 2], ['name' => 'staff']);

    $admin = User::factory()->create(['role_id' => $adminRole->id]);
    $staff = User::factory()->create(['role_id' => $staffRole->id]);

    $assertNoStore = function ($response): void {
        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        expect($cacheControl)->toContain('no-store');
        expect($cacheControl)->toContain('no-cache');
        expect($cacheControl)->toContain('must-revalidate');
        expect($cacheControl)->toContain('max-age=0');
        expect($response->headers->get('Pragma'))->toBe('no-cache');
        expect($response->headers->get('Expires'))->toBe('0');
    };

    // Admin protected routes
    $this->actingAs($admin);
    foreach (['/admin', '/drivers', '/operators', '/vehicles', '/franchises', '/settings', '/archived-data', '/sms-history', '/mtop', '/members'] as $uri) {
        $res = $this->get($uri)->assertStatus(200);
        $assertNoStore($res);
    }

    $adminSessionBefore = session()->getId();
    $adminTokenBefore = csrf_token();
    $logoutAdmin = $this->post('/logout');
    $logoutAdmin->assertRedirect(route('login'));
    $assertNoStore($logoutAdmin);
    expect(session()->getId())->not->toBe($adminSessionBefore);
    expect(csrf_token())->not->toBe($adminTokenBefore);

    foreach (['/admin', '/dashboard', '/drivers', '/settings', '/mtop', '/members'] as $uri) {
        $redirected = $this->get($uri)->assertRedirect('/login');
        $assertNoStore($redirected);
    }

    // Staff protected routes
    $this->actingAs($staff);
    foreach (['/staff', '/drivers', '/operators', '/vehicles', '/franchises', '/settings', '/archived-data', '/sms-history'] as $uri) {
        $res = $this->get($uri)->assertStatus(200);
        $assertNoStore($res);
    }

    $staffSessionBefore = session()->getId();
    $staffTokenBefore = csrf_token();
    $logoutStaff = $this->post('/logout');
    $logoutStaff->assertRedirect(route('login'));
    $assertNoStore($logoutStaff);
    expect(session()->getId())->not->toBe($staffSessionBefore);
    expect(csrf_token())->not->toBe($staffTokenBefore);

    foreach (['/staff', '/dashboard', '/drivers', '/settings', '/archived-data'] as $uri) {
        $redirected = $this->get($uri)->assertRedirect('/login');
        $assertNoStore($redirected);
    }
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
    $response->assertRedirect(route('login'));
});
