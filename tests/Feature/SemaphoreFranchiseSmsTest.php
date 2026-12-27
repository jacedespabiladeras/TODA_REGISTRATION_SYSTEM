<?php

use App\Models\Driver;
use App\Models\Franchise;
use App\Models\FranchiseSmsNotification;
use App\Models\Operator;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\FranchiseExpirySmsService;
use App\Services\SemaphoreService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

function seedSemaphoreUsers(): array
{
    $adminRole = Role::firstOrCreate(['id' => 1], ['name' => 'admin']);
    $staffRole = Role::firstOrCreate(['id' => 2], ['name' => 'staff']);

    $admin = User::create([
        'name' => 'Sem Admin',
        'email' => 'sem-admin@test.com',
        'password' => Hash::make('password'),
        'role_id' => $adminRole->id,
        'status' => 'active',
    ]);

    $staff = User::create([
        'name' => 'Sem Staff',
        'email' => 'sem-staff@test.com',
        'password' => Hash::make('password'),
        'role_id' => $staffRole->id,
        'status' => 'active',
    ]);

    return [$admin, $staff];
}

function fakeSemaphoreConfig(bool $enabled = true): void
{
    config([
        'services.semaphore.api_key' => 'sem_test_secret_key_never_expose',
        'services.semaphore.sender_name' => 'TFRO',
        'services.semaphore.enabled' => $enabled,
        'services.semaphore.endpoint' => 'https://api.semaphore.co/api/v4/messages',
    ]);
}

test('semaphore service normalizes Philippine mobile numbers and safely skips when disabled', function () {
    Http::fake();
    fakeSemaphoreConfig(enabled: false);

    $semaphore = app(SemaphoreService::class);

    expect($semaphore->normalizePhoneNumber('09171234567'))->toBe('09171234567');
    expect($semaphore->normalizePhoneNumber('+63 917-123-4567'))->toBe('09171234567');
    expect($semaphore->normalizePhoneNumber('639171234567'))->toBe('09171234567');
    expect($semaphore->normalizePhoneNumber('9171234567'))->toBe('09171234567');
    expect($semaphore->normalizePhoneNumber('invalid'))->toBeNull();
    expect($semaphore->normalizePhoneNumber('12345'))->toBeNull();

    $res = $semaphore->sendMessage('09171234567', 'Safe test message');
    expect($res['status'])->toBe('skipped');
    expect($res['success'])->toBeFalse();
    Http::assertNothingSent();
});

test('franchise expiry reminders notify operator and multiple active drivers at 30d, 7d, and 1d without duplicates', function () {
    fakeSemaphoreConfig(enabled: true);
    $today = now('Asia/Manila')->startOfDay();

    $op30 = Operator::create([
        'operator_id' => 'OPR-SEM-30',
        'first_name' => 'Emilio',
        'last_name' => 'Aguinaldo',
        'address' => 'Bacon',
        'contact_number' => '+63 917 111 0030',
        'status' => 'active',
    ]);
    $drv30a = Driver::create([
        'driver_id' => 'DRV-SEM-30A',
        'first_name' => 'Juan',
        'last_name' => 'Cruz',
        'address' => 'Piot',
        'contact_number' => '09181110030',
        'license_number' => 'LIC-SEM-30A',
        'status' => 'active',
    ]);
    $drv30b = Driver::create([
        'driver_id' => 'DRV-SEM-30B',
        'first_name' => 'Pedro',
        'last_name' => 'Santos',
        'address' => 'Salog',
        'contact_number' => '09191110030',
        'license_number' => 'LIC-SEM-30B',
        'status' => 'active',
    ]);
    $veh30a = Vehicle::create([
        'vehicle_id' => 'VEH-SEM-30A',
        'plate_number' => 'SEM-301',
        'franchise_number' => 'FR-SEM-30',
        'make' => 'Honda',
        'model' => 'TMX',
        'color' => 'Red',
        'status' => 'active',
        'operator_id' => $op30->id,
        'driver_id' => $drv30a->id,
    ]);
    Vehicle::create([
        'vehicle_id' => 'VEH-SEM-30B',
        'plate_number' => 'SEM-302',
        'franchise_number' => 'FR-SEM-30',
        'make' => 'Honda',
        'model' => 'TMX',
        'color' => 'Blue',
        'status' => 'active',
        'operator_id' => $op30->id,
        'driver_id' => $drv30b->id,
    ]);
    $fr30 = Franchise::create([
        'franchise_number' => 'FR-SEM-30',
        'operator_id' => $op30->id,
        'vehicle_id' => $veh30a->id,
        'franchise_date' => $today->copy()->subYear()->toDateString(),
        'expiration_date' => $today->copy()->addDays(30)->toDateString(),
        'status' => 'active',
    ]);

    // 7-day franchise (with invalid driver number -> driver skipped, operator notified)
    $op7 = Operator::create([
        'operator_id' => 'OPR-SEM-7',
        'first_name' => 'Manuel',
        'last_name' => 'Quezon',
        'address' => 'Pangpang',
        'contact_number' => '09172220007',
        'status' => 'active',
    ]);
    $drv7Invalid = Driver::create([
        'driver_id' => 'DRV-SEM-7',
        'first_name' => 'Bad',
        'last_name' => 'Number',
        'address' => 'Piot',
        'contact_number' => 'not-valid',
        'license_number' => 'LIC-SEM-7',
        'status' => 'active',
    ]);
    $veh7 = Vehicle::create([
        'vehicle_id' => 'VEH-SEM-7',
        'plate_number' => 'SEM-701',
        'make' => 'Kawasaki',
        'model' => 'Barako',
        'color' => 'Black',
        'status' => 'active',
        'operator_id' => $op7->id,
        'driver_id' => $drv7Invalid->id,
    ]);
    $fr7 = Franchise::create([
        'franchise_number' => 'FR-SEM-7',
        'operator_id' => $op7->id,
        'vehicle_id' => $veh7->id,
        'franchise_date' => $today->copy()->subYear()->toDateString(),
        'expiration_date' => $today->copy()->addDays(7)->toDateString(),
        'status' => 'active',
    ]);

    // 1-day franchise
    $op1 = Operator::create([
        'operator_id' => 'OPR-SEM-1',
        'first_name' => 'Jose',
        'last_name' => 'Rizal',
        'address' => 'Salog',
        'contact_number' => '09173330001',
        'status' => 'active',
    ]);
    $veh1 = Vehicle::create([
        'vehicle_id' => 'VEH-SEM-1',
        'plate_number' => 'SEM-101',
        'make' => 'Yamaha',
        'model' => 'YTX',
        'color' => 'White',
        'status' => 'active',
        'operator_id' => $op1->id,
    ]);
    $fr1 = Franchise::create([
        'franchise_number' => 'FR-SEM-1',
        'operator_id' => $op1->id,
        'vehicle_id' => $veh1->id,
        'franchise_date' => $today->copy()->subYear()->toDateString(),
        'expiration_date' => $today->copy()->addDays(1)->toDateString(),
        'status' => 'active',
    ]);

    // Ineligible records: cancelled, inactive/expired, archived, not approaching (45d)
    Franchise::create([
        'franchise_number' => 'FR-SEM-CANCEL',
        'operator_id' => $op1->id,
        'vehicle_id' => $veh1->id,
        'franchise_date' => $today->copy()->subYear()->toDateString(),
        'expiration_date' => $today->copy()->addDays(7)->toDateString(),
        'status' => 'cancelled',
    ]);
    $archivedFr = Franchise::create([
        'franchise_number' => 'FR-SEM-ARCHIVED',
        'operator_id' => $op1->id,
        'vehicle_id' => $veh1->id,
        'franchise_date' => $today->copy()->subYear()->toDateString(),
        'expiration_date' => $today->copy()->addDays(7)->toDateString(),
        'status' => 'active',
    ]);
    $archivedFr->delete();

    Franchise::create([
        'franchise_number' => 'FR-SEM-45D',
        'operator_id' => $op1->id,
        'vehicle_id' => $veh1->id,
        'franchise_date' => $today->copy()->subYear()->toDateString(),
        'expiration_date' => $today->copy()->addDays(45)->toDateString(),
        'status' => 'active',
    ]);

    $counter = 1000;
    Http::fake(function (HttpClientRequest $req) use (&$counter) {
        $counter++;
        return Http::response([[
            'message_id' => $counter,
            'recipient' => $req['number'],
            'message' => $req['message'],
            'sender_name' => $req['sendername'] ?? 'SEMAPHORE',
            'status' => 'Queued',
        ]], 200);
    });

    // Dry run must preview without sending HTTP or creating DB rows
    $this->artisan('toda:send-franchise-expiry-reminders --dry-run')->assertSuccessful();
    Http::assertNothingSent();
    expect(FranchiseSmsNotification::count())->toBe(0);

    // Live run: 3 recipients for 30d + 1 valid for 7d + 1 for 1d = 5 queued SMS
    $this->artisan('toda:send-franchise-expiry-reminders')->assertSuccessful();
    expect(FranchiseSmsNotification::count())->toBe(5);
    expect(FranchiseSmsNotification::where('status', 'queued')->count())->toBe(5);

    Http::assertSent(function (HttpClientRequest $req) use ($fr30) {
        return $req->url() === 'https://api.semaphore.co/api/v4/messages'
            && $req['apikey'] === 'sem_test_secret_key_never_expose'
            && $req['sendername'] === 'TFRO'
            && str_contains($req['message'], $fr30->franchise_number)
            && str_contains($req['message'], 'Sorsogon City Government Office');
    });

    // Second run must prevent duplicates (still 5 rows, no extra HTTP requests)
    Http::fake();
    $this->artisan('toda:send-franchise-expiry-reminders')->assertSuccessful();
    Http::assertNothingSent();
    expect(FranchiseSmsNotification::count())->toBe(5);
});

test('insufficient credits halt batch safely and failed or skipped attempts retry cleanly without duplicates', function () {
    fakeSemaphoreConfig(enabled: true);
    $today = now('Asia/Manila')->startOfDay();

    $op1 = Operator::create([
        'operator_id' => 'OPR-CRD-1',
        'first_name' => 'Credit',
        'last_name' => 'One',
        'address' => 'Sorsogon',
        'contact_number' => '09174440001',
        'status' => 'active',
    ]);
    $op2 = Operator::create([
        'operator_id' => 'OPR-CRD-2',
        'first_name' => 'Credit',
        'last_name' => 'Two',
        'address' => 'Sorsogon',
        'contact_number' => '09174440002',
        'status' => 'active',
    ]);
    $veh1 = Vehicle::create([
        'vehicle_id' => 'VEH-CRD-1',
        'plate_number' => 'CRD-101',
        'make' => 'Honda',
        'model' => 'TMX',
        'color' => 'Red',
        'status' => 'active',
        'operator_id' => $op1->id,
    ]);
    $veh2 = Vehicle::create([
        'vehicle_id' => 'VEH-CRD-2',
        'plate_number' => 'CRD-102',
        'make' => 'Honda',
        'model' => 'TMX',
        'color' => 'Blue',
        'status' => 'active',
        'operator_id' => $op2->id,
    ]);

    Franchise::create([
        'franchise_number' => 'FR-CRD-1',
        'operator_id' => $op1->id,
        'vehicle_id' => $veh1->id,
        'franchise_date' => $today->copy()->subYear()->toDateString(),
        'expiration_date' => $today->copy()->addDays(7)->toDateString(),
        'status' => 'active',
    ]);
    Franchise::create([
        'franchise_number' => 'FR-CRD-2',
        'operator_id' => $op2->id,
        'vehicle_id' => $veh2->id,
        'franchise_date' => $today->copy()->subYear()->toDateString(),
        'expiration_date' => $today->copy()->addDays(7)->toDateString(),
        'status' => 'active',
    ]);

    // First attempt returns 402 insufficient balance (halts second HTTP request);
    // subsequent retry succeeds with Queued for both records!
    Http::fake([
        'https://api.semaphore.co/api/v4/messages' => Http::sequence()
            ->push(['message' => 'Insufficient balance to send message.'], 402)
            ->push([['message_id' => 901, 'recipient' => '09174440001', 'status' => 'Queued']], 200)
            ->push([['message_id' => 902, 'recipient' => '09174440002', 'status' => 'Queued']], 200),
    ]);

    $this->artisan('toda:send-franchise-expiry-reminders')->assertSuccessful();

    Http::assertSentCount(1);
    expect(FranchiseSmsNotification::where('status', 'failed')->count())->toBe(1);
    expect(FranchiseSmsNotification::where('status', 'skipped')->count())->toBe(1);

    // Credits purchased -> re-running retries both existing rows without creating duplicate rows!
    $this->artisan('toda:send-franchise-expiry-reminders')->assertSuccessful();

    Http::assertSentCount(3);
    expect(FranchiseSmsNotification::count())->toBe(2);
    expect(FranchiseSmsNotification::where('status', 'queued')->count())->toBe(2);
    expect(FranchiseSmsNotification::where('retry_count', 1)->count())->toBe(2);
});

test('status sync updates queued reminders from semaphore api and handles network timeout safely', function () {
    fakeSemaphoreConfig(enabled: true);
    $today = now('Asia/Manila')->startOfDay();

    $op = Operator::create([
        'operator_id' => 'OPR-SYNC-1',
        'first_name' => 'Sync',
        'last_name' => 'Tester',
        'address' => 'Sorsogon',
        'contact_number' => '09175550001',
        'status' => 'active',
    ]);
    $veh = Vehicle::create([
        'vehicle_id' => 'VEH-SYNC-1',
        'plate_number' => 'SNC-101',
        'make' => 'Honda',
        'model' => 'TMX',
        'color' => 'Green',
        'status' => 'active',
        'operator_id' => $op->id,
    ]);
    $fr = Franchise::create([
        'franchise_number' => 'FR-SYNC-1',
        'operator_id' => $op->id,
        'vehicle_id' => $veh->id,
        'franchise_date' => $today->copy()->subYear()->toDateString(),
        'expiration_date' => $today->copy()->addDays(1)->toDateString(),
        'status' => 'active',
    ]);

    $attempt = 0;
    Http::fake(function (HttpClientRequest $req) use (&$attempt) {
        if (str_contains($req->url(), '/messages/777888')) {
            return Http::response([[
                'message_id' => 777888,
                'status' => 'Sent',
            ]], 200);
        }

        $attempt++;
        if ($attempt === 1) {
            throw new ConnectionException('Connection timed out');
        }

        return Http::response([[
            'message_id' => '777888',
            'status' => 'Queued',
        ]], 200);
    });

    // 1. Network timeout during send records failed safely
    $this->artisan('toda:send-franchise-expiry-reminders')->assertSuccessful();
    expect(FranchiseSmsNotification::first()->status)->toBe('failed');

    // 2. Retry succeeds with Queued
    $this->artisan('toda:send-franchise-expiry-reminders')->assertSuccessful();
    expect(FranchiseSmsNotification::first()->status)->toBe('queued');

    // 3. Sync command polls Semaphore GET /messages/{id} and updates to Sent
    $this->artisan('toda:sync-semaphore-statuses')->assertSuccessful();
    expect(FranchiseSmsNotification::first()->status)->toBe('sent');
});

test('admin and staff can view sms notification history and credentials are never exposed', function () {
    fakeSemaphoreConfig(enabled: false);
    [$admin, $staff] = seedSemaphoreUsers();

    $this->get('/sms-history')->assertRedirect('/login');

    $op = Operator::create([
        'operator_id' => 'OPR-HIS-1',
        'first_name' => 'History',
        'last_name' => 'Operator',
        'address' => 'Sorsogon',
        'contact_number' => '09176660001',
        'status' => 'active',
    ]);
    $veh = Vehicle::create([
        'vehicle_id' => 'VEH-HIS-1',
        'plate_number' => 'HIS-101',
        'make' => 'Honda',
        'model' => 'TMX',
        'color' => 'Black',
        'status' => 'active',
        'operator_id' => $op->id,
    ]);
    $fr = Franchise::create([
        'franchise_number' => 'FR-HIS-1',
        'operator_id' => $op->id,
        'vehicle_id' => $veh->id,
        'franchise_date' => now()->subYear()->toDateString(),
        'expiration_date' => now('Asia/Manila')->startOfDay()->addDays(7)->toDateString(),
        'status' => 'active',
    ]);

    app(FranchiseExpirySmsService::class)->processReminders(false, now('Asia/Manila'));

    foreach ([$admin, $staff] as $user) {
        $this->actingAs($user)
            ->get('/sms-history')
            ->assertStatus(200)
            ->assertSee('FR-HIS-1')
            ->assertSee('History Operator')
            ->assertSee('09176660001')
            ->assertSee('Skipped')
            ->assertDontSee('sem_test_secret_key_never_expose');
    }

    $this->actingAs($staff)
        ->get('/sms-history?reminder_type=7_days&status=skipped&search=FR-HIS-1')
        ->assertStatus(200)
        ->assertSee('FR-HIS-1');
});
