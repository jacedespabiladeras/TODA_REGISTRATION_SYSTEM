<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected $adminRole;
    protected $staffRole;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->adminRole = Role::firstOrCreate(['id' => 1], ['name' => 'admin']);
        $this->staffRole = Role::firstOrCreate(['id' => 2], ['name' => 'staff']);
    }

    public function test_guest_is_redirected_to_login_when_accessing_settings()
    {
        $response = $this->get('/settings');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_settings_page()
    {
        $admin = User::create([
            'name' => 'Admin Tester',
            'email' => 'admin_test@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->adminRole->id,
            'theme' => 'light'
        ]);

        $response = $this->actingAs($admin)->get('/settings');
        $response->assertStatus(200);
        $response->assertSee('Settings');
        $response->assertSee('Profile');
        $response->assertSee('Preferences');
    }

    public function test_staff_can_view_settings_page()
    {
        $staff = User::create([
            'name' => 'Staff Tester',
            'email' => 'staff_test@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->staffRole->id,
            'theme' => 'light'
        ]);

        $response = $this->actingAs($staff)->get('/settings');
        $response->assertStatus(200);
        $response->assertSee('Settings');
    }

    public function test_user_can_update_own_name_and_email()
    {
        $user = User::create([
            'name' => 'Original Name',
            'email' => 'orig_user@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->staffRole->id,
            'theme' => 'light'
        ]);

        $response = $this->actingAs($user)->patch('/settings/profile', [
            'name' => 'Updated Name',
            'email' => 'updated_email@example.com',
        ]);

        $response->assertRedirect(route('settings', ['tab' => 'profile']));
        $response->assertSessionHas('status', 'Profile updated successfully.');

        $user->refresh();
        $this->assertEquals('Updated Name', $user->name);
        $this->assertEquals('updated_email@example.com', $user->email);
    }

    public function test_user_can_upload_and_replace_profile_photo()
    {
        $user = User::create([
            'name' => 'Photo User',
            'email' => 'photo_user@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->adminRole->id,
            'theme' => 'light'
        ]);

        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);

        $response = $this->actingAs($user)->patch('/settings/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'profile_picture' => $file,
        ]);

        $response->assertRedirect(route('settings', ['tab' => 'profile']));
        $user->refresh();

        $this->assertNotNull($user->profile_picture);
        Storage::disk('public')->assertExists($user->profile_picture);

        $oldPhoto = $user->profile_picture;

        // Replace with new photo
        $newFile = UploadedFile::fake()->image('avatar_new.png', 300, 300);
        $this->actingAs($user)->patch('/settings/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'profile_picture' => $newFile,
        ]);

        $user->refresh();
        $this->assertNotEquals($oldPhoto, $user->profile_picture);
        Storage::disk('public')->assertMissing($oldPhoto);
        Storage::disk('public')->assertExists($user->profile_picture);
        $this->assertNotNull($user->profile_picture_data);
        $this->assertSame('image/png', $user->profile_picture_mime);
    }

    public function test_staff_can_upload_webp_and_photo_is_served_even_if_local_disk_is_wiped()
    {
        $staff = User::create([
            'name' => 'Staff Photo User',
            'email' => 'staff_photo@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->staffRole->id,
            'theme' => 'light',
        ]);

        $file = UploadedFile::fake()->image('staff_avatar.png', 200, 200);

        $response = $this->actingAs($staff)->patch('/settings/profile', [
            'name' => $staff->name,
            'email' => $staff->email,
            'profile_picture' => $file,
        ]);

        $response->assertRedirect(route('settings', ['tab' => 'profile']));
        $staff->refresh();

        $this->assertNotNull($staff->profile_picture);
        $this->assertNotNull($staff->profile_picture_data);
        Storage::disk('public')->assertExists($staff->profile_picture);

        // Simulate Render ephemeral container restart clearing local storage/app/public
        Storage::disk('public')->delete($staff->profile_picture);
        Storage::disk('public')->assertMissing($staff->profile_picture);

        // Fallback route serves the photo from database storage and re-warms disk
        $serveResponse = $this->get('/storage/' . $staff->profile_picture);
        $serveResponse->assertStatus(200);
        $serveResponse->assertHeader('Content-Type', $staff->profile_picture_mime);
        Storage::disk('public')->assertExists($staff->profile_picture);

        // Photo remains visible after logging out and back in
        $this->actingAs($staff)->post('/logout');
        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->get('/settings?tab=profile')
            ->assertStatus(200)
            ->assertSee('/storage/' . $staff->profile_picture);
    }

    public function test_invalid_profile_photo_type_and_oversized_file_are_rejected()
    {
        $staff = User::create([
            'name' => 'Invalid Photo Staff',
            'email' => 'invalid_photo@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->staffRole->id,
            'theme' => 'light',
        ]);

        $badType = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->actingAs($staff)->patch('/settings/profile', [
            'name' => $staff->name,
            'email' => $staff->email,
            'profile_picture' => $badType,
        ])->assertSessionHasErrors('profile_picture');

        $tooLarge = UploadedFile::fake()->image('huge.jpg')->size(3072);
        $this->actingAs($staff)->patch('/settings/profile', [
            'name' => $staff->name,
            'email' => $staff->email,
            'profile_picture' => $tooLarge,
        ])->assertSessionHasErrors('profile_picture');

        $this->assertNull($staff->fresh()->profile_picture);
    }

    public function test_user_cannot_overwrite_another_users_profile_photo()
    {
        $admin = User::create([
            'name' => 'Admin Owner',
            'email' => 'admin_owner@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->adminRole->id,
            'theme' => 'light',
        ]);

        $staff = User::create([
            'name' => 'Staff Requester',
            'email' => 'staff_requester@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->staffRole->id,
            'theme' => 'light',
        ]);

        $file = UploadedFile::fake()->image('staff_own.jpg', 150, 150);

        $this->actingAs($staff)->patch('/settings/profile', [
            'id' => $admin->id,
            'user_id' => $admin->id,
            'name' => $staff->name,
            'email' => $staff->email,
            'profile_picture' => $file,
        ])->assertRedirect(route('settings', ['tab' => 'profile']));

        $this->assertNull($admin->fresh()->profile_picture);
        $this->assertNotNull($staff->fresh()->profile_picture);
        $this->assertArrayNotHasKey('profile_picture_data', $staff->fresh()->toArray());
    }

    public function test_user_can_remove_profile_photo()
    {
        $user = User::create([
            'name' => 'Remove Photo User',
            'email' => 'remove_photo@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->adminRole->id,
            'theme' => 'light'
        ]);

        $file = UploadedFile::fake()->image('avatar.jpg', 200, 200);
        $path = $file->store('profile-pictures', 'public');
        $user->profile_picture = $path;
        $user->save();

        Storage::disk('public')->assertExists($path);

        $response = $this->actingAs($user)->delete('/settings/profile/photo');
        $response->assertRedirect(route('settings', ['tab' => 'profile']));
        $response->assertSessionHas('status', 'Profile photo removed successfully.');

        $user->refresh();
        $this->assertNull($user->profile_picture);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_user_cannot_modify_role_via_profile_update()
    {
        $user = User::create([
            'name' => 'Staff Tamper',
            'email' => 'staff_tamper@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->staffRole->id,
            'theme' => 'light'
        ]);

        $this->actingAs($user)->patch('/settings/profile', [
            'name' => 'Staff Tamper',
            'email' => 'staff_tamper@example.com',
            'role_id' => $this->adminRole->id, // Attempted promotion
        ]);

        $user->refresh();
        $this->assertEquals($this->staffRole->id, $user->role_id);
    }

    public function test_password_cannot_be_changed_with_invalid_current_password()
    {
        $user = User::create([
            'name' => 'Pwd User',
            'email' => 'pwd_test@example.com',
            'password' => Hash::make('correct_password'),
            'role_id' => $this->staffRole->id,
            'theme' => 'light'
        ]);

        $response = $this->actingAs($user)->patch('/settings/password', [
            'current_password' => 'wrong_password',
            'password' => 'new_secure_password',
            'password_confirmation' => 'new_secure_password',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('correct_password', $user->fresh()->password));
    }

    public function test_password_can_be_changed_successfully()
    {
        $user = User::create([
            'name' => 'Pwd Success User',
            'email' => 'pwd_success@example.com',
            'password' => Hash::make('old_password123'),
            'role_id' => $this->adminRole->id,
            'theme' => 'light'
        ]);

        $response = $this->actingAs($user)->patch('/settings/password', [
            'current_password' => 'old_password123',
            'password' => 'new_password123',
            'password_confirmation' => 'new_password123',
        ]);

        $response->assertRedirect(route('settings', ['tab' => 'profile']));
        $response->assertSessionHas('status', 'Password changed successfully.');

        $this->assertTrue(Hash::check('new_password123', $user->fresh()->password));
    }

    public function test_user_can_save_theme_preference_independently()
    {
        $admin = User::create([
            'name' => 'Admin Theme',
            'email' => 'admin_theme@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->adminRole->id,
            'theme' => 'light'
        ]);

        $staff = User::create([
            'name' => 'Staff Theme',
            'email' => 'staff_theme@example.com',
            'password' => Hash::make('password'),
            'role_id' => $this->staffRole->id,
            'theme' => 'light'
        ]);

        // Admin selects dark mode
        $response = $this->actingAs($admin)->patch('/settings/preferences', [
            'theme' => 'dark',
        ]);
        $response->assertRedirect(route('settings', ['tab' => 'preferences']));
        $response->assertSessionHas('status', 'Preferences saved successfully.');

        // Staff selects light mode
        $this->actingAs($staff)->patch('/settings/preferences', [
            'theme' => 'light',
        ]);

        $admin->refresh();
        $staff->refresh();

        $this->assertEquals('dark', $admin->theme);
        $this->assertEquals('light', $staff->theme);
    }
}
