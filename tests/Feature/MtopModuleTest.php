<?php

use App\Models\Driver;
use App\Models\Franchise;
use App\Models\MtopApplication;
use App\Models\MtopDocument;
use App\Models\MtopPermit;
use App\Models\Operator;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->adminRole = Role::create(['id' => 1, 'name' => 'admin']);
    $this->staffRole = Role::create(['id' => 2, 'name' => 'staff']);

    $this->adminUser = User::create([
        'name' => 'Admin Officer',
        'email' => 'admin@toda.test',
        'password' => bcrypt('password'),
        'role_id' => $this->adminRole->id,
    ]);

    $this->staffUser = User::create([
        'name' => 'Staff Clerk',
        'email' => 'staff@toda.test',
        'password' => bcrypt('password'),
        'role_id' => $this->staffRole->id,
    ]);

    $this->operator = Operator::create([
        'operator_id' => 'OPR-2026-0001',
        'toda_association' => 'Central Sorsogon TODA',
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'address' => 'Brgy. Bibincahan, Sorsogon City',
        'contact_number' => '09171234567',
        'status' => 'active',
    ]);

    $this->driver = Driver::create([
        'driver_id' => 'DRV-2026-0001',
        'driver_id_number' => 'DRV-ID-001',
        'toda_association' => 'Central Sorsogon TODA',
        'first_name' => 'Pedro',
        'last_name' => 'Penduko',
        'address' => 'Brgy. Balogo, Sorsogon City',
        'contact_number' => '09181112222',
        'license_number' => 'N01-12-345678',
        'status' => 'active',
    ]);

    $this->vehicle = Vehicle::create([
        'vehicle_id' => 'VEH-2026-0001',
        'plate_number' => 'SOR-1234',
        'franchise_number' => 'FR-2026-0001',
        'lto_number' => 'LTO-2026-0001',
        'make' => 'Kawasaki',
        'model' => 'Barako 175',
        'motor_number' => 'ENG-112233',
        'chassis_number' => 'CHS-445566',
        'status' => 'active',
        'driver_id' => $this->driver->id,
        'operator_id' => $this->operator->id,
    ]);

    $this->franchise = Franchise::create([
        'franchise_number' => 'FR-2026-0001',
        'operator_id' => $this->operator->id,
        'vehicle_id' => $this->vehicle->id,
        'franchise_date' => now()->subMonth(),
        'expiration_date' => now()->addMonths(11),
        'status' => 'active',
        'processed_by' => $this->adminUser->id,
    ]);
});

function validMtopPayload($context, array $overrides = []): array
{
    return array_merge([
        'operator_id' => $context->operator->id,
        'driver_id' => $context->driver->id,
        'vehicle_id' => $context->vehicle->id,
        'franchise_id' => $context->franchise->id,
        'is_operator_driver' => 0,

        'operator_name' => 'Juan Dela Cruz',
        'operator_birthdate' => '1985-05-15',
        'operator_gender' => 'Male',
        'operator_address' => 'Brgy. Bibincahan, Sorsogon City',
        'operator_barangay' => 'Bibincahan',
        'operator_contact_number' => '09171234567',
        'toda_association' => 'Central Sorsogon TODA',

        'driver_name' => 'Pedro Penduko',
        'driver_license_number' => 'N01-12-345678',
        'driver_contact_number' => '09181112222',
        'driver_address' => 'Brgy. Balogo, Sorsogon City',

        'plate_number' => 'SOR-1234',
        'body_number' => 'BDY-101',
        'make_model' => 'Kawasaki Barako 175',
        'year_model' => '2024',
        'engine_number' => 'ENG-112233',
        'chassis_number' => 'CHS-445566',
        'or_number' => 'OR-9001',
        'cr_number' => 'CR-8001',
        'insurance_expiration' => now()->addYear()->toDateString(),

        'franchise_number' => 'FR-2026-0001',
        'mtop_number' => 'MTOP-2026-0001',
        'operating_zone' => 'Zone 1 - Central District',
        'date_issued' => now()->toDateString(),
        'expiration_date' => now()->addYear()->toDateString(),
        'application_type' => 'new',

        'certificate_of_roadworthiness' => UploadedFile::fake()->create('roadworthy.pdf', 200, 'application/pdf'),
        'certificate_of_franchise' => UploadedFile::fake()->create('franchise.pdf', 200, 'application/pdf'),
    ], $overrides);
}

test('admin sidebar displays MTOP menu item and staff sidebar hides it', function () {
    $this->actingAs($this->adminUser)
        ->get(route('admin.dashboard'))
        ->assertStatus(200)
        ->assertSee('MTOP Application and Registration');

    $this->actingAs($this->staffUser)
        ->get(route('staff.dashboard'))
        ->assertStatus(200)
        ->assertDontSee('MTOP Application and Registration');
});

test('staff cannot access any MTOP pages, routes, or administrative actions', function () {
    $app = MtopApplication::create([
        'application_number' => 'MTOP-APP-2026-0001',
        'operator_id' => $this->operator->id,
        'driver_id' => $this->driver->id,
        'vehicle_id' => $this->vehicle->id,
        'franchise_id' => $this->franchise->id,
        'operator_name' => 'Juan Dela Cruz',
        'operator_address' => 'Brgy. Bibincahan',
        'operator_contact_number' => '09171234567',
        'driver_name' => 'Pedro Penduko',
        'plate_number' => 'SOR-1234',
        'franchise_number' => 'FR-2026-0001',
        'mtop_number' => 'MTOP-2026-0001',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->toDateString(),
        'expiration_date' => now()->addYear()->toDateString(),
        'application_type' => 'new',
        'status' => 'pending',
    ]);

    $doc = MtopDocument::create([
        'mtop_application_id' => $app->id,
        'document_type' => 'certificate_of_roadworthiness',
        'original_name' => 'road.pdf',
        'file_path' => 'mtop_documents/1/road.pdf',
        'mime_type' => 'application/pdf',
        'file_size' => 1024,
    ]);

    $this->actingAs($this->staffUser)->get(route('mtop.index'))->assertStatus(403);
    $this->actingAs($this->staffUser)->get(route('mtop.create'))->assertStatus(403);
    $this->actingAs($this->staffUser)->post(route('mtop.store'), validMtopPayload($this))->assertStatus(403);
    $this->actingAs($this->staffUser)->get(route('mtop.show', $app->id))->assertStatus(403);
    $this->actingAs($this->staffUser)->get(route('mtop.edit', $app->id))->assertStatus(403);
    $this->actingAs($this->staffUser)->put(route('mtop.update', $app->id), [])->assertStatus(403);
    $this->actingAs($this->staffUser)->post(route('mtop.approve', $app->id))->assertStatus(403);
    $this->actingAs($this->staffUser)->post(route('mtop.reject', $app->id), ['review_remarks' => 'No'])->assertStatus(403);
    $this->actingAs($this->staffUser)->get(route('mtop.print', $app->id))->assertStatus(403);
    $this->actingAs($this->staffUser)->get(route('mtop.documents.preview', $doc->id))->assertStatus(403);
    $this->actingAs($this->staffUser)->get(route('mtop.documents.download', $doc->id))->assertStatus(403);
    $this->actingAs($this->staffUser)->patch(route('mtop.documents.verify', $doc->id), ['is_verified' => 1])->assertStatus(403);
    $this->actingAs($this->staffUser)->delete(route('mtop.destroy', $app->id))->assertStatus(403);
});

test('admin creates MTOP application reusing existing records, uploads documents privately, and saves as pending', function () {
    $response = $this->actingAs($this->adminUser)
        ->post(route('mtop.store'), validMtopPayload($this));

    $app = MtopApplication::first();
    expect($app)->not->toBeNull();
    expect($app->status)->toBe('pending');
    expect($app->operator_id)->toBe($this->operator->id);
    expect($app->driver_id)->toBe($this->driver->id);
    expect($app->vehicle_id)->toBe($this->vehicle->id);
    expect($app->franchise_id)->toBe($this->franchise->id);

    $response->assertRedirect(route('mtop.show', $app->id));

    // Existing records were reused (no duplicates created)
    expect(Operator::count())->toBe(1);
    expect(Driver::count())->toBe(1);
    expect(Vehicle::count())->toBe(1);
    expect(Franchise::count())->toBe(1);

    // Supplementary fields enriched safely on existing operator and vehicle
    $this->operator->refresh();
    $this->vehicle->refresh();
    expect($this->operator->barangay)->toBe('Bibincahan');
    expect($this->vehicle->body_number)->toBe('BDY-101');

    // Uploaded documents stored privately and linked
    expect($app->documents()->count())->toBe(2);
    foreach ($app->documents as $doc) {
        Storage::disk('local')->assertExists($doc->file_path);
    }

    // Drivers & Operators show Pending since no currently valid permit exists
    expect($this->operator->fresh()->mtop_summary['status'])->toBe('Pending');
    expect($this->driver->fresh()->mtop_summary['status'])->toBe('Pending');
});

test('admin can indicate operator is also the driver without requiring separate driver_id', function () {
    $payload = validMtopPayload($this, [
        'driver_id' => null,
        'is_operator_driver' => 1,
        'driver_name' => 'Juan Dela Cruz',
        'driver_contact_number' => '09171234567',
        'driver_address' => 'Brgy. Bibincahan, Sorsogon City',
    ]);

    $response = $this->actingAs($this->adminUser)
        ->post(route('mtop.store'), $payload);

    $app = MtopApplication::first();
    $response->assertRedirect(route('mtop.show', $app->id));
    expect($app->is_operator_driver)->toBeTrue();
    expect($app->driver_id)->toBeNull();
    expect($app->driver_name)->toBe('Juan Dela Cruz');
});

test('admin can preview, download, and verify uploaded MTOP documents', function () {
    $this->actingAs($this->adminUser)
        ->post(route('mtop.store'), validMtopPayload($this));

    $app = MtopApplication::first();
    $doc = $app->documents()->where('document_type', 'certificate_of_roadworthiness')->first();

    $this->actingAs($this->adminUser)
        ->get(route('mtop.documents.preview', $doc->id))
        ->assertStatus(200);

    $this->actingAs($this->adminUser)
        ->get(route('mtop.documents.download', $doc->id))
        ->assertStatus(200);

    $this->actingAs($this->adminUser)
        ->patch(route('mtop.documents.verify', $doc->id), ['is_verified' => 1])
        ->assertRedirect();

    $doc->refresh();
    expect($doc->is_verified)->toBeTrue();
    expect($doc->verified_by)->toBe($this->adminUser->id);
});

test('admin approves MTOP application, registers permit in transaction, and synchronizes to drivers and operators', function () {
    $this->actingAs($this->adminUser)
        ->post(route('mtop.store'), validMtopPayload($this));

    $app = MtopApplication::first();

    $this->actingAs($this->adminUser)
        ->post(route('mtop.approve', $app->id), ['review_remarks' => 'Verified complete.'])
        ->assertRedirect(route('mtop.show', $app->id));

    $app->refresh();
    expect($app->status)->toBe('approved');
    expect($app->reviewed_by)->toBe($this->adminUser->id);
    expect($app->permit)->not->toBeNull();
    expect($app->permit->status)->toBe('registered');
    expect($app->permit->mtop_number)->toBe('MTOP-2026-0001');

    // Reflects in Drivers & Operators modules automatically (including Staff read-only view)
    $this->actingAs($this->staffUser)
        ->get(route('drivers.index'))
        ->assertStatus(200)
        ->assertSee('MTOP-2026-0001')
        ->assertSee('Active');

    $this->actingAs($this->staffUser)
        ->get(route('drivers.show', $this->driver->id))
        ->assertStatus(200)
        ->assertSee('MTOP Information')
        ->assertSee('MTOP-2026-0001')
        ->assertSee('Zone 1 - Central District')
        ->assertDontSee('Open in MTOP Module');

    $this->actingAs($this->staffUser)
        ->get(route('operators.index'))
        ->assertStatus(200)
        ->assertSee('MTOP-2026-0001')
        ->assertSee('Active');

    $this->actingAs($this->staffUser)
        ->get(route('operators.show', $this->operator->id))
        ->assertStatus(200)
        ->assertSee('MTOP Information')
        ->assertSee('MTOP-2026-0001')
        ->assertSee('FR-2026-0001');
});

test('MTOP validity status calculates automatically for No MTOP, Expiring Soon, Expired, and Rejected', function () {
    // 1. No MTOP initially
    expect($this->operator->mtop_summary['status'])->toBe('No MTOP');
    expect($this->driver->mtop_summary['status'])->toBe('No MTOP');

    // 2. Rejected when no currently valid permit exists
    $rejectedApp = MtopApplication::create([
        'application_number' => 'MTOP-APP-2026-0001',
        'operator_id' => $this->operator->id,
        'driver_id' => $this->driver->id,
        'vehicle_id' => $this->vehicle->id,
        'franchise_id' => $this->franchise->id,
        'operator_name' => 'Juan Dela Cruz',
        'operator_address' => 'Sorsogon',
        'operator_contact_number' => '09171234567',
        'driver_name' => 'Pedro Penduko',
        'plate_number' => 'SOR-1234',
        'franchise_number' => 'FR-2026-0001',
        'mtop_number' => 'MTOP-2026-0001',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->toDateString(),
        'expiration_date' => now()->addYear()->toDateString(),
        'application_type' => 'new',
        'status' => 'rejected',
        'review_remarks' => 'Incomplete documents',
    ]);

    expect($this->operator->fresh()->mtop_summary['status'])->toBe('Rejected');

    // 3. Approved expiring within 30 days => Expiring Soon
    $expiringApp = MtopApplication::create([
        'application_number' => 'MTOP-APP-2026-0002',
        'operator_id' => $this->operator->id,
        'driver_id' => $this->driver->id,
        'vehicle_id' => $this->vehicle->id,
        'franchise_id' => $this->franchise->id,
        'operator_name' => 'Juan Dela Cruz',
        'operator_address' => 'Sorsogon',
        'operator_contact_number' => '09171234567',
        'driver_name' => 'Pedro Penduko',
        'plate_number' => 'SOR-1234',
        'franchise_number' => 'FR-2026-0001',
        'mtop_number' => 'MTOP-2026-0002',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->subMonths(11)->toDateString(),
        'expiration_date' => now()->addDays(15)->toDateString(),
        'application_type' => 'new',
        'status' => 'approved',
    ]);
    MtopPermit::create([
        'mtop_application_id' => $expiringApp->id,
        'operator_id' => $this->operator->id,
        'driver_id' => $this->driver->id,
        'vehicle_id' => $this->vehicle->id,
        'franchise_id' => $this->franchise->id,
        'mtop_number' => 'MTOP-2026-0002',
        'franchise_number' => 'FR-2026-0001',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->subMonths(11)->toDateString(),
        'expiration_date' => now()->addDays(15)->toDateString(),
        'permit_type' => 'new',
        'status' => 'registered',
    ]);

    expect($this->operator->fresh()->mtop_summary['status'])->toBe('Expiring Soon');
    expect($this->driver->fresh()->mtop_summary['status'])->toBe('Expiring Soon');

    // 4. Past expiration date => Expired automatically
    $expiringApp->update(['expiration_date' => now()->subDays(2)->toDateString()]);
    $expiringApp->permit->update(['expiration_date' => now()->subDays(2)->toDateString()]);

    expect($this->operator->fresh()->mtop_summary['status'])->toBe('Expired');
    expect($this->driver->fresh()->mtop_summary['status'])->toBe('Expired');
});

test('valid MTOP stays displayed while renewal is pending, then updates upon approval and preserves history', function () {
    // Existing valid approved permit
    $initialApp = MtopApplication::create([
        'application_number' => 'MTOP-APP-2026-0001',
        'operator_id' => $this->operator->id,
        'driver_id' => $this->driver->id,
        'vehicle_id' => $this->vehicle->id,
        'franchise_id' => $this->franchise->id,
        'operator_name' => 'Juan Dela Cruz',
        'operator_address' => 'Sorsogon',
        'operator_contact_number' => '09171234567',
        'driver_name' => 'Pedro Penduko',
        'plate_number' => 'SOR-1234',
        'franchise_number' => 'FR-2026-0001',
        'mtop_number' => 'MTOP-2026-0001',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->subMonths(11)->toDateString(),
        'expiration_date' => now()->addDays(20)->toDateString(),
        'application_type' => 'new',
        'status' => 'approved',
    ]);
    $initialPermit = MtopPermit::create([
        'mtop_application_id' => $initialApp->id,
        'operator_id' => $this->operator->id,
        'driver_id' => $this->driver->id,
        'vehicle_id' => $this->vehicle->id,
        'franchise_id' => $this->franchise->id,
        'mtop_number' => 'MTOP-2026-0001',
        'franchise_number' => 'FR-2026-0001',
        'operating_zone' => 'Zone 1',
        'date_issued' => now()->subMonths(11)->toDateString(),
        'expiration_date' => now()->addDays(20)->toDateString(),
        'permit_type' => 'new',
        'status' => 'registered',
    ]);

    // Submit a renewal application (requires previous_mtop document)
    $renewalResponse = $this->actingAs($this->adminUser)
        ->post(route('mtop.store'), validMtopPayload($this, [
            'application_type' => 'renewal',
            'mtop_number' => 'MTOP-2026-0001-R1',
            'date_issued' => now()->toDateString(),
            'expiration_date' => now()->addYear()->toDateString(),
            'previous_mtop' => UploadedFile::fake()->create('prev-mtop.pdf', 150, 'application/pdf'),
        ]));

    $renewalApp = MtopApplication::orderByDesc('id')->first();
    $renewalResponse->assertRedirect(route('mtop.show', $renewalApp->id));
    expect($renewalApp->status)->toBe('pending');
    expect($renewalApp->previous_mtop_application_id)->toBe($initialApp->id);

    // While renewal is pending, existing valid MTOP (Expiring Soon) continues displaying
    $summaryWhilePending = $this->operator->fresh()->mtop_summary;
    expect($summaryWhilePending['status'])->toBe('Expiring Soon');
    expect($summaryWhilePending['mtop_number'])->toBe('MTOP-2026-0001');
    expect($summaryWhilePending['pending_renewal']?->id)->toBe($renewalApp->id);

    // Approve renewal
    $this->actingAs($this->adminUser)
        ->post(route('mtop.approve', $renewalApp->id))
        ->assertRedirect(route('mtop.show', $renewalApp->id));

    // Old permit is superseded (historical record preserved), new permit is registered
    $initialPermit->refresh();
    expect($initialPermit->status)->toBe('superseded');

    $summaryAfterApproval = $this->operator->fresh()->mtop_summary;
    expect($summaryAfterApproval['status'])->toBe('Active');
    expect($summaryAfterApproval['mtop_number'])->toBe('MTOP-2026-0001-R1');
    expect($summaryAfterApproval['history']->count())->toBe(2);
});

test('updating an approved MTOP synchronizes changes to permit, driver, and operator', function () {
    $this->actingAs($this->adminUser)
        ->post(route('mtop.store'), validMtopPayload($this));

    $app = MtopApplication::first();
    $this->actingAs($this->adminUser)->post(route('mtop.approve', $app->id));

    $this->actingAs($this->adminUser)
        ->put(route('mtop.update', $app->id), validMtopPayload($this, [
            'mtop_number' => 'MTOP-2026-UPDATED',
            'operating_zone' => 'Zone 3 - Bacon District',
            'certificate_of_roadworthiness' => null,
            'certificate_of_franchise' => null,
        ]))
        ->assertRedirect(route('mtop.show', $app->id));

    $this->driver->refresh();
    $this->operator->refresh();
    expect($this->driver->mtop_summary['mtop_number'])->toBe('MTOP-2026-UPDATED');
    expect($this->operator->mtop_summary['operating_zone'])->toBe('Zone 3 - Bacon District');
});

test('admin can print A4 MTOP application form without invented government seals', function () {
    $this->actingAs($this->adminUser)
        ->post(route('mtop.store'), validMtopPayload($this));

    $app = MtopApplication::first();

    $response = $this->actingAs($this->adminUser)
        ->get(route('mtop.print', $app->id));

    $response->assertStatus(200);
    $response->assertSee('A4 portrait', false);
    $response->assertSee("Motorized Tricycle Operator's Permit (MTOP)", false);
    $response->assertSee('Required Documents Checklist');
    $response->assertSee('Applicant Signature Over Printed Name');
    $response->assertDontSee('Sorsogon_City_Seal.png');
    $response->assertDontSee('Republic of the Philippines');
});

test('MTOP listing search and filters work accurately', function () {
    $this->actingAs($this->adminUser)
        ->post(route('mtop.store'), validMtopPayload($this, ['mtop_number' => 'MTOP-ALPHA-100']));

    $this->actingAs($this->adminUser)
        ->get(route('mtop.index', ['search' => 'MTOP-ALPHA-100', 'status' => 'pending']))
        ->assertStatus(200)
        ->assertSee('MTOP-ALPHA-100')
        ->assertSee('Juan Dela Cruz');

    $this->actingAs($this->adminUser)
        ->get(route('mtop.index', ['status' => 'approved']))
        ->assertStatus(200)
        ->assertDontSee('MTOP-ALPHA-100');
});

