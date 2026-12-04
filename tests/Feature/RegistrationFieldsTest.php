<?php

use App\Models\User;
use App\Models\Role;
use App\Models\Driver;
use App\Models\Operator;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminRole = Role::create(['id' => 1, 'name' => 'admin']);
    $this->staffRole = Role::create(['id' => 2, 'name' => 'staff']);

    $this->adminUser = User::create([
        'name' => 'Admin User',
        'email' => 'admin@test.com',
        'password' => bcrypt('password'),
        'role_id' => $this->adminRole->id,
    ]);

    $this->staffUser = User::create([
        'name' => 'Staff User',
        'email' => 'staff@test.com',
        'password' => bcrypt('password'),
        'role_id' => $this->staffRole->id,
    ]);
});

// ==========================================
// 1. DRIVER REGISTRATION TESTS
// ==========================================

test('driver create form displays driver_id_number and toda_association fields', function () {
    $response = $this->actingAs($this->staffUser)
        ->get(route('drivers.create'));

    $response->assertStatus(200);
    $response->assertSee("Driver's ID Number", false);
    $response->assertSee("Driver's TODA Association", false);
    $response->assertSee('name="driver_id_number"', false);
    $response->assertSee('name="toda_association"', false);
});

test('driver store requires driver_id_number and toda_association', function () {
    $response = $this->actingAs($this->staffUser)
        ->post(route('drivers.store'), [
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'address' => 'Sorsogon City',
            'contact_number' => '09123456789',
            'license_number' => 'N01-12-345678',
            'status' => 'active',
        ]);

    $response->assertSessionHasErrors(['driver_id_number', 'toda_association']);
});

test('driver can be successfully registered with driver_id_number and toda_association', function () {
    $driverData = [
        'driver_id_number' => 'DRV-ID-9999',
        'toda_association' => 'Sorsogon Central TODA',
        'first_name' => 'Juan',
        'middle_name' => 'Reyes',
        'last_name' => 'Dela Cruz',
        'address' => 'Piot, Sorsogon City',
        'contact_number' => '09123456789',
        'license_number' => 'N01-12-345678',
        'license_expiration' => now()->addYear()->toDateString(),
        'status' => 'active',
    ];

    $response = $this->actingAs($this->staffUser)
        ->post(route('drivers.store'), $driverData);

    $response->assertRedirect(route('drivers.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('drivers', [
        'driver_id_number' => 'DRV-ID-9999',
        'toda_association' => 'Sorsogon Central TODA',
        'first_name' => 'Juan',
        'license_number' => 'N01-12-345678',
    ]);
});

test('driver show page displays driver_id_number and toda_association', function () {
    $driver = Driver::create([
        'driver_id' => 'DRV-2026-0001',
        'driver_id_number' => 'DRV-ID-5555',
        'toda_association' => 'Bacon District TODA',
        'first_name' => 'Pedro',
        'last_name' => 'Penduko',
        'address' => 'Bibincahan, Sorsogon City',
        'contact_number' => '09223456789',
        'license_number' => 'N02-23-456789',
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->staffUser)
        ->get(route('drivers.show', $driver->id));

    $response->assertStatus(200);
    $response->assertSee('DRV-ID-5555');
    $response->assertSee('Bacon District TODA');
});

test('driver edit page displays and updates driver_id_number and toda_association', function () {
    $driver = Driver::create([
        'driver_id' => 'DRV-2026-0001',
        'driver_id_number' => 'DRV-ID-1111',
        'toda_association' => 'Old TODA Association',
        'first_name' => 'Pedro',
        'last_name' => 'Penduko',
        'address' => 'Bibincahan, Sorsogon City',
        'contact_number' => '09223456789',
        'license_number' => 'N02-23-456789',
        'status' => 'active',
    ]);

    $editResponse = $this->actingAs($this->staffUser)
        ->get(route('drivers.edit', $driver->id));

    $editResponse->assertStatus(200);
    $editResponse->assertSee('DRV-ID-1111');
    $editResponse->assertSee('Old TODA Association');

    $updateResponse = $this->actingAs($this->staffUser)
        ->put(route('drivers.update', $driver->id), [
            'driver_id_number' => 'DRV-ID-2222',
            'toda_association' => 'Updated Metro TODA',
            'first_name' => 'Pedro',
            'last_name' => 'Penduko',
            'address' => 'Bibincahan, Sorsogon City',
            'contact_number' => '09223456789',
            'license_number' => 'N02-23-456789',
            'status' => 'active',
        ]);

    $updateResponse->assertRedirect(route('drivers.index'));
    $updateResponse->assertSessionHas('success');

    $driver->refresh();
    expect($driver->driver_id_number)->toBe('DRV-ID-2222');
    expect($driver->toda_association)->toBe('Updated Metro TODA');
});

test('driver index page lists driver_id_number and toda_association, and search filter works', function () {
    Driver::create([
        'driver_id' => 'DRV-2026-0001',
        'driver_id_number' => 'UNIQUE-DRV-ID-123',
        'toda_association' => 'Alpha TODA Group',
        'first_name' => 'DriverOne',
        'last_name' => 'SurnameOne',
        'address' => 'Address 1',
        'contact_number' => '09111111111',
        'license_number' => 'LIC-111',
        'status' => 'active',
    ]);

    Driver::create([
        'driver_id' => 'DRV-2026-0002',
        'driver_id_number' => 'OTHER-DRV-ID-456',
        'toda_association' => 'Beta TODA Group',
        'first_name' => 'DriverTwo',
        'last_name' => 'SurnameTwo',
        'address' => 'Address 2',
        'contact_number' => '09222222222',
        'license_number' => 'LIC-222',
        'status' => 'active',
    ]);

    $indexResponse = $this->actingAs($this->staffUser)
        ->get(route('drivers.index'));

    $indexResponse->assertStatus(200);
    $indexResponse->assertSee('UNIQUE-DRV-ID-123');
    $indexResponse->assertSee('Alpha TODA Group');
    $indexResponse->assertSee('OTHER-DRV-ID-456');
    $indexResponse->assertSee('Beta TODA Group');

    // Search by driver_id_number
    $searchResponse1 = $this->actingAs($this->staffUser)
        ->get(route('drivers.index', ['search' => 'UNIQUE-DRV-ID-123']));
    $searchResponse1->assertSee('UNIQUE-DRV-ID-123');
    $searchResponse1->assertDontSee('OTHER-DRV-ID-456');

    // Search by toda_association
    $searchResponse2 = $this->actingAs($this->staffUser)
        ->get(route('drivers.index', ['search' => 'Beta TODA']));
    $searchResponse2->assertSee('Beta TODA Group');
    $searchResponse2->assertDontSee('Alpha TODA Group');
});

// ==========================================
// 2. OPERATOR REGISTRATION TESTS
// ==========================================

test('operator create form displays toda_association field and NOT driver_id_number', function () {
    $response = $this->actingAs($this->staffUser)
        ->get(route('operators.create'));

    $response->assertStatus(200);
    $response->assertSee("Operator's TODA Association", false);
    $response->assertSee('name="toda_association"', false);
    $response->assertDontSee('name="driver_id_number"', false);
});

test('operator store requires toda_association', function () {
    $response = $this->actingAs($this->staffUser)
        ->post(route('operators.store'), [
            'first_name' => 'Emilio',
            'last_name' => 'Aguinaldo',
            'address' => 'Bacon, Sorsogon City',
            'contact_number' => '09171234567',
            'status' => 'active',
        ]);

    $response->assertSessionHasErrors(['toda_association']);
});

test('operator can be successfully registered with toda_association', function () {
    $operatorData = [
        'toda_association' => 'Bacon Coastal TODA',
        'first_name' => 'Emilio',
        'middle_name' => 'Famy',
        'last_name' => 'Aguinaldo',
        'address' => 'Bacon, Sorsogon City',
        'contact_number' => '09171234567',
        'email' => 'emilio@gmail.com',
        'status' => 'active',
    ];

    $response = $this->actingAs($this->staffUser)
        ->post(route('operators.store'), $operatorData);

    $response->assertRedirect(route('operators.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('operators', [
        'toda_association' => 'Bacon Coastal TODA',
        'first_name' => 'Emilio',
        'email' => 'emilio@gmail.com',
    ]);
});

test('operator show page displays toda_association', function () {
    $operator = Operator::create([
        'operator_id' => 'OPR-2026-0001',
        'toda_association' => 'Metro Sorsogon TODA',
        'first_name' => 'Manuel',
        'last_name' => 'Quezon',
        'address' => 'Pangpang, Sorsogon City',
        'contact_number' => '09181234567',
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->staffUser)
        ->get(route('operators.show', $operator->id));

    $response->assertStatus(200);
    $response->assertSee('Metro Sorsogon TODA');
});

test('operator edit page displays and updates toda_association', function () {
    $operator = Operator::create([
        'operator_id' => 'OPR-2026-0001',
        'toda_association' => 'Old Operator Association',
        'first_name' => 'Manuel',
        'last_name' => 'Quezon',
        'address' => 'Pangpang, Sorsogon City',
        'contact_number' => '09181234567',
        'status' => 'active',
    ]);

    $editResponse = $this->actingAs($this->staffUser)
        ->get(route('operators.edit', $operator->id));

    $editResponse->assertStatus(200);
    $editResponse->assertSee('Old Operator Association');

    $updateResponse = $this->actingAs($this->staffUser)
        ->put(route('operators.update', $operator->id), [
            'toda_association' => 'New Highland TODA',
            'first_name' => 'Manuel',
            'last_name' => 'Quezon',
            'address' => 'Pangpang, Sorsogon City',
            'contact_number' => '09181234567',
            'status' => 'active',
        ]);

    $updateResponse->assertRedirect(route('operators.index'));
    $updateResponse->assertSessionHas('success');

    $operator->refresh();
    expect($operator->toda_association)->toBe('New Highland TODA');
});

test('operator index page lists toda_association and search filter works', function () {
    Operator::create([
        'operator_id' => 'OPR-2026-0001',
        'toda_association' => 'Cabid-an Association',
        'first_name' => 'OpOne',
        'last_name' => 'SurOne',
        'address' => 'Address 1',
        'contact_number' => '09111111111',
        'status' => 'active',
    ]);

    Operator::create([
        'operator_id' => 'OPR-2026-0002',
        'toda_association' => 'Talisan Association',
        'first_name' => 'OpTwo',
        'last_name' => 'SurTwo',
        'address' => 'Address 2',
        'contact_number' => '09222222222',
        'status' => 'active',
    ]);

    $indexResponse = $this->actingAs($this->staffUser)
        ->get(route('operators.index'));

    $indexResponse->assertStatus(200);
    $indexResponse->assertSee('Cabid-an Association');
    $indexResponse->assertSee('Talisan Association');

    $searchResponse = $this->actingAs($this->staffUser)
        ->get(route('operators.index', ['search' => 'Cabid-an']));
    $searchResponse->assertSee('Cabid-an Association');
    $searchResponse->assertDontSee('Talisan Association');
});

// ==========================================
// 3. VEHICLE REGISTRATION TESTS
// ==========================================

test('vehicle create form displays franchise_number and lto_number fields', function () {
    $response = $this->actingAs($this->staffUser)
        ->get(route('vehicles.create'));

    $response->assertStatus(200);
    $response->assertSee('Franchise Number');
    $response->assertSee('LTO Number');
    $response->assertSee('name="franchise_number"', false);
    $response->assertSee('name="lto_number"', false);
});

test('vehicle store requires franchise_number and lto_number', function () {
    $response = $this->actingAs($this->staffUser)
        ->post(route('vehicles.store'), [
            'plate_number' => 'XYZ-987',
            'status' => 'active',
        ]);

    $response->assertSessionHasErrors(['franchise_number', 'lto_number']);
});

test('vehicle can be successfully registered with franchise_number and lto_number', function () {
    $vehicleData = [
        'plate_number' => '999-XYZ',
        'franchise_number' => 'FR-2026-999',
        'lto_number' => 'LTO-888-777',
        'make' => 'Kawasaki',
        'model' => 'Barako 175',
        'color' => 'Black',
        'motor_number' => 'ENG-11111',
        'chassis_number' => 'CHA-22222',
        'vehicle_type' => 'Tricycle',
        'status' => 'active',
    ];

    $response = $this->actingAs($this->staffUser)
        ->post(route('vehicles.store'), $vehicleData);

    $response->assertRedirect(route('vehicles.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('vehicles', [
        'plate_number' => '999-XYZ',
        'franchise_number' => 'FR-2026-999',
        'lto_number' => 'LTO-888-777',
    ]);
});

test('vehicle show page displays franchise_number and lto_number', function () {
    $vehicle = Vehicle::create([
        'vehicle_id' => 'VEH-2026-0001',
        'plate_number' => '321-CBA',
        'franchise_number' => 'FR-SHOW-001',
        'lto_number' => 'LTO-SHOW-002',
        'make' => 'Honda',
        'model' => 'TMX 125',
        'status' => 'active',
    ]);

    $response = $this->actingAs($this->staffUser)
        ->get(route('vehicles.show', $vehicle->id));

    $response->assertStatus(200);
    $response->assertSee('FR-SHOW-001');
    $response->assertSee('LTO-SHOW-002');
});

test('vehicle edit page displays and updates franchise_number and lto_number', function () {
    $vehicle = Vehicle::create([
        'vehicle_id' => 'VEH-2026-0001',
        'plate_number' => '321-CBA',
        'franchise_number' => 'FR-ORIG-001',
        'lto_number' => 'LTO-ORIG-002',
        'make' => 'Honda',
        'model' => 'TMX 125',
        'status' => 'active',
    ]);

    $editResponse = $this->actingAs($this->staffUser)
        ->get(route('vehicles.edit', $vehicle->id));

    $editResponse->assertStatus(200);
    $editResponse->assertSee('FR-ORIG-001');
    $editResponse->assertSee('LTO-ORIG-002');

    $updateResponse = $this->actingAs($this->staffUser)
        ->put(route('vehicles.update', $vehicle->id), [
            'plate_number' => '321-CBA',
            'franchise_number' => 'FR-UPDATED-999',
            'lto_number' => 'LTO-UPDATED-888',
            'make' => 'Honda',
            'model' => 'TMX 125',
            'status' => 'active',
        ]);

    $updateResponse->assertRedirect(route('vehicles.index'));
    $updateResponse->assertSessionHas('success');

    $vehicle->refresh();
    expect($vehicle->franchise_number)->toBe('FR-UPDATED-999');
    expect($vehicle->lto_number)->toBe('LTO-UPDATED-888');
});

test('vehicle index page lists franchise_number and lto_number and search filter works', function () {
    Vehicle::create([
        'vehicle_id' => 'VEH-2026-0001',
        'plate_number' => 'PLT-111',
        'franchise_number' => 'FR-SEARCH-ALPHA',
        'lto_number' => 'LTO-SEARCH-ONE',
        'make' => 'Honda',
        'status' => 'active',
    ]);

    Vehicle::create([
        'vehicle_id' => 'VEH-2026-0002',
        'plate_number' => 'PLT-222',
        'franchise_number' => 'FR-SEARCH-BETA',
        'lto_number' => 'LTO-SEARCH-TWO',
        'make' => 'Kawasaki',
        'status' => 'active',
    ]);

    $indexResponse = $this->actingAs($this->staffUser)
        ->get(route('vehicles.index'));

    $indexResponse->assertStatus(200);
    $indexResponse->assertSee('FR-SEARCH-ALPHA');
    $indexResponse->assertSee('LTO-SEARCH-ONE');
    $indexResponse->assertSee('FR-SEARCH-BETA');
    $indexResponse->assertSee('LTO-SEARCH-TWO');

    // Search by franchise_number
    $searchResponse1 = $this->actingAs($this->staffUser)
        ->get(route('vehicles.index', ['search' => 'SEARCH-ALPHA']));
    $searchResponse1->assertSee('FR-SEARCH-ALPHA');
    $searchResponse1->assertDontSee('FR-SEARCH-BETA');

    // Search by lto_number
    $searchResponse2 = $this->actingAs($this->staffUser)
        ->get(route('vehicles.index', ['search' => 'SEARCH-TWO']));
    $searchResponse2->assertSee('LTO-SEARCH-TWO');
    $searchResponse2->assertDontSee('LTO-SEARCH-ONE');
});

// ==========================================
// 4. EXISTING RECORDS SAFETY TEST
// ==========================================

test('existing records with null new fields render without breaking', function () {
    // Driver with null driver_id_number and toda_association
    $legacyDriver = Driver::create([
        'driver_id' => 'DRV-LEGACY-001',
        'first_name' => 'Legacy',
        'last_name' => 'Driver',
        'address' => 'Legacy Street',
        'contact_number' => '09000000000',
        'license_number' => 'LIC-LEGACY-001',
        'status' => 'active',
    ]);

    // Operator with null toda_association
    $legacyOperator = Operator::create([
        'operator_id' => 'OPR-LEGACY-001',
        'first_name' => 'Legacy',
        'last_name' => 'Operator',
        'address' => 'Legacy Avenue',
        'contact_number' => '09000000001',
        'status' => 'active',
    ]);

    // Vehicle with null franchise_number and lto_number
    $legacyVehicle = Vehicle::create([
        'vehicle_id' => 'VEH-LEGACY-001',
        'plate_number' => 'LEG-001',
        'status' => 'active',
        'driver_id' => $legacyDriver->id,
        'operator_id' => $legacyOperator->id,
    ]);

    // Check Driver pages
    $this->actingAs($this->staffUser)
        ->get(route('drivers.index'))
        ->assertStatus(200)
        ->assertSee('DRV-LEGACY-001');

    $this->actingAs($this->staffUser)
        ->get(route('drivers.show', $legacyDriver->id))
        ->assertStatus(200)
        ->assertSee('DRV-LEGACY-001');

    $this->actingAs($this->staffUser)
        ->get(route('drivers.edit', $legacyDriver->id))
        ->assertStatus(200);

    // Check Operator pages
    $this->actingAs($this->staffUser)
        ->get(route('operators.index'))
        ->assertStatus(200)
        ->assertSee('OPR-LEGACY-001');

    $this->actingAs($this->staffUser)
        ->get(route('operators.show', $legacyOperator->id))
        ->assertStatus(200)
        ->assertSee('OPR-LEGACY-001');

    $this->actingAs($this->staffUser)
        ->get(route('operators.edit', $legacyOperator->id))
        ->assertStatus(200);

    // Check Vehicle pages
    $this->actingAs($this->staffUser)
        ->get(route('vehicles.index'))
        ->assertStatus(200)
        ->assertSee('LEG-001');

    $this->actingAs($this->staffUser)
        ->get(route('vehicles.show', $legacyVehicle->id))
        ->assertStatus(200)
        ->assertSee('LEG-001');

    $this->actingAs($this->staffUser)
        ->get(route('vehicles.edit', $legacyVehicle->id))
        ->assertStatus(200);
});
