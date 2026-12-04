<?php

namespace App\Policies;

use App\Models\MtopApplication;
use App\Models\User;

class MtopApplicationPolicy
{
    protected function isAdmin(User $user): bool
    {
        return $user->role?->name === 'admin';
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, MtopApplication $mtopApplication): bool
    {
        return $this->isAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function update(User $user, MtopApplication $mtopApplication): bool
    {
        return $this->isAdmin($user);
    }

    public function approve(User $user, MtopApplication $mtopApplication): bool
    {
        return $this->isAdmin($user);
    }

    public function reject(User $user, MtopApplication $mtopApplication): bool
    {
        return $this->isAdmin($user);
    }

    public function delete(User $user, MtopApplication $mtopApplication): bool
    {
        return $this->isAdmin($user);
    }
}

