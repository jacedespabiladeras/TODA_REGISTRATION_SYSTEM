<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password', 'role_id', 'profile_picture', 'theme', 'member_id', 'contact_number', 'address', 'status'])]
#[Hidden(['password', 'remember_token', 'profile_picture_data'])]


class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'profile_picture',
        'theme',
        'member_id',
        'contact_number',
        'address',
        'status',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function processedRenewals()
    {
        return $this->hasMany(FranchiseRenewal::class, 'processed_by');
    }

    public function processedFranchises()
    {
        return $this->hasMany(Franchise::class, 'processed_by');
    }

    public function assignedTodos()
    {
        return $this->hasMany(Todo::class, 'assigned_to');
    }

    public function createdTodos()
    {
        return $this->hasMany(Todo::class, 'created_by');
    }

    /**
     * Store a new profile picture on public disk and persist binary data for ephemeral deployments.
     */
    public function saveProfilePicture(UploadedFile $file): string
    {
        if ($this->profile_picture && Storage::disk('public')->exists($this->profile_picture)) {
            Storage::disk('public')->delete($this->profile_picture);
        }

        $path = $file->store('profile-pictures', 'public');
        $contents = $file->get();

        $this->profile_picture = $path;
        $this->profile_picture_data = $contents !== false ? base64_encode($contents) : null;
        $this->profile_picture_mime = $file->getMimeType() ?: 'image/jpeg';

        return $path;
    }

    /**
     * Remove the user's profile picture from public disk and database storage.
     */
    public function clearProfilePicture(): void
    {
        if ($this->profile_picture && Storage::disk('public')->exists($this->profile_picture)) {
            Storage::disk('public')->delete($this->profile_picture);
        }

        $this->profile_picture = null;
        $this->profile_picture_data = null;
        $this->profile_picture_mime = null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
