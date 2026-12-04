<?php

use App\Models\User;
use App\Models\Role;
use App\Models\Operator;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Franchise;
use App\Models\FranchiseRenewal;
use App\Mail\FranchiseReportMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->adminRole = Role::firstOrCreate(['id' => 1], ['name' => 'admin']);
    $this->staffRole = Role::firstOrCreate(['id' => 2], ['name' => 'staff']);

    $this->adminUser = User::factory()->create([
        'name' => 'Admin Officer Juan',
        'email' => 'admin@sorsogon.gov.ph',
        'role_id' => $this->adminRole->id,
    ]);

    $this->staffUser = User::factory()->create([
        'name' => 'Staff Maria Santos',
        'email' => 'staff@sorsogon.gov.ph',
        'role_id' => $this->staffRole->id,
    ]);

    // Create realistic sample records
    $this->operator1 = Operator::create([
        'operator_id' => 'OPR-2026-0001',
        'first_name' => 'Ricardo',
        'last_name' => 'Dalisay',
        'contact_number' => '09171234567',
        'address' => 'Brgy. Bibincahan, Sorsogon City',
        'toda_association' => 'Central Sorsogon TODA',
        'status' => 'active',
    ]);

    $this->driver1 = Driver::create([
        'driver_id' => 'DRV-2026-0001',
        'driver_id_number' => 'DRV-2026-001',
        'first_name' => 'Pedro',
        'last_name' => 'Penduko',
        'contact_number' => '09181112222',
        'address' => 'Brgy. Balogo, Sorsogon City',
        'license_number' => 'N01-12-345678',
        'toda_association' => 'Central Sorsogon TODA',
        'status' => 'active',
    ]);

    $this->vehicle1 = Vehicle::create([
        'vehicle_id' => 'VEH-2026-0001',
        'plate_number' => 'SOR-1234',
        'make' => 'Kawasaki',
        'model' => 'Barako II',
        'motor_number' => 'ENG-987654',
        'chassis_number' => 'CHS-123456789',
        'franchise_number' => 'TR-2026-0001',
        'lto_number' => 'LTO-2026-5544',
        'operator_id' => $this->operator1->id,
        'driver_id' => $this->driver1->id,
        'status' => 'active',
    ]);

    $this->franchise1 = Franchise::create([
        'franchise_number' => 'TR-2026-0001',
        'operator_id' => $this->operator1->id,
        'vehicle_id' => $this->vehicle1->id,
        'franchise_date' => now()->subMonths(6),
        'expiration_date' => now()->addMonths(6),
        'status' => 'active',
        'processed_by' => $this->staffUser->id,
    ]);

    // Legacy franchise without recorded processor
    $this->operator2 = Operator::create([
        'operator_id' => 'OPR-2025-0099',
        'first_name' => 'Emilio',
        'last_name' => 'Aguinaldo',
        'contact_number' => '09199887766',
        'address' => 'Brgy. Cabid-an, Sorsogon City',
        'toda_association' => 'East Sorsogon TODA',
        'status' => 'active',
    ]);

    $this->vehicle2 = Vehicle::create([
        'vehicle_id' => 'VEH-2025-0099',
        'plate_number' => 'SOR-5678',
        'make' => 'Honda',
        'model' => 'TMX 125',
        'motor_number' => 'ENG-554433',
        'chassis_number' => 'CHS-987654321',
        'franchise_number' => 'TR-2025-0099',
        'lto_number' => 'LTO-2025-9988',
        'operator_id' => $this->operator2->id,
        'status' => 'active',
    ]);

    $this->legacyFranchise = Franchise::create([
        'franchise_number' => 'TR-2025-0099',
        'operator_id' => $this->operator2->id,
        'vehicle_id' => $this->vehicle2->id,
        'franchise_date' => now()->subYears(2),
        'expiration_date' => now()->subMonths(2),
        'status' => 'expired',
        'processed_by' => null, // Legacy record with no processor
    ]);
});

test('admin sidebar does not contain Reports Output navigation item', function () {
    $response = $this->actingAs($this->adminUser)->get(route('reports.index'));

    $response->assertStatus(200);
    $response->assertDontSee('Reports Output');
    $response->assertSee('Reports');
});

test('both admin and staff can access reports dashboard and view official report layout', function () {
    // Test as Admin
    $adminResponse = $this->actingAs($this->adminUser)->get(route('reports.index'));
    $adminResponse->assertStatus(200);
    $adminResponse->assertSee('TODA Franchise Registration Report');
    $adminResponse->assertSee('Official franchise registration and validity records');
    $adminResponse->assertSee('Republic of the Philippines', false);
    $adminResponse->assertSee('City Government of Sorsogon', false);
    $adminResponse->assertSee('Franchise No.');
    $adminResponse->assertSee('Operator Name');
    $adminResponse->assertSee('TODA Association');
    $adminResponse->assertSee('Engine No.');
    $adminResponse->assertSee('Chassis No.');
    $adminResponse->assertSee('LTO Plate No.');
    $adminResponse->assertSee('Processed By');

    // Test as Staff
    $staffResponse = $this->actingAs($this->staffUser)->get(route('reports.index'));
    $staffResponse->assertStatus(200);
    $staffResponse->assertSee('TODA Franchise Registration Report');
});

test('report table accurately renders real database records and 12 required fields', function () {
    $response = $this->actingAs($this->adminUser)->get(route('reports.index'));

    $response->assertStatus(200);
    // Franchise 1 details
    $response->assertSee('TR-2026-0001');
    $response->assertSee('Ricardo Dalisay');
    $response->assertSee('Brgy. Bibincahan, Sorsogon City');
    $response->assertSee('09171234567');
    $response->assertSee('Central Sorsogon TODA');
    $response->assertSee('Kawasaki');
    $response->assertSee('ENG-987654');
    $response->assertSee('CHS-123456789');
    $response->assertSee('SOR-1234');
    $response->assertSee('LTO-2026-5544');
    $response->assertSee('Active');
    $response->assertSee('Staff Maria Santos'); // Processed By
});

test('processed by displays processor name or Not Recorded for legacy records', function () {
    $response = $this->actingAs($this->adminUser)->get(route('reports.index'));

    $response->assertStatus(200);
    $response->assertSee('Staff Maria Santos');
    $response->assertSee('Not Recorded');
});

test('report filters filter records by franchise number', function () {
    $response = $this->actingAs($this->adminUser)->get(route('reports.index', [
        'search_franchise' => 'TR-2026-0001',
    ]));

    $response->assertStatus(200);
    $response->assertSee('TR-2026-0001');
    $response->assertDontSee('TR-2025-0099');
});

test('report filters filter records by operator name', function () {
    $response = $this->actingAs($this->adminUser)->get(route('reports.index', [
        'search_operator' => 'Dalisay',
    ]));

    $response->assertStatus(200);
    $response->assertSee('Ricardo Dalisay');
    $response->assertDontSee('Emilio Aguinaldo');
});

test('report filters filter records by TODA association', function () {
    $response = $this->actingAs($this->adminUser)->get(route('reports.index', [
        'toda_association' => 'Central Sorsogon TODA',
    ]));

    $response->assertStatus(200);
    $response->assertSee('Central Sorsogon TODA');
    $response->assertDontSee('East Sorsogon TODA');
});

test('report filters filter records by status', function () {
    // Filter active
    $activeResponse = $this->actingAs($this->adminUser)->get(route('reports.index', [
        'status' => 'active',
    ]));
    $activeResponse->assertStatus(200);
    $activeResponse->assertSee('TR-2026-0001');
    $activeResponse->assertDontSee('TR-2025-0099');

    // Filter inactive
    $inactiveResponse = $this->actingAs($this->adminUser)->get(route('reports.index', [
        'status' => 'inactive',
    ]));
    $inactiveResponse->assertStatus(200);
    $inactiveResponse->assertSee('TR-2025-0099');
    $inactiveResponse->assertDontSee('TR-2026-0001');
});

test('report filters filter records by processor and unrecorded', function () {
    // Filter by Maria Santos (Staff)
    $responseStaff = $this->actingAs($this->adminUser)->get(route('reports.index', [
        'processed_by' => $this->staffUser->id,
    ]));
    $responseStaff->assertStatus(200);
    $responseStaff->assertSee('TR-2026-0001');
    $responseStaff->assertDontSee('TR-2025-0099');

    // Filter by not_recorded
    $responseLegacy = $this->actingAs($this->adminUser)->get(route('reports.index', [
        'processed_by' => 'not_recorded',
    ]));
    $responseLegacy->assertStatus(200);
    $responseLegacy->assertSee('TR-2025-0099');
    $responseLegacy->assertDontSee('TR-2026-0001');
});

test('both admin and staff can download PDF report formatted for Philippine Long Bond Paper', function () {
    // Admin download
    $adminPdfResponse = $this->actingAs($this->adminUser)->get(route('reports.pdf'));
    $adminPdfResponse->assertStatus(200);
    $adminPdfResponse->assertHeader('content-type', 'application/pdf');

    // Staff download
    $staffPdfResponse = $this->actingAs($this->staffUser)->get(route('reports.pdf'));
    $staffPdfResponse->assertStatus(200);
    $staffPdfResponse->assertHeader('content-type', 'application/pdf');
});

test('send report through Gmail validates recipient email and dispatches mailable', function () {
    Mail::fake();

    $response = $this->actingAs($this->adminUser)->post(route('reports.email'), [
        'recipient_email' => 'mayor@sorsogoncity.gov.ph',
        'subject' => 'Monthly TODA Franchise Report',
        'message' => 'Please find attached the official report.',
        'search_franchise' => 'TR-2026-0001',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    Mail::assertSent(FranchiseReportMail::class, function ($mail) {
        return $mail->hasTo('mayor@sorsogoncity.gov.ph') &&
               $mail->subjectText === 'Monthly TODA Franchise Report';
    });
});

test('send report through Gmail fails validation when email is invalid or missing', function () {
    Mail::fake();

    $response = $this->actingAs($this->adminUser)->post(route('reports.email'), [
        'recipient_email' => 'invalid-email-address',
        'subject' => '',
    ]);

    $response->assertSessionHasErrors(['recipient_email', 'subject']);
    Mail::assertNothingSent();
});
