<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Show profile settings (redirect to Settings profile tab)
     */
    public function edit(Request $request)
    {
        return redirect()->route('settings', ['tab' => 'profile']);
    }


    /**
     * Update profile
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],

            'profile_picture' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'profile_picture.uploaded' => 'The profile photo failed to upload. Please choose a valid image up to 2MB.',
            'profile_picture.image' => 'The uploaded file must be a valid image.',
            'profile_picture.mimes' => 'The profile photo must be a JPG, JPEG, PNG, or WEBP image.',
            'profile_picture.max' => 'The profile photo may not be larger than 2MB.',
        ]);


        /*
        |--------------------------------------------------------------------------
        | Update name and email
        |--------------------------------------------------------------------------
        */

        $user->name = $validated['name'];
        $user->email = $validated['email'];


        /*
        |--------------------------------------------------------------------------
        | Profile Picture
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('profile_picture')) {
            $user->saveProfilePicture($request->file('profile_picture'));
        }


        $user->save();


        return back()->with(
            'status',
            'Profile updated successfully.'
        );
    }


    /**
     * Change password
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => [
                'required',
                'current_password',
            ],

            'password' => [
                'required',
                'confirmed',
                'min:8',
            ],
        ]);


        $request->user()->update([
            'password' => Hash::make(
                $request->password
            ),
        ]);


        return back()->with(
            'status',
            'Password changed successfully.'
        );
    }


    /**
     * Delete the user's account.
     */
    public function destroy(Request $request)
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        \Illuminate\Support\Facades\Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}