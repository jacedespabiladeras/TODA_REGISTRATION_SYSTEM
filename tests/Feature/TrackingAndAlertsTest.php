<?php

use App\Models\Driver;
use App\Models\Franchise;
use App\Models\MtopApplication;
use App\Models\MtopPermit;
use App\Models\Operator;
use App\Models\Role;
use App\Models\Todo;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;

function seedTrackingUsers(): array
{
    $adminRole = Role::firstOrCreate(['id' => 1], ['name' => 'admin']);
    $staffRole = Role::firstOrCreate(['id' => 2], ['name' => 'staff']);

    $admin = User::create([
        'name' => 'Tracking Admin',
        'email' => 'tracking-admin@test.com',
        'password' => Hash::make('password'),
        'role_id' => $adminRole->id,
    ]);

    $staff = User::create([
        'name' => 'Tracking Staff',
        'email' => 'tracking-staff@test.com',
        'password' => Hash::make('password'),
        'role_id' => $staffRole->id,
    ]);

    return [$admin, $staff];
}

function seedTrackingFixtures(User $admin, User $staff): array
{
    $operator = Operator::create([
        'operator_id' => 'OPR-TRK-001',
        'toda_association' => 'BACON-TODA',
        'first_name' => 'Emilio',
        'last_name' => 'Aguinaldo',
        'address' => 'Bacon, Sorsogon City',
        'contact_number' => '09171112222',
        'email' => 'emilio-trk@test.com',
        'status' => 'active',
    ]);

    $driver = Driver::create([
        'driver_id' => 'DRV-TRK-001',
        'toda_association' => 'SORSOGON-TODA',
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'address' => 'Piot, Sorsogon City',
        'contact_number' => '09183334444',
        'license_number' => 'LIC-EXP-999',
        'license_expiration' => now()->subDays(5)->toDateString(),
        'status' => 'active',
    ]);

    $vehicle = Vehicle::create([
        'vehicle_id' => 'VEH-TRK-001',
        'plate_number' => 'TRK-123',
        'make' => 'Honda',
        'model' => 'TMX 125',
        'color' => 'Red',
        'registration_expiration' => now()->addDays(4)->toDateString(),
        'insurance_expiration' => now()->addDays(20)->toDateString(),
        'status' => 'active',
        'operator_id' => $operator->id,
        'driver_id' => $driver->id,
    ]);

    $franchise = Franchise::create([
        'franchise_number' => 'FR-TRK-001',
        'operator_id' => $operator->id,
        'vehicle_id' => $vehicle->id,
        'franchise_date' => now()->subYear()->toDateString(),
        'expiration_date' => now()->addDays(45)->toDateString(),
        'status' => 'active',
        'processed_by' => $admin->id,
    ]);

    $pendingApp = MtopApplication::create([
        'application_number' => 'MTOP-APP-2026-9001',
        'operator_id' => $operator->id,
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'franchise_id' => $franchise->id,
        'operator_name' => 'Emilio Aguinaldo',
        'operator_address' => 'Bacon, Sorsogon City',
        'operator_contact_number' => '09171112222',
        'toda_association' => 'BACON-TODA',
        'driver_name' => 'Juan Dela Cruz',
        'plate_number' => 'TRK-123',
        'franchise_number' => 'FR-TRK-001',
        'mtop_number' => 'MTOP-2026-9001',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->toDateString(),
        'expiration_date' => now()->addYear()->toDateString(),
        'application_type' => 'new',
        'status' => 'pending',
        'submitted_by' => $admin->id,
    ]);

    $approvedApp = MtopApplication::create([
        'application_number' => 'MTOP-APP-2026-9002',
        'operator_id' => $operator->id,
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'franchise_id' => $franchise->id,
        'operator_name' => 'Emilio Aguinaldo',
        'operator_address' => 'Bacon, Sorsogon City',
        'operator_contact_number' => '09171112222',
        'toda_association' => 'BACON-TODA',
        'driver_name' => 'Juan Dela Cruz',
        'plate_number' => 'TRK-123',
        'franchise_number' => 'FR-TRK-001',
        'mtop_number' => 'MTOP-2026-9002',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->subYear()->toDateString(),
        'expiration_date' => now()->addDays(10)->toDateString(),
        'application_type' => 'renewal',
        'status' => 'approved',
        'submitted_by' => $admin->id,
    ]);

    MtopPermit::create([
        'mtop_application_id' => $approvedApp->id,
        'operator_id' => $operator->id,
        'driver_id' => $driver->id,
        'vehicle_id' => $vehicle->id,
        'franchise_id' => $franchise->id,
        'mtop_number' => 'MTOP-2026-9002',
        'franchise_number' => 'FR-TRK-001',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->subYear()->toDateString(),
        'expiration_date' => now()->addDays(10)->toDateString(),
        'permit_type' => 'renewal',
        'status' => 'registered',
        'registered_by' => $admin->id,
        'registered_at' => now()->subYear(),
    ]);

    Todo::create([
        'title' => 'Overdue renewal follow-up',
        'assigned_to' => $staff->id,
        'deadline' => now()->subDays(2)->toDateString(),
        'status' => 'pending',
        'created_by' => $admin->id,
    ]);

    return compact('operator', 'driver', 'vehicle', 'franchise', 'pendingApp');
}

test('guests are redirected from tracking page to login', function () {
    $this->get('/tracking')->assertRedirect('/login');
});

test('admin sees all expiration categories, mtop queue, overdue tasks, and assign task action', function () {
    [$admin, $staff] = seedTrackingUsers();
    seedTrackingFixtures($admin, $staff);

    $response = $this->actingAs($admin)->get('/tracking');

    $response->assertStatus(200);
    $response->assertSee('Tracking &amp; Expiration Alerts', false);
    $response->assertSee('LIC-EXP-999');
    $response->assertSee('TRK-123');
    $response->assertSee('FR-TRK-001');
    $response->assertSee('MTOP-2026-9002');
    $response->assertSee('MTOP Approval Queue');
    $response->assertSee('MTOP-APP-2026-9001');
    $response->assertSee('Overdue Staff Tasks');
    $response->assertSee('Overdue renewal follow-up');
    $response->assertSee('Assign Follow-Up Task');
});

test('staff sees shared expiration alerts and own due tasks without admin-only mtop panels', function () {
    [$admin, $staff] = seedTrackingUsers();
    seedTrackingFixtures($admin, $staff);

    $response = $this->actingAs($staff)->get('/tracking');

    $response->assertStatus(200);
    $response->assertSee('LIC-EXP-999');
    $response->assertSee('TRK-123');
    $response->assertSee('FR-TRK-001');
    $response->assertSee('09183334444');
    $response->assertSee('My Overdue &amp; Due-Soon Tasks', false);
    $response->assertSee('Overdue renewal follow-up');

    $response->assertDontSee('MTOP Approval Queue');
    $response->assertDontSee('MTOP-2026-9002');
    $response->assertDontSee('Assign Follow-Up Task');
});

test('tracking filters narrow results by category, urgency, toda association, and search', function () {
    [$admin, $staff] = seedTrackingUsers();
    seedTrackingFixtures($admin, $staff);

    $this->actingAs($staff)
        ->get('/tracking?category=driver_license&urgency=expired')
        ->assertStatus(200)
        ->assertSee('LIC-EXP-999')
        ->assertDontSee('FR-TRK-001');

    $this->actingAs($staff)
        ->get('/tracking?toda=BACON-TODA&search=FR-TRK-001')
        ->assertStatus(200)
        ->assertSee('FR-TRK-001')
        ->assertDontSee('LIC-EXP-999');

    $this->actingAs($staff)
        ->get('/tracking?category=vehicle_insurance')
        ->assertStatus(200)
        ->assertSee('TRK-123')
        ->assertSee('Insurance');
});

