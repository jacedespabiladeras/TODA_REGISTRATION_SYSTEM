<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\OperatorController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\FranchiseController;
use App\Http\Controllers\RenewalController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TodoController;
use App\Http\Controllers\MtopApplicationController;
use App\Http\Controllers\ArchivedDataController;
use App\Http\Controllers\SmsHistoryController;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;


/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

// When visiting the website, go directly to Login
Route::get('/', function () {
    return redirect()->route('login');
});

// Serve persistent profile pictures stored in TiDB Cloud when ephemeral container storage is cleared
Route::get('/storage/profile-pictures/{filename}', function (string $filename) {
    $relativePath = 'profile-pictures/' . $filename;

    if (Storage::disk('public')->exists($relativePath)) {
        return Storage::disk('public')->response($relativePath, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    $user = User::where('profile_picture', $relativePath)->first();
    if (!$user || !$user->profile_picture_data) {
        abort(404);
    }

    $binary = base64_decode($user->profile_picture_data, true);
    if ($binary === false) {
        abort(404);
    }

    Storage::disk('public')->put($relativePath, $binary);

    return response($binary, 200, [
        'Content-Type' => $user->profile_picture_mime ?: 'image/jpeg',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('filename', '[A-Za-z0-9._-]+')->name('profile-picture.show');


/*
|--------------------------------------------------------------------------
| DASHBOARD REDIRECTION
|--------------------------------------------------------------------------
|
| After login:
| Admin -> /admin
| Staff -> /staff
|
*/

Route::get('/dashboard', function () {

    $user = auth()->user();

    if (!$user->role) {
        abort(403, 'No role has been assigned to this account.');
    }

    if ($user->role->name === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    if ($user->role->name === 'staff') {
        return redirect()->route('staff.dashboard');
    }

    abort(403, 'Unauthorized role.');

})->middleware(['auth', 'verified'])->name('dashboard');


/*
|--------------------------------------------------------------------------
| SETTINGS & PROFILE
|--------------------------------------------------------------------------
|
| Accessible to all authenticated users (Admin and Staff).
|
*/

Route::middleware('auth')->group(function () {

    // Settings Hub (Profile & Preferences)
    Route::get('/settings', [SettingsController::class, 'index'])
        ->name('settings');

    Route::patch('/settings/profile', [SettingsController::class, 'updateProfile'])
        ->name('settings.profile.update');

    Route::delete('/settings/profile/photo', [SettingsController::class, 'removePhoto'])
        ->name('settings.profile.photo.remove');

    Route::patch('/settings/password', [SettingsController::class, 'updatePassword'])
        ->name('settings.password.update');

    Route::patch('/settings/preferences', [SettingsController::class, 'updatePreferences'])
        ->name('settings.preferences.update');

    // Profile Routes (backward compatibility)
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [SettingsController::class, 'updateProfile'])
        ->name('profile.update');

    Route::delete('/profile/photo', [SettingsController::class, 'removePhoto'])
        ->name('profile.photo.remove');

    Route::patch('/profile/password', [SettingsController::class, 'updatePassword'])
        ->name('profile.password');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

});




/*
|--------------------------------------------------------------------------
| AUTHENTICATION
|--------------------------------------------------------------------------
*/

require __DIR__ . '/auth.php';


/*
|--------------------------------------------------------------------------
| ADMIN + STAFF
|--------------------------------------------------------------------------
|
| Both Admin and Staff can access these features:
|
| - Add New Driver
| - Add New Operator
| - Vehicle Registration
| - Franchise Registration
| - Franchise Renewal
| - Tracking & Expiration Alerts
| - Reports
|
*/

Route::middleware(['auth', 'role:admin,staff'])->group(function () {

    /*
    |--------------------------------------------------------------
    | MANAGEMENT
    |--------------------------------------------------------------
    */

    Route::get('/management', function () {
        return view('management');
    })->name('management');


    /*
    |--------------------------------------------------------------
    | DRIVERS
    |--------------------------------------------------------------
    */

    Route::resource(
        'drivers',
        DriverController::class
    );


    /*
    |--------------------------------------------------------------
    | OPERATORS
    |--------------------------------------------------------------
    */

    Route::resource(
        'operators',
        OperatorController::class
    );


    /*
    |--------------------------------------------------------------
    | VEHICLES
    |--------------------------------------------------------------
    */

    Route::resource(
        'vehicles',
        VehicleController::class
    );


    /*
    |--------------------------------------------------------------
    | FRANCHISES
    |--------------------------------------------------------------
    */

    Route::resource(
        'franchises',
        FranchiseController::class
    );

    Route::get('/franchises/{franchise}/renew', [RenewalController::class, 'renew'])
        ->name('franchises.renew');

    Route::post('/franchises/{franchise}/renew', [RenewalController::class, 'processRenewal'])
        ->name('franchises.renew.process');


    /*
    |--------------------------------------------------------------
    | FRANCHISE RENEWAL
    |--------------------------------------------------------------
    */

    Route::get('/renewals', [RenewalController::class, 'index'])
        ->name('renewals.index');


    /*
    |--------------------------------------------------------------
    | TRACKING & EXPIRATION ALERTS
    |--------------------------------------------------------------
    */

    Route::get('/tracking', [TrackingController::class, 'index'])
        ->name('tracking.index');


    /*
    |--------------------------------------------------------------
    | REPORTS
    |--------------------------------------------------------------
    */

    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/pdf', [ReportController::class, 'downloadPdf'])
        ->name('reports.pdf');

    Route::post('/reports/email', [ReportController::class, 'sendEmail'])
        ->name('reports.email');

    /*
    |--------------------------------------------------------------
    | TO DO'S (COMPLETION TOGGLE)
    |--------------------------------------------------------------
    */

    Route::patch('/todos/{todo}/toggle', [TodoController::class, 'toggleComplete'])
        ->name('todos.toggle');


    /*
    |--------------------------------------------------------------
    | ARCHIVED DATA (ADMIN & STAFF: VIEW + RESTORE)
    |--------------------------------------------------------------
    */

    Route::get('/archived-data', [ArchivedDataController::class, 'index'])
        ->name('archived.index');

    Route::patch('/archived-data/{type}/{id}/restore', [ArchivedDataController::class, 'restore'])
        ->name('archived.restore');


    /*
    |--------------------------------------------------------------
    | SMS NOTIFICATION HISTORY (READ-ONLY FOR ADMIN & STAFF)
    |--------------------------------------------------------------
    */

    Route::get('/sms-history', [SmsHistoryController::class, 'index'])
        ->name('sms.history');

});


/*
|--------------------------------------------------------------------------
| ADMIN ONLY
|--------------------------------------------------------------------------
|
| Only Admin can access these.
|
| - Admin Dashboard
| - Member Registration
| - Reports Output
| - TO DO'S Management (Create, Update, Delete)
|
*/

Route::middleware(['auth', 'role:admin'])->group(function () {

    /*
    |--------------------------------------------------------------
    | ADMIN DASHBOARD
    |--------------------------------------------------------------
    */

    Route::get('/admin', [\App\Http\Controllers\DashboardController::class, 'index'])
        ->name('admin.dashboard');

    /*
    |--------------------------------------------------------------
    | TO DO'S MANAGEMENT
    |--------------------------------------------------------------
    */

    Route::post('/todos', [TodoController::class, 'store'])
        ->name('todos.store');

    Route::put('/todos/{todo}', [TodoController::class, 'update'])
        ->name('todos.update');

    Route::delete('/todos/{todo}', [TodoController::class, 'destroy'])
        ->name('todos.destroy');


    /*
    |--------------------------------------------------------------
    | MEMBER REGISTRATION
    |--------------------------------------------------------------
    */

    Route::resource(
        'members',
        MemberController::class
    );


    /*
    |--------------------------------------------------------------
    | REPORTS OUTPUT
    |--------------------------------------------------------------
    */

    Route::get('/reports/output', [ReportController::class, 'output'])
        ->name('reports.output');


    /*
    |--------------------------------------------------------------
    | MTOP APPLICATION AND REGISTRATION (ADMIN ONLY)
    |--------------------------------------------------------------
    */

    Route::prefix('mtop')->name('mtop.')->group(function () {
        Route::get('/', [MtopApplicationController::class, 'index'])->name('index');
        Route::get('/create', [MtopApplicationController::class, 'create'])->name('create');
        Route::post('/', [MtopApplicationController::class, 'store'])->name('store');
        Route::get('/documents/{document}/preview', [MtopApplicationController::class, 'previewDocument'])->name('documents.preview');
        Route::get('/documents/{document}/download', [MtopApplicationController::class, 'downloadDocument'])->name('documents.download');
        Route::patch('/documents/{document}/verify', [MtopApplicationController::class, 'verifyDocument'])->name('documents.verify');
        Route::get('/{mtop}', [MtopApplicationController::class, 'show'])->name('show');
        Route::get('/{mtop}/edit', [MtopApplicationController::class, 'edit'])->name('edit');
        Route::put('/{mtop}', [MtopApplicationController::class, 'update'])->name('update');
        Route::post('/{mtop}/approve', [MtopApplicationController::class, 'approve'])->name('approve');
        Route::post('/{mtop}/reject', [MtopApplicationController::class, 'reject'])->name('reject');
        Route::get('/{mtop}/print', [MtopApplicationController::class, 'print'])->name('print');
        Route::delete('/{mtop}', [MtopApplicationController::class, 'destroy'])->name('destroy');
    });


    /*
    |--------------------------------------------------------------
    | PERMANENT DELETE ARCHIVED DATA (ADMIN ONLY)
    |--------------------------------------------------------------
    */

    Route::delete('/archived-data/{type}/{id}/force-delete', [ArchivedDataController::class, 'forceDelete'])
        ->name('archived.force-delete');

});


/*
|--------------------------------------------------------------------------
| STAFF ONLY
|--------------------------------------------------------------------------
|
| Only Staff can access this dashboard.
|
*/

Route::middleware(['auth', 'role:staff'])->group(function () {

    /*
    |--------------------------------------------------------------
    | STAFF DASHBOARD
    |--------------------------------------------------------------
    */

    Route::get('/staff', [\App\Http\Controllers\DashboardController::class, 'index'])
        ->name('staff.dashboard');

});