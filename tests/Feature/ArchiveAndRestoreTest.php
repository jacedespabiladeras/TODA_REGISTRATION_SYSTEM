<?php

use App\Models\Driver;
use App\Models\Franchise;
use App\Models\FranchiseRenewal;
use App\Models\MtopApplication;
use App\Models\Operator;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Hash;

function seedArchiveUsers(): array
{
    $adminRole = Role::firstOrCreate(['id' => 1], ['name' => 'admin']);
    $staffRole = Role::firstOrCreate(['id' => 2], ['name' => 'staff']);

    $admin = User::create([
        'name' => 'Archive Admin',
        'email' => 'archive-admin@test.com',
        'password' => Hash::make('password'),
        'role_id' => $adminRole->id,
        'status' => 'active',
    ]);

    $staff = User::create([
        'name' => 'Archive Staff',
        'email' => 'archive-staff@test.com',
        'password' => Hash::make('password'),
        'role_id' => $staffRole->id,
        'status' => 'active',
    ]);

    return [$admin, $staff];
}

function seedArchiveFixtures(User $admin): array
{
    $driver = Driver::create([
        'driver_id' => 'DRV-2026-0001',
        'driver_id_number' => 'DID-001',
        'toda_association' => 'SORSOGON-TODA',
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'address' => 'Piot, Sorsogon City',
        'contact_number' => '09171234567',
        'license_number' => 'LIC-ARC-001',
        'status' => 'active',
    ]);

    $operator = Operator::create([
        'operator_id' => 'OPR-2026-0001',
        'toda_association' => 'SORSOGON-TODA',
        'first_name' => 'Emilio',
        'last_name' => 'Aguinaldo',
        'address' => 'Bacon, Sorsogon City',
        'contact_number' => '09181234567',
        'email' => 'emilio-arc@test.com',
        'status' => 'active',
    ]);

    $vehicle = Vehicle::create([
        'vehicle_id' => 'VEH-2026-0001',
        'plate_number' => 'ARC-100',
        'franchise_number' => 'FR-2026-0001',
        'lto_number' => 'LTO-ARC-1',
        'make' => 'Honda',
        'model' => 'TMX 125',
        'color' => 'Red',
        'status' => 'active',
        'driver_id' => $driver->id,
        'operator_id' => $operator->id,
    ]);

    $franchise = Franchise::create([
        'franchise_number' => 'FR-2026-0001',
        'operator_id' => $operator->id,
        'vehicle_id' => $vehicle->id,
        'franchise_date' => now()->subYear()->toDateString(),
        'expiration_date' => now()->addYear()->toDateString(),
        'status' => 'active',
        'processed_by' => $admin->id,
    ]);

    FranchiseRenewal::create([
        'franchise_id' => $franchise->id,
        'previous_expiration_date' => now()->subYear()->toDateString(),
        'new_expiration_date' => now()->addYear()->toDateString(),
        'renewal_date' => now()->toDateString(),
        'reference_number' => 'REF-ARC-1',
        'processed_by' => $admin->id,
    ]);

    return compact('driver', 'operator', 'vehicle', 'franchise');
}

test('both admin and staff see archive buttons instead of delete buttons on management pages', function () {
    [$admin, $staff] = seedArchiveUsers();
    seedArchiveFixtures($admin);

    foreach ([$admin, $staff] as $user) {
        $this->actingAs($user)->get('/drivers')->assertStatus(200)->assertSee('Archive')->assertDontSee('Confirm Delete');
        $this->actingAs($user)->get('/operators')->assertStatus(200)->assertSee('Archive')->assertDontSee('Confirm Delete');
        $this->actingAs($user)->get('/vehicles')->assertStatus(200)->assertSee('Archive')->assertDontSee('Confirm Delete');
        $this->actingAs($user)->get('/franchises')->assertStatus(200)->assertSee('Archive')->assertDontSee('Confirm Delete');
    }
});

test('admin can archive and restore driver, operator, vehicle, and franchise preserving relationships', function () {
    [$admin] = seedArchiveUsers();
    $fixtures = seedArchiveFixtures($admin);

    $this->actingAs($admin)->delete("/drivers/{$fixtures['driver']->id}")->assertRedirect('/drivers');
    $this->actingAs($admin)->delete("/operators/{$fixtures['operator']->id}")->assertRedirect('/operators');
    $this->actingAs($admin)->delete("/vehicles/{$fixtures['vehicle']->id}")->assertRedirect('/vehicles');
    $this->actingAs($admin)->delete("/franchises/{$fixtures['franchise']->id}")->assertRedirect('/franchises');

    // Removed from active lists
    $this->actingAs($admin)->get('/drivers')->assertDontSee('DRV-2026-0001');
    $this->actingAs($admin)->get('/operators')->assertDontSee('OPR-2026-0001');
    $this->actingAs($admin)->get('/vehicles')->assertDontSee('VEH-2026-0001');
    $this->actingAs($admin)->get('/franchises')->assertDontSee('FR-2026-0001');

    // Visible in Archived Data across tabs & search
    $this->actingAs($admin)->get('/archived-data')
        ->assertStatus(200)
        ->assertSee('DRV-2026-0001')
        ->assertSee('OPR-2026-0001')
        ->assertSee('VEH-2026-0001')
        ->assertSee('FR-2026-0001')
        ->assertSee('Restore')
        ->assertSee('Permanently Delete');

    $this->actingAs($admin)->get('/archived-data?tab=drivers&search=Dela')->assertSee('DRV-2026-0001')->assertDontSee('OPR-2026-0001');
    $this->actingAs($admin)->get('/archived-data?tab=operators')->assertSee('OPR-2026-0001')->assertDontSee('DRV-2026-0001');
    $this->actingAs($admin)->get('/archived-data?tab=vehicles')->assertSee('VEH-2026-0001');
    $this->actingAs($admin)->get('/archived-data?tab=franchises')->assertSee('FR-2026-0001');

    // Restore all 4 records
    $this->actingAs($admin)->patch("/archived-data/driver/{$fixtures['driver']->id}/restore")->assertRedirect();
    $this->actingAs($admin)->patch("/archived-data/operator/{$fixtures['operator']->id}/restore")->assertRedirect();
    $this->actingAs($admin)->patch("/archived-data/vehicle/{$fixtures['vehicle']->id}/restore")->assertRedirect();
    $this->actingAs($admin)->patch("/archived-data/franchise/{$fixtures['franchise']->id}/restore")->assertRedirect();

    $this->actingAs($admin)->get('/drivers')->assertSee('DRV-2026-0001');
    $this->actingAs($admin)->get('/operators')->assertSee('OPR-2026-0001');
    $this->actingAs($admin)->get('/vehicles')->assertSee('VEH-2026-0001');
    $this->actingAs($admin)->get('/franchises')->assertSee('FR-2026-0001');

    // Verify relationships preserved
    $restoredFranchise = $fixtures['franchise']->fresh(['operator', 'vehicle.driver', 'renewals']);
    expect($restoredFranchise->operator->id)->toBe($fixtures['operator']->id);
    expect($restoredFranchise->vehicle->id)->toBe($fixtures['vehicle']->id);
    expect($restoredFranchise->vehicle->driver->id)->toBe($fixtures['driver']->id);
    expect($restoredFranchise->renewals)->toHaveCount(1);
});

test('staff can archive and restore records but cannot permanently delete archived records', function () {
    [$admin, $staff] = seedArchiveUsers();
    $fixtures = seedArchiveFixtures($admin);

    // Staff archives Driver and Franchise
    $this->actingAs($staff)->delete("/drivers/{$fixtures['driver']->id}")->assertRedirect('/drivers');
    $this->actingAs($staff)->delete("/franchises/{$fixtures['franchise']->id}")->assertRedirect('/franchises');

    // Staff sees Restore button ONLY (no Permanent Delete button or modal)
    $this->actingAs($staff)->get('/archived-data')
        ->assertStatus(200)
        ->assertSee('DRV-2026-0001')
        ->assertSee('FR-2026-0001')
        ->assertSee('Restore')
        ->assertDontSee('Permanently Delete')
        ->assertDontSee('force-delete');

    // Staff attempting direct HTTP DELETE to permanent delete endpoint is blocked with 403
    $this->actingAs($staff)
        ->delete("/archived-data/driver/{$fixtures['driver']->id}/force-delete")
        ->assertStatus(403);

    $this->actingAs($staff)
        ->delete("/archived-data/franchise/{$fixtures['franchise']->id}/force-delete")
        ->assertStatus(403);

    expect(Driver::onlyTrashed()->find($fixtures['driver']->id))->not->toBeNull();
    expect(Franchise::onlyTrashed()->find($fixtures['franchise']->id))->not->toBeNull();

    // Staff can restore archived records
    $this->actingAs($staff)->patch("/archived-data/driver/{$fixtures['driver']->id}/restore")->assertRedirect();
    $this->actingAs($staff)->patch("/archived-data/franchise/{$fixtures['franchise']->id}/restore")->assertRedirect();

    expect(Driver::find($fixtures['driver']->id))->not->toBeNull();
    expect(Franchise::find($fixtures['franchise']->id))->not->toBeNull();
});

test('admin can permanently delete archived records and cannot accidentally force delete active records', function () {
    [$admin] = seedArchiveUsers();
    $fixtures = seedArchiveFixtures($admin);

    // Attempting to force-delete an ACTIVE record must return 404
    $this->actingAs($admin)
        ->delete("/archived-data/driver/{$fixtures['driver']->id}/force-delete")
        ->assertStatus(404);

    // Archive all 4
    $fixtures['franchise']->delete();
    $fixtures['vehicle']->delete();
    $fixtures['operator']->delete();
    $fixtures['driver']->delete();

    // Permanently delete in dependency order (franchise -> vehicle -> operator -> driver)
    $this->actingAs($admin)->delete("/archived-data/franchise/{$fixtures['franchise']->id}/force-delete")->assertRedirect();
    $this->actingAs($admin)->delete("/archived-data/vehicle/{$fixtures['vehicle']->id}/force-delete")->assertRedirect();
    $this->actingAs($admin)->delete("/archived-data/operator/{$fixtures['operator']->id}/force-delete")->assertRedirect();
    $this->actingAs($admin)->delete("/archived-data/driver/{$fixtures['driver']->id}/force-delete")->assertRedirect();

    expect(Franchise::withTrashed()->find($fixtures['franchise']->id))->toBeNull();
    expect(Vehicle::withTrashed()->find($fixtures['vehicle']->id))->toBeNull();
    expect(Operator::withTrashed()->find($fixtures['operator']->id))->toBeNull();
    expect(Driver::withTrashed()->find($fixtures['driver']->id))->toBeNull();
});

test('permanent deletion of archived operator or vehicle is blocked if linked franchises or mtop records exist', function () {
    [$admin] = seedArchiveUsers();
    $fixtures = seedArchiveFixtures($admin);

    MtopApplication::create([
        'application_number' => 'MTOP-APP-ARC-1',
        'operator_id' => $fixtures['operator']->id,
        'driver_id' => $fixtures['driver']->id,
        'vehicle_id' => $fixtures['vehicle']->id,
        'franchise_id' => $fixtures['franchise']->id,
        'operator_name' => 'Emilio Aguinaldo',
        'operator_address' => 'Bacon',
        'operator_contact_number' => '09181234567',
        'driver_name' => 'Juan Dela Cruz',
        'plate_number' => 'ARC-100',
        'franchise_number' => 'FR-2026-0001',
        'mtop_number' => 'MTOP-ARC-1',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->toDateString(),
        'expiration_date' => now()->addYear()->toDateString(),
        'application_type' => 'new',
        'status' => 'pending',
        'submitted_by' => $admin->id,
    ]);

    $fixtures['operator']->delete();
    $fixtures['vehicle']->delete();

    $this->actingAs($admin)
        ->delete("/archived-data/operator/{$fixtures['operator']->id}/force-delete")
        ->assertSessionHas('error');

    $this->actingAs($admin)
        ->delete("/archived-data/vehicle/{$fixtures['vehicle']->id}/force-delete")
        ->assertSessionHas('error');

    expect(Operator::withTrashed()->find($fixtures['operator']->id))->not->toBeNull();
    expect(Vehicle::withTrashed()->find($fixtures['vehicle']->id))->not->toBeNull();
});

test('creating new records after archiving generates unique sequential IDs without collision', function () {
    [$admin] = seedArchiveUsers();
    $fixtures = seedArchiveFixtures($admin);

    // Archive DRV-2026-0001 and OPR-2026-0001
    $fixtures['driver']->delete();
    $fixtures['operator']->delete();

    $this->actingAs($admin)->post('/drivers', [
        'driver_id_number' => 'DID-002',
        'toda_association' => 'SORSOGON-TODA',
        'first_name' => 'Pedro',
        'last_name' => 'Penduko',
        'address' => 'Salog',
        'contact_number' => '09179990001',
        'license_number' => 'LIC-ARC-002',
        'status' => 'active',
    ])->assertRedirect('/drivers');

    $this->actingAs($admin)->post('/operators', [
        'toda_association' => 'SORSOGON-TODA',
        'first_name' => 'Manuel',
        'last_name' => 'Quezon',
        'address' => 'Pangpang',
        'contact_number' => '09179990002',
        'status' => 'active',
    ])->assertRedirect('/operators');

    expect(Driver::where('driver_id', 'DRV-2026-0002')->exists())->toBeTrue();
    expect(Operator::where('operator_id', 'OPR-2026-0002')->exists())->toBeTrue();
});
